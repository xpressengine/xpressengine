<?php

/**
 * MediaLibraryFolderTest.php
 *
 * PHP version 7
 *
 * @category    Tests
 * @package     Xpressengine\Tests\MediaLibrary
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace Xpressengine\Tests\MediaLibrary;

use Illuminate\Support\Facades\DB;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\Migrations\MediaLibraryMigration;
use Xpressengine\Tests\Database\ModelTestCase;

require_once __DIR__.'/../Database/ModelTestCase.php';

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class MediaLibraryFolderTest extends ModelTestCase
{
    public function testEagerLoadingPreservesFolderIdsForFilesAndHierarchy()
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

    protected function setUp(): void
    {
        parent::setUp();
        (new MediaLibraryMigration)->install();
    }
}
