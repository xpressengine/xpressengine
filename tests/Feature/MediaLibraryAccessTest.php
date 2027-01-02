<?php

/**
 * Class MediaLibraryAccessTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\MediaLibrary\Actions\FetchFilesAction;
use Xpressengine\MediaLibrary\Actions\ReceiveUploadChunk;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFolderException;
use Xpressengine\MediaLibrary\MediaLibraryHandler;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFileRepository;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFolderRepository;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Site\SiteHandler;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

/**
 * Class MediaLibraryAccessTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryAccessTest extends TestCase
{
    use DatabaseTransactions;

    private MediaLibraryHandler $handler;

    private User $owner;

    private string $root;

    private string $site;

    public function test_members_browse_only_new_and_legacy_roots(): void
    {
        $this->actingAs($this->owner);

        foreach ([null, ''] as $parent) {
            MediaLibraryFolder::query()
                ->whereKey($this->root)
                ->update(['parent_id' => $parent]);

            $this->assertSame($this->root, $this->handler->getFolderItem('')->id);
        }

        $this->expectException(NotFoundFolderException::class);

        $this->handler->getFolderItem($this->folder());
    }

    public function test_guests_cannot_browse_download_or_write(): void
    {
        $file = $this->file();

        $this->getJson(route('media_library.index'))->assertUnauthorized();
        $this->getJson(route('media_library.download_file', [$file->id]))
            ->assertUnauthorized();

        $this->postJson(route('media_library.upload'))
            ->assertUnauthorized();

        $this->deleteJson(
            route('media_library.drop'),
            [
                'target_ids' => [
                    $file->id,
                ],
            ],
        )->assertUnauthorized();

        $this->assertNotNull($file->fresh());
        $this->assertTrue(Storage::disk('media')->exists($file->file->getPathname()));
    }

    public function test_rejects_non_xe_users_before_filtering(): void
    {
        $guard = $this->createStub(Guard::class);
        $guard->method('user')
            ->willReturn($this->createStub(Authenticatable::class));

        Auth::shouldReceive('guard')->andReturn($guard);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Authenticated media library user could not be resolved.');

        app(MediaLibraryFileRepository::class)->getItems([]);
    }

    public function test_editor_svg_download_preserves_the_original_document(): void
    {
        $member = $this->user();
        $this->actingAs($member);
        Storage::fake('private');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><title>그림 &amp; Photo</title></svg>';
        $file = app('xe.storage')->create($svg, 'editor', 'photo.svg', 'private', null, $member);

        $this->get(route('file.path', ['id' => $file->id]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment')
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertContent($svg);
    }

    public function test_direct_public_svg_forces_download(): void
    {
        config(['filesystems.disks.media.visibility' => 'public']);

        $file = $this->file()->file;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><title>Example</title></svg>';
        $file->update([
            'mime' => 'image/svg+xml',
            'clientname' => 'example.svg',
        ]);

        Storage::disk('media')->put($file->getPathname(), $svg);

        $this->get(route('file.path', ['id' => $file->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('Content-Disposition', 'attachment')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderContains('Content-Security-Policy', 'sandbox')
            ->assertContent($svg);
    }

    public function test_svg_preview_reads_original_from_file_disk(): void
    {
        $this->actingAs($this->owner);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><text>미리보기 &amp; 100%</text></svg>';

        foreach ([
            'image/svg',
            'image/svg+xml',
        ] as $mime) {
            $file = $this->file();
            $file->file->update(['mime' => $mime]);
            Storage::disk('media')->put($file->file->getPathname(), $svg);

            $visible = $this->handler->getMediaLibraryFileItem($file->id, $this->owner)->file;
            $expected = 'data:image/svg+xml;base64,'.base64_encode($svg);

            $this->assertSame($expected, $visible->url);
            $this->assertSame($expected, $visible->thumbnail_url);
        }
    }

    public function test_missing_svg_does_not_block_listing(): void
    {
        $this->actingAs($this->owner);
        $missing = $this->file();
        $missing->file->update(['mime' => 'image/svg+xml']);
        Storage::disk('media')->delete($missing->file->getPathname());

        $other = $this->file();

        $visible = $this->handler->getMediaLibraryFileItem($missing->id, $this->owner)->file;

        $this->assertNull($visible->url);
        $this->assertNull($visible->thumbnail_url);

        $items = $this->handler->getMediaLibraryFileList(
            $this->handler->getFolderItem(''),
            [
                'index_mode' => 1,
                'orderType' => 4,
            ],
            $this->owner,
        );

        $this->assertSame([$other->id], array_column($items->items(), 'id'));
    }

    public function test_svg_read_failure_avoids_empty_data_url(): void
    {
        $this->actingAs($this->owner);
        $file = $this->file();
        $file->file->update(['mime' => 'image/svg+xml']);

        /** @var Filesystem&MockInterface $disk */
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('exists')
            ->with($file->file->getPathname())
            ->andReturnTrue();
        Storage::shouldReceive('disk')
            ->with('media')
            ->andReturn($disk);

        foreach ([
            null,
            false,
        ] as $failure) {
            $disk->shouldReceive('get')
                ->with($file->file->getPathname())
                ->once()
                ->andReturn($failure);

            $visible = $this->handler->getMediaLibraryFileItem($file->id, $this->owner)->file;

            $this->assertNull($visible->url);
            $this->assertNull($visible->thumbnail_url);
        }
    }

    public function test_shared_originals_are_read_only(): void
    {
        $file = $this->file();
        $reader = $this->user();
        $this->actingAs($reader);

        $this->getJson(route('media_library.get_file', [$file->id]))
            ->assertNotFound();

        $this->getJson(route('media_library.download_file', [$file->id]))
            ->assertNotFound();

        $this->assertSame(0, (int) $file->file->download_count);

        app(PermissionHandler::class)->register(
            'media_library.'.$file->id,
            (new Grant)->set(
                'view',
                Grant::USER_TYPE,
                [$reader->id],
            ),
        );

        $shared = $this->handler->getMediaLibraryFileItem($file->id, $reader);

        $this->assertSame(
            route('media_library.download_file', [$file->id]),
            $shared->file->download_url,
        );

        $this->putJson(
            route('media_library.update_file', [$file->id]),
            ['title' => 'changed'],
        )
            ->assertNotFound();

        $this->postJson(
            route('media_library.modify_file', [$file->id]),
            [
                'file' => UploadedFile::fake()->create('replacement.txt', 1),
            ],
        )->assertNotFound();

        $this->assertSame($file->title, $file->fresh()->title);
        $this->assertSame([$file->file->getPathname()], Storage::disk('media')->allFiles());
        $this->assertSame(
            'original',
            Storage::disk('media')->get($file->file->getPathname()),
        );

        $this->actingAs($this->owner);
        $this->handler->updateFile($file->id, ['title' => 'renamed'], $this->owner);

        $this->assertSame('renamed', $file->fresh()->title);
    }

    public function test_mixed_selection_checks_access_before_changes(): void
    {
        $this->actingAs($this->owner);
        $owned = $this->file(folder: $this->folder());
        $other = $this->file(owner: $this->user());

        $ids = [
            $owned->id,
            $other->id,
        ];

        $this->postJson(route('media_library.move_file'), ['file_id' => $ids])
            ->assertForbidden();

        $this->assertSame($owned->folder_id, $owned->fresh()->folder_id);

        $this->deleteJson(
            route('media_library.drop'),
            [
                'target_ids' => [
                    $ids,
                ],
            ],
        )->assertForbidden();

        foreach ([
            $owned,
            $other,
        ] as $file) {
            $this->assertNotNull($file->fresh());
            $this->assertTrue(Storage::disk('media')->exists($file->file->getPathname()));
        }
    }

    public function test_owner_deletion_keeps_document_attachment(): void
    {
        $this->actingAs($this->owner);
        $file = $this->file();
        $attachment = (string) Str::uuid();

        DB::table('files')
            ->where('id', $file->file_id)
            ->update(['use_count' => 2]);

        foreach ([
            $file->id,
            $attachment,
        ] as $target) {
            DB::table('fileables')->insert([
                'file_id' => $file->file_id,
                'fileable_id' => $target,
                'site_key' => $this->site,
            ]);
        }

        $this->handler->dropItems([
            [
                $file->id,
            ],
        ]);

        $this->assertNull($file->fresh());
        $this->assertSame(
            [$attachment],
            DB::table('fileables')
                ->where(
                    'file_id',
                    $file->file_id,
                )
                ->pluck('fileable_id')
                ->all(),
        );
        $this->assertSame(1, (int) $file->file->use_count);
        $this->assertSame(
            'original',
            Storage::disk('media')->get($file->file->getPathname()),
        );
    }

    public function test_image_upload_without_an_instance_does_not_require_editor_permission(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('media_library.upload'), [
                'instance_id' => '',
                'file' => UploadedFile::fake()->image('photo.png'),
            ])
            ->assertOk();

        $entry = MediaLibraryFile::where('user_id', $this->owner->id)->sole();
        self::assertTrue(Storage::disk('media')->exists($entry->file->getPathname()));
    }

    public function test_editor_needs_upload_grant_to_create_media(): void
    {
        $this->actingAs($this->owner);

        $this->postJson(
            route('media_library.upload'),
            [
                'instance_id' => (string) Str::uuid(),
                'file' => UploadedFile::fake()->create('document.txt', 1),
            ],
        )->assertUnauthorized();

        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    public function test_upload_enforces_allowlist_without_storage_filter(): void
    {
        config(['filesystems.filter' => 'none']);
        $this->actingAs($this->owner);

        $text = UploadedFile::fake()->createWithContent('note.txt', 'plain text attachment');
        $uploadUrl = route('media_library.upload');
        $invalidNames = [
            'note.unknown',
            'note',
            'note.SHTML.txt',
            'note.png',
            'note.shtml',
        ];

        // 클라이언트가 PNG로 신고해도 실제 내용은 텍스트다.
        foreach ($invalidNames as $name) {
            $file = new UploadedFile($text->getPathname(), $name, 'image/png', test: true);

            $this->postJson($uploadUrl, ['file' => $file])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('file');
        }

        $this->assertSame([], Storage::disk('media')->allFiles());

        $file = new UploadedFile($text->getPathname(), 'note.TXT', 'image/png', test: true);

        $this->postJson($uploadUrl, ['file' => $file])
            ->assertOk();
    }

    public function test_comment_upload_keeps_owner_and_download(): void
    {
        $instanceId = (string) Str::uuid();
        app(ConfigManager::class)->set('comment.'.$instanceId, ['instanceId' => $instanceId]);
        app(PermissionHandler::class)->register(
            app(EditorHandler::class)->getPermKey($instanceId),
            (new Grant)->set('upload', Grant::USER_TYPE, [$this->owner->id]),
        );

        $this->actingAs($this->owner)
            ->postJson(
                route('media_library.upload'),
                [
                    'instance_id' => $instanceId,
                    'file' => UploadedFile::fake()->createWithContent('document.txt', 'comment attachment'),
                ],
            )
            ->assertOk();

        $entry = MediaLibraryFile::where('user_id', $this->owner->id)->sole();

        $this->assertSame(
            'comment attachment',
            Storage::disk('media')->get($entry->file->getPathname()),
        );

        $this->get(route('media_library.download_file', [$entry->id]))
            ->assertOk();
    }

    public function test_chunk_retries_do_not_publish_or_duplicate_incomplete_files(): void
    {
        $this->actingAs($this->owner);
        $id = bin2hex(random_bytes(16));
        $url = route('media_library.upload');
        $send = fn (string $range, string $data) => $this->post($url, [
            'file' => UploadedFile::fake()->createWithContent('parts.txt', $data),
        ], ['Accept' => 'application/json', 'Content-Range' => $range, 'X-XE-Upload-Id' => $id]);

        $send('bytes 6-11/12', 'ghijkl')->assertConflict();
        $send('bytes 0-5/12', 'abcdef')->assertStatus(202);
        $send('bytes 0-5/12', 'abcdef')->assertStatus(202);
        $send('bytes 0-5/12', 'ABCDEF')->assertConflict();
        $send('bytes 7-11/12', 'hijkl')->assertConflict();
        $send('bytes 6-11/13', 'ghijkl')->assertConflict();
        $this->actingAs($this->user());
        $send('bytes 6-11/12', 'ghijkl')->assertConflict();
        $this->assertFalse(DB::table('files')->where('clientname', 'parts.txt')->exists());
        $this->actingAs($this->owner);
        $send('bytes 6-11/12', 'ghijkl')->assertOk();
        $send('bytes 6-11/12', 'ghijkl')->assertOk();
        $send('bytes 6-11/12', 'ghijkz')->assertConflict();
        $entry = MediaLibraryFile::where('user_id', $this->owner->id)->sole();
        $this->assertInstanceOf(MediaLibraryFile::class, $entry);
        $this->assertSame('abcdefghijkl', Storage::disk('media')->get($entry->file->getPathname()));
        $this->assertSame(1, DB::table('files')->where('clientname', 'parts.txt')->count());
    }

    public function test_cancel_expiry_and_invalid_ranges_never_register_chunks(): void
    {
        $this->actingAs($this->owner);
        $id = bin2hex(random_bytes(16));
        $url = route('media_library.upload');
        $headers = ['Accept' => 'application/json', 'X-XE-Upload-Id' => $id];
        $file = ['file' => UploadedFile::fake()->createWithContent('cancel.txt', 'abc')];
        $this->postJson($url, $file, ['Content-Range' => 'bytes 0-2/6'])->assertUnprocessable();
        $this->post($url, $file, $headers + ['Content-Range' => 'bytes 0-3/6'])->assertUnprocessable();
        $this->post($url, $file, $headers + ['Content-Range' => 'bytes 0-2/9999999999'])->assertStatus(413);
        $start = fn () => $this->post($url, $file, $headers + ['Content-Range' => 'bytes 0-2/6']);
        $start()->assertStatus(202);
        $key = hash('sha256', serialize([$this->site, $this->owner->id, $id]));
        $path = storage_path('framework/media-uploads/'.$key);
        $this->assertFileExists($path);
        $this->post($url, [], $headers + ['X-XE-Upload-Cancel' => '1'])->assertOk();
        $this->assertFileDoesNotExist($path);
        $start()->assertStatus(202);
        DB::table('media_uploads')->where('id', $key)->update(['expires_at' => 1]);
        ReceiveUploadChunk::prune();
        $this->assertFileDoesNotExist($path);
        $this->post($url, $file, $headers + ['Content-Range' => 'bytes 3-5/6'])->assertConflict();
        $this->assertFalse(DB::table('files')->where('clientname', 'cancel.txt')->exists());
    }

    public function test_reassembled_file_still_passes_normal_extension_and_mime_validation(): void
    {
        $this->actingAs($this->owner);
        $url = route('media_library.upload');
        $headers = ['Accept' => 'application/json', 'X-XE-Upload-Id' => bin2hex(random_bytes(16))];
        $file = ['file' => UploadedFile::fake()->createWithContent('text.png', 'not an image')];
        $this->post($url, $file, $headers + ['Content-Range' => 'bytes 0-11/12'])->assertUnprocessable();
        $this->assertFalse(DB::table('files')->where('clientname', 'text.png')->exists());
        $this->post($url, [], $headers + ['X-XE-Upload-Cancel' => '1'])->assertOk();
    }

    public function test_only_admin_can_delete_unshared_uploads(): void
    {
        $disk = Storage::disk('media');
        $contents = 'private media library upload';

        $this->actingAs($this->owner)
            ->post(
                route('media_library.upload'),
                [
                    'file' => UploadedFile::fake()->createWithContent('private.txt', $contents),
                ],
                ['Accept' => 'application/json'],
            )
            ->assertOk();

        $entry = MediaLibraryFile::where('user_id', $this->owner->id)->sole();
        $path = $entry->file->getPathname();
        $download = route('media_library.download_file', [$entry->id]);
        $drop = route('media_library.drop');
        $selection = [
            'target_ids' => [
                $entry->id,
            ],
        ];

        $this->get($download)->assertOk();
        $this->deleteJson($drop, $selection)->assertForbidden();

        $this->actingAs($this->user())
            ->getJson($download)
            ->assertNotFound();

        $this->deleteJson($drop, $selection)->assertForbidden();

        $this->assertSame($contents, $disk->get($path));

        $this->actingAs($this->user(Rating::SUPER))
            ->deleteJson($drop, $selection)
            ->assertOk();

        $this->assertNull($entry->fresh());
        $this->assertFalse(DB::table('files')->where('id', $entry->file_id)->exists());
        $this->assertFalse($disk->exists($path));

        $this->actingAs($this->owner)
            ->getJson($download)
            ->assertNotFound();
    }

    public function test_upload_rollback_removes_record_and_bytes(): void
    {
        $this->actingAs($this->owner);

        DB::beginTransaction();

        try {
            $this->postJson(
                route('media_library.upload'),
                [
                    'file' => UploadedFile::fake()->createWithContent(
                        'document.txt',
                        'rollback attachment',
                    ),
                ],
            )->assertOk();

            $entry = MediaLibraryFile::where('user_id', $this->owner->id)->sole();
            $path = $entry->file->getPathname();

            $this->assertSame('rollback attachment', Storage::disk('media')->get($path));
        } finally {
            DB::rollBack();
        }

        $this->assertNull($entry->fresh());

        $this->assertFalse(DB::table('files')->where('id', $entry->file_id)->exists());
        $this->assertFalse(Storage::disk('media')->exists($path));
    }

    public function test_unknown_search_target_fails_before_query(): void
    {
        $this->actingAs($this->owner);

        $this->getJson(route(
            'media_library.index',
            [
                'keyword' => 'private',
                'target' => 'site_key',
            ],
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target');

        $this->getJson(route(
            'media_library.index',
            [
                'keyword' => 'private',
                'target' => 'title',
            ],
        ))
            ->assertOk();
    }

    public function test_admin_search_and_access_stay_site_scoped(): void
    {
        $own = $this->file();
        $other = $this->file(owner: $this->user());
        $foreign = $this->file(site: 'other');
        $mixed = $this->file();
        $mixed->file->update(['site_key' => 'other']);

        $filters = [
            'index_mode' => 1,
            'keyword' => 'private-',
            'orderType' => 4,
        ];

        $this->actingAs($this->owner);
        $root = $this->handler->getFolderItem('');
        $items = $this->handler->getMediaLibraryFileList($root, $filters, $this->owner);

        $this->assertSame([$own->id], array_column($items->items(), 'id'));

        $admin = $this->user(Rating::SUPER);
        $this->actingAs($admin);
        $items = $this->handler->getMediaLibraryFileList($root, $filters, $admin);

        $this->assertEqualsCanonicalizing(
            [
                $own->id,
                $other->id,
            ],
            array_column($items->items(), 'id'),
        );

        $this->assertSame(
            $other->id,
            app(FetchFilesAction::class)->getFileForUpdate(
                $other->id,
                $admin,
            )->id,
        );

        foreach ([
            $foreign,
            $mixed,
        ] as $file) {
            $this->getJson(route('media_library.get_file', [$file->id]))
                ->assertNotFound();
        }
    }

    public function test_folders_reject_site_changes_and_mixed_trees(): void
    {
        $folder = $this->folder();

        $this->actingAs($this->owner);

        $this->putJson(
            route('media_library.update_folder', [$folder]),
            ['name' => 'denied'],
        )
            ->assertForbidden();

        $rootPath = $this->getJson(route('media_library.index'))
            ->assertOk()
            ->json('path');

        $this->getJson(route('media_library.index', ['folder_id' => $folder]))
            ->assertOk()
            ->assertJsonPath('path', $rootPath);

        $this->actingAs($this->user(Rating::SUPER));

        $this->handler->updateFolder(
            $folder,
            [
                'name' => 'renamed',
                'site_key' => 'other',
            ],
        );

        $saved = MediaLibraryFolder::findOrFail($folder);

        $this->assertSame('renamed', $saved->name);
        $this->assertSame($this->site, $saved->site_key);

        $own = $this->file(folder: $folder);

        $this->file(
            site: 'other',
            folder: $folder,
        );

        try {
            $this->handler->dropItems([$folder]);

            $this->fail('A folder cannot delete files belonging to another site.');
        } catch (NotFoundFileException) {
            $this->assertNotNull($saved->fresh());
            $this->assertNotNull($own->fresh());
            $this->assertTrue(Storage::disk('media')->exists($own->file->getPathname()));
        }
    }

    public function test_foreign_destination_blocks_upload_write(): void
    {
        $this->actingAs($this->user(Rating::SUPER));

        try {
            $this->withoutExceptionHandling()->postJson(
                route('media_library.upload'),
                [
                    'folder_id' => $this->folder('other'),
                    'file' => UploadedFile::fake()->create('document.txt', 1),
                ],
            );

            $this->fail('A foreign folder cannot receive an upload.');
        } catch (NotFoundFolderException) {
            $this->assertSame([], Storage::disk('media')->allFiles());
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');

        $this->handler = app(MediaLibraryHandler::class);
        $this->site = app(SiteHandler::class)->getCurrentSiteKey();
        $this->root = app(MediaLibraryFolderRepository::class)->getRootFolderItem()->id;
        $this->owner = $this->user();
    }

    private function user(string $rating = Rating::USER): User
    {
        $user = new User;
        $user->status = User::STATUS_ACTIVATED;
        $user->id = (string) Str::uuid();
        $user->rating = $rating;

        return $user;
    }

    private function folder(?string $site = null): string
    {
        $id = (string) Str::uuid();

        DB::table('media_library_folders')->insert([
            'id' => $id,
            'parent_id' => $this->root,
            'site_key' => $site ?? $this->site,
            'disk' => 'media',
            'ordering' => 0,
            'name' => $id,
        ]);

        return $id;
    }

    private function file(
        ?User $owner = null,
        ?string $site = null,
        ?string $folder = null,
    ): MediaLibraryFile {
        $site ??= $this->site;
        $owner ??= $this->owner;

        $id = (string) Str::uuid();
        $path = 'public/media_library';
        Storage::disk('media')->put($path.'/'.$id, 'original');

        DB::table('files')->insert([
            'id' => $id,
            'user_id' => $owner->id,
            'site_key' => $site,
            'disk' => 'media',
            'path' => $path,
            'filename' => $id,
            'clientname' => 'document.txt',
            'mime' => 'text/plain',
            'size' => 8,
            'use_count' => 1,
        ]);

        return MediaLibraryFile::create([
            'file_id' => $id,
            'folder_id' => $folder ?? $this->root,
            'site_key' => $site,
            'user_id' => $owner->id,
            'title' => 'private-'.$id,
        ]);
    }
}
