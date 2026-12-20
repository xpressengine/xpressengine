<?php

/**
 * Class MediaLibraryFolderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace Xpressengine\Tests\MediaLibrary;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\Migrations\MediaLibraryMigration;
use Xpressengine\Migrations\StorageMigration;
use Xpressengine\Tests\Database\ModelTestCase;

require_once __DIR__.'/../Database/ModelTestCase.php';

/**
 * Class MediaLibraryFolderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class MediaLibraryFolderTest extends ModelTestCase
{
    public function test_eager_loading_preserves_file_and_hierarchy_ids(): void
    {
        $parentId = '00519625-cc74-4e40-847b-68bd675e748d';
        $childId = '5e97ab97-2ea4-4288-8e23-c17007548662';
        $fileId = 'e57512b2-6304-4381-ae60-eaac13549898';

        DB::table('media_library_folders')->insert([
            [
                'id' => $parentId,
                'parent_id' => '',
                'disk' => 'media',
                'name' => 'Parent',
                'ordering' => 0,
            ],
            [
                'id' => $childId,
                'parent_id' => $parentId,
                'disk' => 'media',
                'name' => 'Child',
                'ordering' => 0,
            ],
        ]);
        DB::table('media_library_folder_closure')->insert([
            'ancestor' => $parentId,
            'descendant' => $childId,
            'depth' => 1,
        ]);
        DB::table('media_library_files')->insert([
            'id' => $fileId,
            'file_id' => $fileId,
            'folder_id' => $childId,
        ]);

        $folders = MediaLibraryFolder::with([
            'files',
            'ancestors',
            'descendants',
        ])
            ->findMany([
                $parentId,
                $childId,
            ])->keyBy('id');

        $this->assertSame([$fileId], $folders[$childId]->files->modelKeys());
        $this->assertSame([$parentId], $folders[$childId]->ancestors->modelKeys());
        $this->assertSame([$childId], $folders[$parentId]->descendants->modelKeys());
    }

    public function test_fresh_install_can_persist_original_file_tracking(): void
    {
        DB::table('media_library_files')->insert([
            'id' => 'edited',
            'file_id' => 'current-file',
            'origin_file_id' => 'original-file',
            'folder_id' => 'root',
        ]);

        $this->assertSame(
            'original-file',
            DB::table('media_library_files')->where(
                'id',
                'edited',
            )->value('origin_file_id'),
        );
    }

    public function test_update_repairs_config_and_original_tracking_column(): void
    {
        Schema::table('media_library_files', function ($table) {
            $table->dropColumn('origin_file_id');
        });
        Schema::create('config', function ($table) {
            $table->string('name');
            $table->text('vars');
            $table->string('site_key');
        });

        (new StorageMigration)->install();

        if (! class_exists('DB', false)) {
            class_alias(DB::class, 'DB');
        }

        DB::table('media_library_folders')->insert([
            'id' => 'root',
            'parent_id' => '',
            'disk' => 'media',
            'name' => '/',
            'ordering' => 0,
        ]);

        $migration = new MediaLibraryMigration;

        $this->assertFalse($migration->checkUpdated());

        $migration->update();

        $this->assertSame(
            'default',
            DB::table('config')->where('name', 'media_library')->value('site_key'),
        );

        DB::table('media_library_files')->insert([
            'id' => 'edited',
            'file_id' => 'current-file',
            'origin_file_id' => 'original-file',
            'folder_id' => 'root',
        ]);

        $this->assertSame(
            'original-file',
            DB::table('media_library_files')->where(
                'id',
                'edited',
            )->value('origin_file_id'),
        );
        $this->assertTrue($migration->checkUpdated());
    }

    protected function setUp(): void
    {
        parent::setUp();

        (new MediaLibraryMigration)->install();
    }
}
