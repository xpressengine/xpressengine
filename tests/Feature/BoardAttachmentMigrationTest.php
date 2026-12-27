<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Storage\BoardAttachmentAccess;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;

final class BoardAttachmentMigrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_preview_conflict_and_retry_preserve_original_and_thumbnail(): void
    {
        $site = (string) Str::uuid();
        app(SiteHandler::class)->setCurrentSite(new Site(['site_key' => $site]));
        $public = Storage::fake('public');
        $private = Storage::fake('private');
        $post = (string) Str::uuid();
        $file = (string) Str::uuid();
        $thumb = (string) Str::uuid();
        $old = url('/storage/app/public/posts/photo.jpg');
        config(['filesystems.disks.public.url' => url('/storage/app/public')]);
        DB::table('documents')->insert([
            'id' => $post, 'head' => $post, 'site_key' => $site, 'type' => BoardAttachmentAccess::DOCUMENT_TYPE,
            'user_id' => '', 'writer' => 'Fixture', 'title' => 'Photo', 'content' => $old,
            'pure_content' => '', 'certify_key' => '', 'reply' => '', 'ipaddress' => '127.0.0.1',
        ]);

        foreach ([$file => 'photo.jpg', $thumb => 'thumb.jpg'] as $id => $name) {
            $public->put('posts/'.$name, $name);
            DB::table('files')->insert([
                'id' => $id, 'site_key' => $site, 'disk' => 'public', 'path' => 'posts',
                'filename' => $name, 'clientname' => $name, 'size' => strlen($name), 'mime' => 'image/jpeg',
                'origin_id' => $id === $file ? null : $file,
            ]);
        }
        DB::table('fileables')->insert(['file_id' => $file, 'fileable_id' => $post, 'site_key' => $site]);
        $this->artisan('board:protect-attachments')->assertSuccessful();
        $public->assertExists(['posts/photo.jpg', 'posts/thumb.jpg']);
        $target = 'editor/migrated/'.$file.'/photo.jpg';
        $private->put($target, 'other');
        $this->artisan('board:protect-attachments --apply')->assertFailed();
        self::assertSame('other', $private->get($target));
        $public->assertExists('posts/photo.jpg');
        $private->delete($target);
        $this->artisan('board:protect-attachments --apply')->assertSuccessful();
        $this->artisan('board:protect-attachments --apply')->assertSuccessful();
        $public->assertMissing(['posts/photo.jpg', 'posts/thumb.jpg']);
        self::assertSame('photo.jpg', $private->get($target));
        self::assertSame('thumb.jpg', $private->get('editor/migrated/'.$thumb.'/thumb.jpg'));
        self::assertSame(route('file.path', ['id' => $file]), DB::table('documents')->where('id', $post)->value('content'));
        self::assertSame(2, DB::table('files')->where('site_key', $site)->where('disk', 'private')->count());
    }
}
