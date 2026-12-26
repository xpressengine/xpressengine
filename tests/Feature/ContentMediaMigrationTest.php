<?php

/**
 * Class ContentMediaMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\CoreMigrationTestCase;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFolderRepository;
use Xpressengine\Migrations\CategoryMigration;
use Xpressengine\Migrations\ConfigMigration;
use Xpressengine\Migrations\MediaLibraryMigration;
use Xpressengine\Migrations\MediaMigration;
use Xpressengine\Migrations\SettingsMigration;
use Xpressengine\Migrations\SiteMigration;
use Xpressengine\Migrations\StorageMigration;
use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Storage\Actions\FileAttachmentAction;
use Xpressengine\Storage\Models\File;

/**
 * Class ContentMediaMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ContentMediaMigrationTest extends CoreMigrationTestCase
{
    #[DataProvider('engines')]
    public function test_reinstall_keeps_files_categories_and_site(string $engine): void
    {
        $this->useEngine($engine);

        $migrations = [
            new ConfigMigration(),
            new CategoryMigration(),
            new StorageMigration(),
            new MediaMigration(),
            new WidgetboxMigration(),
            new SiteMigration(),
            new SettingsMigration(),
        ];

        foreach ($migrations as $migration) {
            $migration->install();
        }

        DB::table('config')->insert([
            'site_key' => 'default',
            'name' => 'owned',
            'vars' => '{"keep":true}',
        ]);

        DB::table('category')->insert([
            'name' => 'Owned category',
            'site_key' => 'tenant',
        ]);

        $this->storeFile('stored', 3);

        DB::table('fileables')->insert([
            'file_id' => 'stored',
            'fileable_id' => 'document',
        ]);

        DB::table('widgetbox')->insert([
            'id' => 'owned',
            'title' => 'Owned box',
            'content' => '[{"saved":true}]',
            'options' => '{}',
            'site_key' => 'tenant',
        ]);

        DB::table('site')->insert([
            'site_key' => 'default',
            'host' => 'owned.example:8443',
        ]);

        $before = $this->rows([
            'config',
            'category',
            'files',
            'fileables',
            'widgetbox',
            'site',
        ]);

        foreach ($migrations as $migration) {
            $migration->install();
        }

        $this->assertSame($before, $this->rows(array_keys($before)));

        $this->assertTrue(Schema::hasIndex('widgetbox', ['site_key', 'id'], 'primary'));
        $this->assertTrue(Schema::hasIndex('files', ['disk', 'path', 'filename'], 'unique'));

        $useCount = DB::table('files')
            ->where('id', 'stored')
            ->value('use_count');

        $this->assertSame(3, (int) $useCount);
    }

    #[DataProvider('engines')]
    public function test_missing_site_keys_preserve_legacy_rows(string $engine): void
    {
        $this->useEngine($engine);

        foreach ([
            'category',
            'category_item',
            'category_closure',
            'files',
            'fileables',
        ] as $name) {
            Schema::create($name, static function (Blueprint $table) use ($name): void {
                $table->string('id')->primary();
                $table->string('saved');

                if ($name === 'fileables') {
                    $table->string('fileable_id', 36)->nullable();
                    $table->timestamp('created_at')->nullable();
                }

                if ($name === 'category') {
                    $table->string('site_key')->nullable();
                }
            });

            DB::table($name)->insert([
                'id' => $name,
                'saved' => 'keep-'.$name,
            ]
                + ($name === 'category' ? ['site_key' => 'tenant'] : []));
        }

        foreach ([new CategoryMigration(), new StorageMigration()] as $migration) {
            $migration->update();
            $migration->update();

            $this->assertTrue($migration->checkUpdated());
        }

        foreach ([
            'category',
            'category_item',
            'category_closure',
            'files',
            'fileables',
        ] as $name) {
            $row = DB::table($name)->sole();

            $this->assertSame('keep-'.$name, $row->saved);
            $this->assertSame($name === 'category' ? 'tenant' : 'default', $row->site_key);
        }
    }

    #[DataProvider('engines')]
    public function test_repair_keeps_metadata_and_public_root_lookup(string $engine): void
    {
        $this->useEngine($engine);

        (new ConfigMigration())->install();
        (new StorageMigration())->install();

        $this->storeFile('stored', 1);

        Schema::create('media_library_files', static function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('file_id');
            $table->string('folder_id');
            $table->string('title')->nullable();
            $table->timestamps();
        });

        Schema::create('media_library_folders', static function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('parent_id', 36);
            $table->string('disk');
            $table->string('name');
            $table->integer('ordering');
            $table->timestamps();
        });

        DB::table('media_library_folders')->insert([
            'id' => 'owned-folder',
            'parent_id' => '',
            'disk' => 'media',
            'name' => 'Owned folder',
            'ordering' => 7,
        ]);

        DB::table('media_library_files')->insert([
            'id' => 'owned-file',
            'file_id' => 'stored',
            'folder_id' => 'owned-folder',
            'title' => 'Owned caption',
        ]);

        $migration = new MediaLibraryMigration();

        $migration->update();

        $root = (new MediaLibraryFolderRepository())->getRootFolderItem();

        $this->assertNull($root->parent_id);
        $this->assertSame([$root->id], $root->ancestors(false)->get()->modelKeys());

        $before = $this->rows(
            [
                'media_library_folders',
                'media_library_files',
                'media_library_folder_closure',
                'config',
            ],
        );

        $migration->update();
        $migration->init();

        $this->assertSame($before, $this->rows(array_keys($before)));
        $this->assertSame(
            'Owned caption',
            DB::table('media_library_files')->where('id', 'owned-file')->value('title'),
        );
        $this->assertSame(
            7,
            (int) DB::table('media_library_folders')
                ->where(
                    'id',
                    'owned-folder',
                )
                ->value('ordering'),
        );
        $this->assertTrue($migration->checkUpdated());
        $this->assertTrue($this->column('media_library_folders', 'parent_id')['nullable']);
        $this->assertTrue(Schema::hasColumn('media_library_files', 'origin_file_id'));
    }

    #[DataProvider('engines')]
    public function test_binding_repair_avoids_double_counting(string $engine): void
    {
        $this->useEngine($engine);
        [$migration, $storage, $root] = $this->mediaLibraryWithStorage();

        foreach ([
            'fresh' => 0,
            'existing' => 0,
            'healthy' => 4,
            'shared' => 0,
        ] as $id => $count) {
            $this->storeFile($id, $count);

            DB::table('media_library_files')->insert([
                'id' => $id.'-entry',
                'file_id' => $id,
                'folder_id' => $root->id,
                'origin_file_id' => $id === 'shared' ? $id : null,
            ]);
        }

        DB::table('fileables')->insert([
            'file_id' => 'existing',
            'fileable_id' => 'existing-entry',
        ]);

        foreach (['healthy-entry', 'other-1', 'other-2', 'other-3'] as $owner) {
            DB::table('fileables')->insert([
                'file_id' => 'healthy',
                'fileable_id' => $owner,
            ]);
        }

        $migration->update();

        $before = $this->rows([
            'files',
            'fileables',
            'media_library_files',
        ]);

        $migration->update();

        $this->assertSame($before, $this->rows(array_keys($before)));

        foreach ([
            'fresh' => 1,
            'existing' => 1,
            'healthy' => 4,
            'shared' => 1,
        ] as $id => $count) {
            $this->assertSame(
                $count,
                (int) DB::table('files')
                    ->where('id', $id)
                    ->value('use_count'),
            );
            $this->assertTrue($storage->isAttached($id.'-entry', File::find($id)));
        }

        $this->assertSame(1, DB::table('fileables')->where('file_id', 'shared')->count());

        $this->assertSame(7, DB::table('fileables')->count());
        $this->assertTrue($migration->checkUpdated());
    }

    #[DataProvider('engines')]
    public function test_failed_binding_rolls_back_for_retry(string $engine): void
    {
        $this->useEngine($engine);
        [$migration, $storage, $root] = $this->mediaLibraryWithStorage();

        $this->storeFile('retry', 0);

        DB::table('media_library_files')->insert([
            'id' => 'retry-entry',
            'file_id' => 'retry',
            'folder_id' => $root->id,
        ]);

        $grammar = $this->connection->getQueryGrammar();
        $trigger = $grammar->wrapTable('reject_binding_count');
        $files = $grammar->wrapTable('files');
        $sql = $engine === 'sqlite'
            ? "CREATE TRIGGER {$trigger} BEFORE UPDATE OF use_count ON {$files} "
                ."BEGIN SELECT RAISE(ABORT, 'reject binding count'); END"
            : "CREATE TRIGGER {$trigger} BEFORE UPDATE ON {$files} FOR EACH ROW "
                ."SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'reject binding count'";

        $this->connection->unprepared($sql);

        try {
            $migration->update();

            $this->fail('The count failure must not leave a partially inserted file binding.');
        } catch (QueryException $error) {
            $this->assertStringContainsString('reject binding count', $error->getMessage());
        } finally {
            $this->connection->unprepared('DROP TRIGGER '.$trigger);
        }

        $this->assertSame(0, DB::table('fileables')->where('file_id', 'retry')->count());

        $this->assertSame(
            0,
            (int) DB::table('files')
                ->where('id', 'retry')
                ->value('use_count'),
        );
        $this->assertSame(
            'retry',
            DB::table('media_library_files')->where('id', 'retry-entry')->value('file_id'),
        );

        $migration->update();

        $before = $this->rows(['files', 'fileables']);

        $migration->update();

        $this->assertSame($before, $this->rows(['files', 'fileables']));
        $this->assertTrue($storage->isAttached('retry-entry', File::find('retry')));
        $this->assertSame(
            1,
            (int) DB::table('files')
                ->where('id', 'retry')
                ->value('use_count'),
        );
    }

    private function mediaLibraryWithStorage(): array
    {
        (new ConfigMigration())->install();
        (new StorageMigration())->install();

        $migration = new MediaLibraryMigration();
        $migration->install();
        $migration->installed();
        $migration->init();

        $root = (new MediaLibraryFolderRepository())->getRootFolderItem();
        $storage = $this->app->make(FileAttachmentAction::class);

        return [$migration, $storage, $root];
    }

    private function storeFile(string $id, int $useCount): void
    {
        DB::table('files')->insert([
            'id' => $id,
            'disk' => 'test',
            'path' => 'owned',
            'filename' => $id,
            'clientname' => $id.'.txt',
            'mime' => 'text/plain',
            'size' => 12,
            'use_count' => $useCount,
            'site_key' => 'default',
        ]);
    }
}
