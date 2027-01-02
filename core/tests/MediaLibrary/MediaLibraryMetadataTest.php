<?php

/**
 * Class MediaLibraryMetadataTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\MediaLibrary;

use App\Facades\XeSite;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Xpressengine\Http\Request;
use Xpressengine\Keygen\Keygen;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFileRepository;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFolderRepository;
use Xpressengine\Migrations\MediaLibraryMigration;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\File;
use Xpressengine\Tests\Database\ModelTestCase;

require_once __DIR__.'/../Database/ModelTestCase.php';

/**
 * Class MediaLibraryMetadataTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class MediaLibraryMetadataTest extends ModelTestCase
{
    use MockeryPHPUnitIntegration;

    public function test_roots_use_null_parent_or_legacy_root(): void
    {
        MediaLibraryFolder::setKeyGen(
            new readonly class extends Keygen
            {
                public function generate(): string
                {
                    return 'root';
                }
            },
        );

        (new MediaLibraryMigration)->init();

        $root = (new MediaLibraryFolderRepository)->getRootFolderItem();

        $this->assertSame('root', $root->id);
        $this->assertNull($root->parent_id);
        $this->assertSame(['root'], $root->ancestors(false)->get()->modelKeys());

        $root->update(['parent_id' => '']);

        (new MediaLibraryMigration)->init();

        $this->assertSame(
            'root',
            (new MediaLibraryFolderRepository)->getRootFolderItem()->id,
        );
        $this->assertSame(1, MediaLibraryFolder::query()->count());
    }

    public static function searchTransports(): array
    {
        return [
            'query' => [
                'GET',
                false,
            ],
            'form' => [
                'POST',
                false,
            ],
            'json' => [
                'POST',
                true,
            ],
        ];
    }

    #[DataProvider('searchTransports')]
    public function test_folder_search_treats_symbols_literally(
        string $method,
        bool $json,
    ): void {
        $names = [
            'percent' => 'literal%name',
            'underscore' => 'literal_name',
            'zero' => 'literal0name',
            'slash' => 'literal\name',
            'escape' => 'literal!name',
            'other' => 'unrelated',
        ];

        foreach ($names as $id => $name) {
            DB::table('media_library_folders')->insert([
                'id' => $id,
                'parent_id' => '',
                'disk' => 'media',
                'name' => $name,
                'ordering' => 0,
            ]);
        }

        DB::table('media_library_folders')->insert([
            'id' => 'foreign',
            'parent_id' => '',
            'disk' => 'media',
            'name' => 'literal%_0\name',
            'ordering' => 0,
            'site_key' => 'foreign',
        ]);

        $repository = new MediaLibraryFolderRepository;

        foreach ([
            '%' => 'percent',
            '_' => 'underscore',
            '0' => 'zero',
            '\\' => 'slash',
            '!' => 'escape',
        ] as $keyword => $expected) {
            $input = ['keyword' => (string) $keyword];
            $request = $json
                ? Request::create(
                    '/',
                    $method,
                    server: ['CONTENT_TYPE' => 'application/json'],
                    content: json_encode($input, JSON_THROW_ON_ERROR),
                )
                : Request::create('/', $method, $input);

            $this->assertSame(
                [$expected],
                $repository->getFolderItems($request->input('keyword'))->modelKeys(),
            );
        }
    }

    public function test_unknown_target_cannot_widen_search(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MediaLibraryFile::query()->whereSearchTarget('user_id', 'owner');
    }

    public function test_title_generation_bounds_queries_for_long_runs_of_duplicates(): void
    {
        $rows = [];

        for ($i = 0; $i <= 20; $i++) {
            $rows[] = [
                'id' => 'entry-'.$i,
                'file_id' => 'stored-'.$i,
                'folder_id' => 'root',
                'site_key' => 'default',
                'title' => $i === 0 ? 'photo' : 'photo ('.$i.')',
            ];
        }

        DB::table('media_library_files')->insert($rows);
        $entry = MediaLibraryFile::find('entry-20');
        $entry->title = 'photo';
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $title = (new MediaLibraryFileRepository)->getGenerateTitle($entry);
            self::assertLessThanOrEqual(4, count(DB::getQueryLog()));
            self::assertStringStartsWith('photo (', $title);
            self::assertNotContains($title, array_column($rows, 'title'));
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_zero_title_is_stored_and_displayed(): void
    {
        DB::table('media_library_files')->insert([
            'id' => 'entry',
            'file_id' => 'stored',
            'folder_id' => 'root',
            'title' => 'old',
        ]);

        $entry = MediaLibraryFile::find('entry');
        $entry->setRelation('file', new File(['clientname' => 'original.png']));
        (new MediaLibraryFileRepository)->update($entry, ['title' => '0']);

        $this->assertSame('0', $entry->title);
        $this->assertSame('0', $entry->fresh()->title);
        $this->assertSame(
            '0',
            DB::table('media_library_files')->where('id', 'entry')->value('title'),
        );

        $entry->title = '';

        $this->assertSame('original.png', $entry->title);
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists('XeSite', false)) {
            class_alias(XeSite::class, 'XeSite');
        }

        if (! class_exists('DB', false)) {
            class_alias(DB::class, 'DB');
        }

        $site = m::mock(SiteHandler::class);
        $site->shouldReceive('getCurrentSiteKey')->andReturn('default');
        XeSite::swap($site);

        (new MediaLibraryMigration)->install();
    }
}
