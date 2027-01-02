<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage as XeStorage;

final class EditorAttachmentScopeTest extends ApplicationUserTestCase
{
    public function test_one_editor_cannot_detach_or_adopt_other_sources_on_the_same_document(): void
    {
        $disk = Storage::fake('private');
        $owner = $this->user();
        $this->actingAs($owner);
        $storage = app(XeStorage::class);
        $editor = app(EditorHandler::class);
        $target = (string) Str::uuid();
        $outside = $storage->create('external', 'editor', 'other.txt', 'private', null, $owner);
        $first = $storage->create('first', 'media_library', 'body.txt', 'private', null, $owner);
        $second = $storage->create('second', 'editor', 'summary.txt', 'private', null, $owner);
        $storage->bind($target, $outside);
        $storage->syncEditor($target, 'body', [$first->id, $first->id]);
        $storage->syncEditor($target, 'summary', [$second->id]);
        $ids = static fn (string $instance) => array_map(static fn (File $f) => $f->id, $editor->getFiles($target, $instance));
        self::assertSame([$first->id], $ids('body'));
        self::assertSame([$second->id], $ids('summary'));
        $storage->syncEditor($target, 'body', [$outside->id, $second->id]);
        self::assertSame([], $ids('body'));
        self::assertSame([$second->id], $ids('summary'));
        self::assertTrue($storage->isAttached($target, $outside));
        self::assertFalse($storage->isAttached($target, $first));
        self::assertSame('external', $disk->get($outside->getPathname()));
        self::assertSame(1, (int) $outside->fresh()->use_count);
        self::assertSame(1, (int) $second->fresh()->use_count);
    }

    public function test_cross_site_selection_does_not_partially_change_the_document(): void
    {
        Storage::fake('private');
        $owner = $this->user();
        $storage = app(XeStorage::class);
        $target = (string) Str::uuid();
        $local = $storage->create('local', 'editor', 'local.txt', 'private', null, $owner);
        $foreign = $storage->create('other', 'editor', 'other.txt', 'private', null, $owner);
        DB::table('files')->where('id', $foreign->id)->update(['site_key' => 'other-site']);

        try {
            $storage->syncEditor($target, 'body', [$local->id, $foreign->id]);
            self::fail('An attachment from another site was accepted.');
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            self::assertFalse($storage->isAttached($target, $local));
            self::assertFalse($storage->isAttached($target, $foreign));
        }
    }

    public function test_legacy_editor_files_remain_editable_and_unknown_files_survive_an_empty_save(): void
    {
        Storage::fake('private');
        $owner = $this->user();
        $this->actingAs($owner);
        $target = (string) Str::uuid();
        $storage = app(XeStorage::class);
        $old = $storage->create('old', 'public/editor', 'old.txt', 'private', null, $owner);
        $unknown = $storage->create('import', 'legacy', 'legacy.txt', 'private', null, $owner);

        foreach ([$old, $unknown] as $file) {
            $storage->bind($target, $file);
        }
        DB::table('fileables')->where('fileable_id', $target)->update(['editor_instance_id' => null]);
        $files = app(EditorHandler::class)->getFiles($target, 'body');
        self::assertCount(1, $files);
        self::assertSame($old->id, $files[0]->id);
        $storage->syncEditor($target, 'body', [$old->id]);
        self::assertSame([], app(EditorHandler::class)->getFiles($target, 'summary'));
        self::assertSame(1, (int) $old->fresh()->use_count);
        $storage->syncEditor($target, 'body', []);
        self::assertTrue($storage->isAttached($target, $unknown));
        self::assertFalse($storage->isAttached($target, $old));
        self::assertSame(1, (int) $unknown->fresh()->use_count);
    }
}
