<?php

/**
 * Class StorageDeletionTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Storage;

use App\Facades\XeStorage;
use App\Providers\MediaServiceProvider;
use Error;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyGenerator;
use Xpressengine\Media\CommandFactory;
use Xpressengine\Media\Handlers\ImageHandler;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Repositories\ImageRepository;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFileRepository;
use Xpressengine\Migrations\MediaLibraryMigration;
use Xpressengine\Migrations\MediaMigration;
use Xpressengine\Migrations\StorageMigration;
use Xpressengine\Storage\Actions\DeleteFileAction;
use Xpressengine\Storage\Distributors\Constructs\Distributor;
use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Tests\Database\ModelTestCase;

require_once __DIR__.'/../Database/ModelTestCase.php';

/**
 * Class StorageDeletionTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class StorageDeletionTest extends ModelTestCase
{
    use MockeryPHPUnitIntegration;

    private string $root;

    private Storage $storage;

    private $disk;

    private $previousContainer;

    private MediaManager $media;

    public function test_sync_deduplicates_and_removes_orphan_media(): void
    {
        $this->storage->sync('document', ['original', 'original']);

        $this->assertSame(['original'], DB::table('fileables')->pluck('file_id')->all());
        $this->assertSame(1, (int) $this->storage->find('original')->use_count);
        $this->assertNull($this->storage->find('derived'));
        $this->assertSame(['original'], DB::table('files_image')->pluck('file_id')->all());
        $this->assertFalse($this->disk->exists('files/derived'));
        $this->assertSame('original', $this->disk->get('files/original'));
    }

    public function test_outer_transaction_deletes_derived_files(): void
    {
        DB::beginTransaction();

        app(DeleteFileAction::class)->delete(File::find('original'));

        $this->assertSame(0, DB::table('files')->count());
        $this->assertSame(0, DB::table('fileables')->count());

        DB::rollBack();

        $this->assertOriginalState();
    }

    public function test_outer_commit_deletes_files_and_bindings(): void
    {
        DB::beginTransaction();

        $this->assertTrue($this->storage->delete(File::find('original')));
        $this->assertSame(0, DB::table('files')->count());
        $this->assertSame(0, DB::table('fileables')->count());
        $this->assertSame(0, DB::table('files_image')->count());
        $this->assertSame('original', $this->disk->get('files/original'));
        $this->assertSame('derived', $this->disk->get('files/derived'));

        DB::commit();

        $this->assertFalse($this->disk->exists('files/original'));
        $this->assertFalse($this->disk->exists('files/derived'));
    }

    public function test_outer_rollback_preserves_files_and_bindings(): void
    {
        DB::beginTransaction();

        $this->storage->delete(File::find('original'));

        DB::rollBack();

        $this->assertOriginalState();
    }

    public function test_savepoint_rollback_cancels_deferred_deletion(): void
    {
        DB::beginTransaction();
        DB::beginTransaction();

        $this->storage->delete(File::find('original'));

        DB::rollBack();
        DB::commit();

        $this->assertOriginalState();
    }

    public function test_database_failure_restores_files_and_bindings(): void
    {
        Image::deleting(function (File $file) {
            if ($file->id === 'original') {
                throw new RuntimeException('Database deletion failed.');
            }
        });

        try {
            $this->storage->delete(File::find('original'));

            $this->fail('Expected deletion failure.');
        } catch (RuntimeException $error) {
            $this->assertSame('Database deletion failed.', $error->getMessage());
        }

        $this->assertOriginalState();
    }

    public function test_media_failure_restores_metadata_and_bytes(): void
    {
        Image::deleting(function () {
            throw new RuntimeException('Media deletion failed.');
        });

        try {
            $this->media->delete(Image::find('original'));

            $this->fail('Expected media deletion failure.');
        } catch (RuntimeException $error) {
            $this->assertSame('Media deletion failed.', $error->getMessage());
        }

        $this->assertOriginalState();
    }

    public function test_library_failure_restores_entry_and_file(): void
    {
        DB::table('media_library_files')->insert([
            'id' => 'document',
            'file_id' => 'original',
            'folder_id' => 'root',
        ]);

        Image::deleting(function (File $file) {
            if ($file->id === 'original') {
                throw new Error('Library deletion failed.');
            }
        });

        try {
            (new MediaLibraryFileRepository())->delete(MediaLibraryFile::find('document'));

            $this->fail('Expected library deletion failure.');
        } catch (Error $error) {
            $this->assertSame('Library deletion failed.', $error->getMessage());
        }

        $this->assertSame(0, DB::connection()->transactionLevel());

        $this->assertTrue(DB::table('media_library_files')
            ->where('id', 'document')
            ->exists());
        $this->assertOriginalState();
    }

    protected function setUp(): void
    {
        parent::setUp();

        (new StorageMigration())->install();
        (new MediaMigration())->install();
        (new MediaLibraryMigration())->install();

        $this->previousContainer = Container::getInstance();
        $app = Facade::getFacadeApplication();
        Container::setInstance($app);

        $interception = new InterceptionHandler(
            new AdvisorRegistry(),
            new ProxyGenerator(
                new EvalLoader(),
                [
                    new ClassPipe(),
                    new MethodDefinitionPipe(),
                ],
            ),
        );

        $app->instance(InterceptionHandler::class, $interception);

        $storageClass = $interception->proxy(Storage::class, 'XeStorage');

        DB::connection()->setTransactionManager(new DatabaseTransactionsManager());

        $this->root = sys_get_temp_dir().'/xe-delete-'.bin2hex(random_bytes(8));
        $manager = new FilesystemManager(new Container());

        $this->disk = $manager->createLocalDriver([
            'root' => $this->root,
            'throw' => true,
        ]);

        $manager->set('test', $this->disk);

        $app->instance(Distributor::class, m::mock(Distributor::class));
        $app->instance(FilesystemHandler::class, new FilesystemHandler($manager));
        $app->instance(ResponseFactory::class, m::mock(ResponseFactory::class));
        $app->instance(
            FilesystemConfigStore::class,
            new FilesystemConfigStore(new \Illuminate\Config\Repository()),
        );

        $this->storage = $app->make($storageClass);
        $this->media = new MediaManager($this->storage, new CommandFactory(), []);
        $this->media->extend(
            Media::TYPE_IMAGE,
            new ImageHandler(new ImageRepository(), $this->storage),
        );

        $app->instance(MediaManager::class, $this->media);
        (new MediaServiceProvider($app))->boot();

        if (! class_exists('XeStorage', false)) {
            class_alias(XeStorage::class, 'XeStorage');
        }

        XeStorage::swap($this->storage);

        foreach ([
            'original' => null,
            'derived' => 'original',
        ] as $id => $origin) {
            DB::table('files')->insert([
                'id' => $id,
                'origin_id' => $origin,
                'disk' => 'test',
                'path' => 'files',
                'filename' => $id,
                'clientname' => $id,
                'mime' => 'image/png',
                'use_count' => 1,
                'size' => strlen($id),
                'site_key' => 'default',
            ]);

            DB::table('fileables')->insert([
                'file_id' => $id,
                'fileable_id' => 'document',
            ]);

            $this->disk->put('files/'.$id, $id);

            DB::table('files_image')->insert([
                'file_id' => $id,
                'width' => 20,
                'height' => 10,
            ]);
        }
    }

    protected function tearDown(): void
    {
        while (DB::connection()->transactionLevel() > 0) {
            DB::connection()->rollBack();
        }

        (new Filesystem())->deleteDirectory($this->root);

        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    private function assertOriginalState(): void
    {
        $this->assertSame(
            [
                'derived',
                'original',
            ],
            DB::table('files')->orderBy('id')->pluck('id')->all(),
        );

        $this->assertSame(
            [
                'derived',
                'original',
            ],
            DB::table('fileables')->orderBy('file_id')->pluck('file_id')->all(),
        );

        $this->assertSame('original', $this->disk->get('files/original'));
        $this->assertSame('derived', $this->disk->get('files/derived'));

        $this->assertSame(
            [
                'derived',
                'original',
            ],
            DB::table('files_image')->orderBy('file_id')->pluck('file_id')->all(),
        );

        $this->assertSame(
            [
                1,
                1,
            ],
            DB::table('files')->orderBy('id')->pluck('use_count')->all(),
        );
    }
}
