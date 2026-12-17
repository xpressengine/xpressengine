<?php

namespace Tests\Feature;

use App\Http\Controllers\MediaLibrary\MediaLibraryController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFolderException;
use Xpressengine\MediaLibrary\MediaLibraryHandler;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\Permission\Grant;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

class MediaLibraryAccessTest extends TestCase
{
    use DatabaseTransactions;

    private MediaLibraryHandler $handler;
    private User $owner;
    private string $root;
    private string $site;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        $this->handler = app('xe.media_library.handler');
        $this->site = app('xe.site')->getCurrentSiteKey();
        $this->root = app('xe.media_library.folders')->getRootFolderItem()->id;
        $this->owner = $this->user();
    }

    public function testGuestsCannotBrowseDownloadOrWriteLibraryItems(): void
    {
        $file = $this->file();
        $this->getJson(route('media_library.index'))->assertUnauthorized();
        $this->getJson(route('media_library.download_file', [$file->id]))->assertUnauthorized();
        $this->postJson(route('media_library.upload'))->assertUnauthorized();
        $this->deleteJson(route('media_library.drop'), ['target_ids' => [$file->id]])->assertUnauthorized();
        $this->assertNotNull($file->fresh());
        $this->assertTrue(Storage::disk('media')->exists($file->file->getPathname()));
    }

    public function testSvgPreviewsReadOriginalBytesFromTheFilesDisk(): void
    {
        $this->actingAs($this->owner);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><text>미리보기 &amp; 100%</text></svg>';
        foreach (['image/svg', 'image/svg+xml'] as $mime) {
            $file = $this->file();
            $file->file->update(['mime' => $mime]);
            Storage::disk('media')->put($file->file->getPathname(), $svg);

            $visible = $this->handler->getMediaLibraryFileItem($file->id)->file;
            $expected = 'data:image/svg+xml;base64,'.base64_encode($svg);
            $this->assertSame($expected, $visible->url);
            $this->assertSame($expected, $visible->thumbnail_url);
        }
    }

    public function testMissingSvgDoesNotPreventListingOtherFiles(): void
    {
        $this->actingAs($this->owner);
        $missing = $this->file();
        $missing->file->update(['mime' => 'image/svg+xml']);
        Storage::disk('media')->delete($missing->file->getPathname());
        $other = $this->file();

        $visible = $this->handler->getMediaLibraryFileItem($missing->id)->file;
        $this->assertNull($visible->url);
        $this->assertNull($visible->thumbnail_url);
        $request = Request::create('/', 'GET', ['index_mode' => 1, 'orderType' => 4]);
        $request->setUserResolver(fn () => $this->owner);
        $items = $this->handler->getMediaLibraryFileList($this->handler->getFolderItem(''), $request);
        $this->assertSame([$other->id], array_column($items->items(), 'id'));
    }

    public function testSvgReadFailureDoesNotCreateAnEmptyDataUrl(): void
    {
        $this->actingAs($this->owner);
        $file = $this->file();
        $file->file->update(['mime' => 'image/svg+xml']);
        $disk = \Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $disk->shouldReceive('exists')->with($file->file->getPathname())->andReturnTrue();
        Storage::shouldReceive('disk')->with('media')->andReturn($disk);

        foreach ([null, false] as $failure) {
            $disk->shouldReceive('get')->with($file->file->getPathname())->once()->andReturn($failure);
            $visible = $this->handler->getMediaLibraryFileItem($file->id)->file;
            $this->assertNull($visible->url);
            $this->assertNull($visible->thumbnail_url);
        }
    }

    public function testSharingAllowsReadingButNeverReplacingOrUpdatingTheOriginal(): void
    {
        $file = $this->file();
        $reader = $this->user();
        $this->actingAs($reader);
        $this->getJson(route('media_library.get_file', [$file->id]))->assertNotFound();
        $this->getJson(route('media_library.download_file', [$file->id]))->assertNotFound();
        $this->assertSame(0, (int) $file->file->download_count);

        app('xe.permission')->register('media_library.'.$file->id, (new Grant)->set('view', Grant::USER_TYPE, [$reader->id]));
        $shared = $this->handler->getMediaLibraryFileItem($file->id);
        $this->assertSame(route('media_library.download_file', [$file->id]), $shared->file->download_url);
        $this->putJson(route('media_library.update_file', [$file->id]), ['title' => 'changed'])->assertNotFound();
        $this->postJson(route('media_library.modify_file', [$file->id]), [
            'file' => UploadedFile::fake()->create('replacement.txt', 1),
        ])->assertNotFound();
        $this->assertSame($file->title, $file->fresh()->title);
        $this->assertSame([$file->file->getPathname()], Storage::disk('media')->allFiles());
        $this->assertSame('original', Storage::disk('media')->get($file->file->getPathname()));

        $this->actingAs($this->owner);
        $this->handler->updateFile(Request::create('/', 'PUT', ['title' => 'renamed']), $file->id);
        $this->assertSame('renamed', $file->fresh()->title);
    }

    public function testMixedSelectionsAreFullyAuthorizedBeforeMovingOrDeletingAnything(): void
    {
        $this->actingAs($this->owner);
        $owned = $this->file(folder: $this->folder());
        $other = $this->file(owner: $this->user());
        $ids = [$owned->id, $other->id];
        $this->postJson(route('media_library.move_file'), ['file_id' => $ids])->assertNotFound();
        $this->assertSame($owned->folder_id, $owned->fresh()->folder_id);
        $this->deleteJson(route('media_library.drop'), ['target_ids' => [$ids]])->assertNotFound();
        foreach ([$owned, $other] as $file) {
            $this->assertNotNull($file->fresh());
            $this->assertTrue(Storage::disk('media')->exists($file->file->getPathname()));
        }
    }

    public function testOwnerDeletingLibraryEntryKeepsTheDocumentAttachment(): void
    {
        $this->actingAs($this->owner);
        $file = $this->file();
        $attachment = (string) Str::uuid();
        DB::table('files')->where('id', $file->file_id)->update(['use_count' => 2]);
        foreach ([$file->id, $attachment] as $target) {
            DB::table('fileables')->insert([
                'file_id' => $file->file_id, 'fileable_id' => $target, 'site_key' => $this->site,
            ]);
        }

        $this->handler->dropItems(Request::create('/', 'DELETE', ['target_ids' => [[$file->id]]]));
        $this->assertNull($file->fresh());
        $this->assertSame([$attachment], DB::table('fileables')->where('file_id', $file->file_id)->pluck('fileable_id')->all());
        $this->assertSame(1, (int) $file->file->use_count);
        $this->assertSame('original', Storage::disk('media')->get($file->file->getPathname()));
    }

    public function testEditorInstanceWithoutAnUploadGrantCannotCreateMedia(): void
    {
        $this->actingAs($this->owner);
        $this->postJson(route('media_library.upload'), [
            'instance_id' => (string) Str::uuid(),
            'file' => UploadedFile::fake()->create('document.txt', 1),
        ])->assertUnauthorized();
        $this->assertSame([], Storage::disk('media')->allFiles());
    }


    public function testGrantedCommentEditorUploadIsOwnedAndDownloadableByTheMember(): void
    {
        $instanceId = (string) Str::uuid();
        app('xe.config')->set('comment.'.$instanceId, ['instanceId' => $instanceId]);
        app('xe.permission')->register(
            app('xe.editor')->getPermKey($instanceId),
            (new Grant)->set('upload', Grant::USER_TYPE, [$this->owner->id])
        );

        $this->actingAs($this->owner)->postJson(route('media_library.upload'), [
            'instance_id' => $instanceId,
            'file' => UploadedFile::fake()->createWithContent('document.txt', 'comment attachment'),
        ])->assertOk();

        $entry = MediaLibraryFile::where('user_id', $this->owner->id)->sole();
        $this->assertSame('comment attachment', Storage::disk('media')->get($entry->file->getPathname()));
        $this->get(route('media_library.download_file', [$entry->id]))->assertOk();
    }

    public function testSearchAndDirectAccessStayWithinTheSiteEvenForAdmins(): void
    {
        $own = $this->file();
        $other = $this->file(owner: $this->user());
        $foreign = $this->file(site: 'other');
        $mixed = $this->file();
        $mixed->file->update(['site_key' => 'other']);
        $request = Request::create('/', 'GET', ['index_mode' => 1, 'keyword' => 'private-', 'orderType' => 4]);
        $request->setUserResolver(fn () => auth()->user());
        $this->actingAs($this->owner);
        $root = $this->handler->getFolderItem('');
        $items = $this->handler->getMediaLibraryFileList($root, $request);
        $this->assertSame([$own->id], array_column($items->items(), 'id'));

        $this->actingAs($this->user(Rating::SUPER));
        $items = $this->handler->getMediaLibraryFileList($root, $request);
        $this->assertEqualsCanonicalizing([$own->id, $other->id], array_column($items->items(), 'id'));
        $this->assertSame($other->id, $this->handler->getFileForUpdate($other->id)->id);
        foreach ([$foreign, $mixed] as $file) {
            $this->getJson(route('media_library.get_file', [$file->id]))->assertNotFound();
        }
    }

    public function testFolderAdministrationCannotReassignSitesAndMixedSubtreesCannotBeDeleted(): void
    {
        $folder = $this->folder();
        $this->actingAs($this->owner);
        $this->putJson(route('media_library.update_folder', [$folder]), ['name' => 'denied'])->assertNotFound();
        $this->getJson(route('media_library.index', ['folder_id' => $folder]))->assertNotFound();
        $this->actingAs($this->user(Rating::SUPER));
        $this->handler->updateFolder(Request::create('/', 'PUT', ['name' => 'renamed', 'site_key' => 'other']), $folder);
        $saved = MediaLibraryFolder::findOrFail($folder);
        $this->assertSame('renamed', $saved->name);
        $this->assertSame($this->site, $saved->site_key);
        $own = $this->file(folder: $folder);
        $this->file(site: 'other', folder: $folder);
        try {
            $this->handler->dropItems(Request::create('/', 'DELETE', ['target_ids' => [$folder]]));
            $this->fail('A folder cannot delete files belonging to another site.');
        } catch (NotFoundFileException) {
            $this->assertNotNull($saved->fresh());
            $this->assertNotNull($own->fresh());
            $this->assertTrue(Storage::disk('media')->exists($own->file->getPathname()));
        }
    }

    public function testForeignDestinationIsRejectedBeforeWritingAnUpload(): void
    {
        $this->actingAs($this->user(Rating::SUPER));
        $request = Request::create('/', 'POST', ['folder_id' => $this->folder('other')], [], [
            'file' => UploadedFile::fake()->create('document.txt', 1),
        ]);
        try {
            app(MediaLibraryController::class)->upload($request);
            $this->fail('A foreign folder cannot receive an upload.');
        } catch (NotFoundFolderException) {
            $this->assertSame([], Storage::disk('media')->allFiles());
        }
    }

    private function user(string $rating = Rating::USER): User
    {
        $user = new User;
        $user->id = (string) Str::uuid();
        $user->rating = $rating;

        return $user;
    }

    private function folder(?string $site = null): string
    {
        $id = (string) Str::uuid();
        DB::table('media_library_folders')->insert([
            'id' => $id, 'parent_id' => $this->root, 'site_key' => $site ?? $this->site,
            'disk' => 'media', 'ordering' => 0, 'name' => $id,
        ]);

        return $id;
    }

    private function file(?User $owner = null, ?string $site = null, ?string $folder = null): MediaLibraryFile
    {
        $site ??= $this->site;
        $owner ??= $this->owner;
        $id = (string) Str::uuid();
        $path = 'public/media_library';
        Storage::disk('media')->put($path.'/'.$id, 'original');
        DB::table('files')->insert([
            'id' => $id, 'user_id' => $owner->id, 'site_key' => $site, 'disk' => 'media',
            'path' => $path, 'filename' => $id, 'clientname' => 'document.txt',
            'mime' => 'text/plain', 'size' => 8, 'use_count' => 1,
        ]);

        return MediaLibraryFile::create([
            'file_id' => $id, 'folder_id' => $folder ?? $this->root, 'site_key' => $site,
            'user_id' => $owner->id, 'title' => 'private-'.$id,
        ]);
    }
}
