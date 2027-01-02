<?php

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\File\UploadedFile as IncomingFile;
use XeSite;
use Xpressengine\MediaLibrary\MediaLibraryHandler;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Rules\MediaLibraryFileUploadRule;
use Xpressengine\MediaLibrary\Stores\MediaLibraryRuntimeConfigStore;
use Xpressengine\Storage\Rules\StorageFileUploadRule;
use Xpressengine\User\Models\User;

/** Sequential Blueimp chunks. The session row serializes writes and the final media transaction. */
final readonly class ReceiveUploadChunk
{
    public function __construct(
        private MediaLibraryHandler $library,
        private ManageFileAction $files,
        private MediaLibraryRuntimeConfigStore $config,
    ) {
    }

    /**
     * @param array{instance_id?: string, folder_id?: string} $destination
     */
    public function receive(string $id, string $range, IncomingFile $chunk, User $user, array $destination): ?MediaLibraryFile
    {
        $key = $this->key($id, $user);
        abort_unless(preg_match('/\Abytes (\d{1,10})-(\d{1,10})\/(\d{1,10})\z/', $range, $parts), 422);
        [, $start, $end, $total] = array_map('intval', $parts);
        abort_unless($start <= $end && $end < $total && $end - $start + 1 === $chunk->getSize(), 422);
        $limit = $this->config->uploadMaxSize();
        $maxBytes = $limit === null || $limit === '' ? IncomingFile::getMaxFilesize() : (float) $limit * 1_048_576;
        abort_if($total > min(2_147_483_647, $maxBytes), 413);

        $name = $chunk->getClientOriginalName();
        $context = hash('sha256', serialize([$destination, $name, $total]));
        $this->files->resolveTargetFolderItem($destination);

        if ($start === 0) {
            DB::table('media_uploads')->insertOrIgnore([
                'id' => $key, 'context' => $context, 'expires_at' => now()->addDay()->timestamp,
            ]);
        }

        return DB::transaction(function () use ($key, $context, $start, $end, $total, $chunk, $name, $user, $destination) {
            $query = DB::table('media_uploads')->where('id', $key);
            $session = $query->lockForUpdate()->first();
            abort_if(! $session || $session->context !== $context || $session->expires_at <= time(), 409);
            $received = (int) $session->received;
            abort_if($start > $received, 409);
            $digest = hash_file('sha256', $chunk->getPathname());

            if ($session->media_id !== null) {
                abort_unless($end + 1 === $total && $digest === $session->last_digest, 409);

                return $this->library->getMediaLibraryFileItem($session->media_id, $user);
            }

            $path = self::path($key);

            if ($start < $received) {
                abort_if($end >= $received || ! is_file($path), 409);
                $prior = file_get_contents($path, false, null, $start, $end - $start + 1);
                abort_unless($prior !== false && hash('sha256', $prior) === $digest, 409);

                return null;
            }

            $this->append($path, $chunk, $start);

            if ($end + 1 < $total) {
                $query->update(['received' => $end + 1, 'expires_at' => now()->addDay()->timestamp]);

                return null;
            }

            // Only the assembled content can be MIME-checked and passed to the normal upload pipeline.
            $file = new UploadedFile($path, $name, $chunk->getClientMimeType(), UPLOAD_ERR_OK, true);
            Validator::make(['file' => $file], ['file' => [StorageFileUploadRule::make(), MediaLibraryFileUploadRule::make()]])->validate();
            $item = $this->library->uploadMediaLibraryFile($file, $destination, $user);
            $query->update([
                'received' => $total, 'last_digest' => $digest, 'media_id' => $item->getKey(),
                'expires_at' => now()->addDay()->timestamp,
            ]);
            DB::afterCommit(static fn () => File::delete($path));

            return $item;
        });
    }

    public function cancel(string $id, User $user): void
    {
        self::discard($this->key($id, $user), false);
    }

    public static function prune(): void
    {
        foreach (DB::table('media_uploads')->where('expires_at', '<=', time())->lazyById() as $row) {
            self::discard($row->id, true);
        }
    }

    private static function discard(string $key, bool $expired): void
    {
        DB::transaction(static function () use ($key, $expired) {
            $query = DB::table('media_uploads')->where('id', $key);
            $expired ? $query->where('expires_at', '<=', time()) : $query->whereNull('media_id');

            if ($query->lockForUpdate()->first()) {
                File::delete(self::path($key));
                $query->delete();
            }
        });
    }

    private function key(string $id, User $user): string
    {
        abort_unless(preg_match('/\A[a-f0-9]{32}\z/', $id), 422);

        return hash('sha256', serialize([XeSite::getCurrentSiteKey(), $user->getKey(), $id]));
    }

    private static function path(string $key): string
    {
        return storage_path('framework/media-uploads/'.$key);
    }

    private function append(string $path, IncomingFile $chunk, int $offset): void
    {
        File::ensureDirectoryExists(dirname($path), 0700);
        $out = fopen($path, 'c+b');
        abort_if($out === false, 500);

        try {
            // Truncate only uncommitted bytes left by a failed request; never fill a gap.
            abort_if(fstat($out)['size'] < $offset, 409);
            abort_unless(ftruncate($out, $offset) && fseek($out, $offset) === 0, 500);
            $in = fopen($chunk->getPathname(), 'rb');
            abort_if($in === false, 500);

            try {
                abort_unless(stream_copy_to_stream($in, $out) === $chunk->getSize(), 500);
            } finally {
                fclose($in);
            }
        } finally {
            fclose($out);
            clearstatcache(true, $path);
        }
    }
}
