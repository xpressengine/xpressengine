<?php

declare(strict_types=1);

namespace App\Console\Commands\Storage;

use App\Facades\XeSite;
use App\Storage\BoardAttachmentAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Storage\Support\UrlMaker;

final class ProtectBoardAttachments extends Command
{
    protected $signature = 'board:protect-attachments {--apply : 백업 후 점검된 파일을 실제 이전}';

    protected $description = '현재 사이트의 게시판 첨부 및 파생 파일을 점검합니다. 기본값은 변경 없는 사전 점검입니다.';

    public function handle(FilesystemConfigStore $config, UrlMaker $urls): int
    {
        $apply = $this->option('apply');
        $site = XeSite::getCurrentSiteKey();
        $unlinked = DB::table('documents as posts')
            ->where('posts.site_key', $site)
            ->where('posts.type', BoardAttachmentAccess::DOCUMENT_TYPE)
            ->where('posts.content', 'like', '%/storage/app/public/%')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('fileables')
                ->whereColumn('fileables.fileable_id', 'posts.id'))
            ->count();

        if ($unlinked > 0) {
            $this->warn("첨부 관계가 없는 정적 URL 포함 게시물: {$unlinked}건 (자동 이전 제외)");
        }

        $roots = DB::table('fileables as links')
            ->join('documents as posts', 'posts.id', '=', 'links.fileable_id')
            ->where('posts.type', BoardAttachmentAccess::DOCUMENT_TYPE)
            ->where('posts.site_key', $site)
            ->select('links.file_id');
        $files = File::query()->where('site_key', $site)
            ->where(fn ($query) => $query->whereIn('id', $roots)->orWhereIn('origin_id', $roots));

        $count = $blocked = 0;

        foreach ($files->lazyById() as $file) {
            if (! $file->isPublicPath($config)) {
                continue;
            }

            $source = $file->getPathname();
            $target = 'editor/migrated/'.$file->getKey().'/'.$file->filename;
            $root = $file->getOriginKey();
            $links = DB::table('fileables as links')
                ->leftJoin('documents as posts', 'posts.id', '=', 'links.fileable_id')
                ->where('links.file_id', $root)
                ->get(['posts.id', 'posts.site_key', 'posts.type']);
            $exclusive = $links->isNotEmpty() && $links->every(static fn ($post) => $post->site_key === $site && $post->type === BoardAttachmentAccess::DOCUMENT_TYPE);

            if (! $exclusive || ! preg_match('/\\A[a-zA-Z0-9_-]+\\z/', (string) $file->getKey())
                || basename($file->filename) !== $file->filename || str_contains($file->filename, '\\')
                || ($config->disk($file->disk)['driver'] ?? null) !== 'local'
                || ($config->disk('private')['driver'] ?? null) !== 'local'
                || ($config->disk('private')['visibility'] ?? null) !== 'private'
                || ! Storage::disk($file->disk)->exists($source) || Storage::disk('private')->exists($target)
                || File::query()->where('disk', $file->disk)->where('path', $file->path)
                    ->where('filename', $file->filename)->whereKeyNot($file->getKey())->exists()) {
                $this->warn('수동 점검 필요: '.$file->getKey());
                ++$blocked;

                continue;
            }

            ++$count;

            if ($apply) {
                $this->move($file, $target, $links->pluck('id')->all(), $urls);
            }
        }

        $this->info(sprintf('%s: %d, 수동 점검: %d', $apply ? '이전 완료' : '이전 대상', $count, $blocked));

        return $blocked === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param list<string> $postIds
     */
    private function move(File $file, string $target, array $postIds, UrlMaker $urls): void
    {
        $source = Storage::disk($file->disk)->path($file->getPathname());
        $destination = Storage::disk('private')->path($target);
        $old = $urls->url($file);
        $path = parse_url($old, PHP_URL_PATH);
        $new = $urls->route($file);

        if (! is_string($path) || $path === '' || $old === $new) {
            throw new RuntimeException('기존 파일 URL을 확인할 수 없습니다.');
        }

        Storage::disk('private')->makeDirectory(dirname($target));
        $moved = false;

        try {
            DB::transaction(function () use ($file, $target, $postIds, $source, $destination, $old, $path, $new, &$moved): void {
                $updated = DB::table('files')->where('id', $file->getKey())->where('site_key', $file->site_key)
                    ->where('disk', $file->disk)->where('path', $file->path)->where('filename', $file->filename)
                    ->update(['disk' => 'private', 'path' => dirname($target)]);

                if ($updated !== 1 || file_exists($destination)) {
                    throw new RuntimeException('파일 상태가 변경되었습니다. 다시 점검하세요.');
                }

                $posts = DB::table('documents')->whereIn('id', $postIds)->where('site_key', $file->site_key)
                    ->lockForUpdate()->get(['id', 'content']);

                foreach ($posts as $post) {
                    $content = str_replace([$old, $path], [$new, parse_url($new, PHP_URL_PATH)], $post->content);

                    if ($content !== $post->content) {
                        DB::table('documents')->where('id', $post->id)->update(['content' => $content]);
                    }
                }
                DB::table('board_gallery_thumbs')->whereIn('target_id', $postIds)
                    ->whereIn('board_thumbnail_path', [$old, $path])->update(['board_thumbnail_path' => $new]);

                $moved = rename($source, $destination);

                if (! $moved) {
                    throw new RuntimeException('첨부파일 이전 실패');
                }
            });
        } catch (Throwable $error) {
            if ($moved) {
                rename($destination, $source);
            }

            throw $error;
        }
    }
}
