<?php

/**
 * Class SwapImageTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\MediaLibrary;

use App\Facades\XeMedia;
use App\Facades\XeSite;
use App\Facades\XeStorage;
use App\Providers\MediaServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Storage as StorageFacade;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyGenerator;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Media\CommandFactory;
use Xpressengine\Media\Handlers\ImageHandler;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Repositories\ImageRepository;
use Xpressengine\MediaLibrary\MediaLibraryHandler;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFileRepository;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFolderRepository;
use Xpressengine\Migrations\MediaLibraryMigration;
use Xpressengine\Migrations\MediaMigration;
use Xpressengine\Migrations\StorageMigration;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Distributors\Constructs\Distributor;
use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Tests\Database\ModelTestCase;
use Xpressengine\User\Models\User;

require_once __DIR__.'/../Database/ModelTestCase.php';

/**
 * Class SwapImageTest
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
final class SwapImageTest extends ModelTestCase
{
    use MockeryPHPUnitIntegration;

    private string $root;

    private ?ContainerContract $previous = null;

    private FilesystemManager $disks;

    private string $originalBytes;

    private string $replacementBytes;

    private string $originalThumbnailBytes;

    private string $replacementThumbnailBytes;

    public static function placements(): array
    {
        return [
            [
                'media',
            ],
            [
                'other',
            ],
        ];
    }

    public function test_non_xe_identity_cannot_replace_an_image(): void
    {
        [$entry, $replacement] = $this->files('other');
        $auth = m::mock();
        $auth->shouldReceive('authenticate')->andReturn(m::mock(\Illuminate\Contracts\Auth\Authenticatable::class));
        $previous = app('auth');
        app()->instance('auth', $auth);
        Facade::clearResolvedInstance('auth');

        try {
            $this->expectException(\Xpressengine\Support\Exceptions\AccessDeniedHttpException::class);
            app(MediaLibraryHandler::class)->swapImageFile($entry, $replacement);
        } finally {
            app()->instance('auth', $previous);
            Facade::clearResolvedInstance('auth');
            $this->assertSame($this->originalBytes, $this->disks->disk('media')->get('images/original.png'));
        }
    }

    #[DataProvider('placements')]
    public function test_cross_adapter_swap_keeps_original_tracking(string $replacementDisk): void
    {
        [$entry, $replacement] = $this->files($replacementDisk);

        app(MediaLibraryHandler::class)->swapImageFile($entry, $replacement);

        $this->assertSame(
            $this->replacementBytes,
            $this->disks->disk('media')->get('images/original.png'),
        );
        $this->assertSame(
            $this->originalBytes,
            $this->disks->disk($replacementDisk)->get('images/replacement.png'),
        );
        $this->assertSame('replacement', $entry->fresh()->origin_file_id);
        $this->assertSame(
            strlen($this->replacementBytes),
            (int) File::find('original')->size,
        );
        $this->assertSame(31, (int) Image::find('original')->meta->width);
        $this->assertSame('image/jpeg', File::find('original')->mime);
        $this->assertSame(
            $this->replacementThumbnailBytes,
            $this->disks->disk('media')->get('images/original-thumb.png'),
        );
        $this->assertSame(
            $this->originalThumbnailBytes,
            $this->disks->disk($replacementDisk)->get('images/replacement-thumb.png'),
        );
        $this->assertSame(
            strlen($this->replacementThumbnailBytes),
            (int) File::find('original-thumb')->size,
        );
        $this->assertSame('image/jpeg', File::find('original-thumb')->mime);
        $this->assertSame(15, (int) Image::find('original-thumb')->meta->width);
    }

    #[DataProvider('placements')]
    public function test_outer_rollback_restores_content_and_metadata(string $replacementDisk): void
    {
        [$entry, $replacement] = $this->files($replacementDisk);

        DB::beginTransaction();

        app(MediaLibraryHandler::class)->swapImageFile($entry, $replacement);

        DB::rollBack();

        $this->assertUnchanged($replacementDisk, $entry);
    }

    public function test_metadata_failure_restores_swapped_files(): void
    {
        [$entry, $replacement] = $this->files('media');

        MediaLibraryFile::updating(function (MediaLibraryFile $item) {
            if ($item->isDirty('origin_file_id')) {
                throw new RuntimeException('Metadata update failed.');
            }
        });

        try {
            app(MediaLibraryHandler::class)->swapImageFile($entry, $replacement);

            $this->fail('Expected metadata update failure.');
        } catch (RuntimeException $error) {
            $this->assertSame('Metadata update failed.', $error->getMessage());
        }

        $this->assertUnchanged('media', $entry);
    }

    public function test_cancelled_original_tracking_restores_files_and_metadata(): void
    {
        [$entry, $replacement] = $this->files('media');
        MediaLibraryFile::updating(static fn (MediaLibraryFile $item): bool => ! $item->isDirty('origin_file_id'));

        try {
            app(MediaLibraryHandler::class)->swapImageFile($entry, $replacement);
            $this->fail('A cancelled update was committed.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('cancelled', $error->getMessage());
        }

        $this->assertUnchanged('media', $entry);
    }

    public function test_repeated_swaps_keep_original_until_commit(): void
    {
        [$entry, $replacement] = $this->files('other');

        $handler = app(MediaLibraryHandler::class);
        $handler->swapImageFile($entry, $replacement);

        $latestBytes = $this->imageBytes(41, false);
        $this->storeImage('latest', 'other', $latestBytes, 41, 'image/png');

        DB::table('fileables')->insert([
            'file_id' => 'latest',
            'fileable_id' => 'entry',
        ]);

        DB::beginTransaction();

        $handler->swapImageFile($entry->fresh(), File::find('latest'));

        $this->assertSame(
            $this->replacementBytes,
            $this->disks->disk('other')->get('images/latest.png'),
        );

        DB::commit();

        $this->assertSame(
            $latestBytes,
            $this->disks->disk('media')->get('images/original.png'),
        );
        $this->assertSame(
            $this->originalBytes,
            $this->disks->disk('other')->get('images/replacement.png'),
        );
        $this->assertSame('replacement', $entry->fresh()->origin_file_id);
        $this->assertFalse($this->disks->disk('other')->exists('images/latest.png'));
        $this->assertNull(File::find('latest'));
        $this->assertFalse(DB::table('files_image')->where('file_id', 'latest')->exists());
    }

    public function test_adapter_move_failure_restores_content(): void
    {
        [$entry, $replacement] = $this->files('media');

        $disk = $this->disks->disk('media');
        $failing = m::mock($disk);
        $moves = 0;
        $failing->shouldReceive('move')->andReturnUsing(function ($from, $to) use ($disk, &$moves) {
            if (++$moves === 2) {
                throw new RuntimeException('Move failed.');
            }

            return $disk->move($from, $to);
        });
        $this->disks->set('media', $failing);

        try {
            app(MediaLibraryHandler::class)->swapImageFile($entry, $replacement);

            $this->fail('Expected adapter move failure.');
        } catch (RuntimeException $error) {
            $this->assertSame('Move failed.', $error->getMessage());
        }

        $this->assertUnchanged('media', $entry);

        $this->assertFalse($disk->exists('images/swap-temporary'));
    }

    public function test_cross_disk_write_failure_restores_both_files(): void
    {
        [$entry, $replacement] = $this->files('other');

        $disk = $this->disks->disk('other');
        $failing = m::mock($disk);
        $writes = 0;

        $failing->shouldReceive('put')
            ->andReturnUsing(function ($path, $content, $options = []) use ($disk, &$writes) {
                if (++$writes === 1) {
                    throw new RuntimeException('Write failed.');
                }

                return $disk->put($path, $content, $options);
            });
        $this->disks->set('other', $failing);

        try {
            app(MediaLibraryHandler::class)->swapImageFile($entry, $replacement);

            $this->fail('Expected adapter write failure.');
        } catch (RuntimeException $error) {
            $this->assertSame('Write failed.', $error->getMessage());
        }

        $this->assertUnchanged('other', $entry);
    }

    protected function setUp(): void
    {
        parent::setUp();

        (new StorageMigration)->install();
        (new MediaMigration)->install();
        (new MediaLibraryMigration)->install();

        DB::connection()->setTransactionManager(new DatabaseTransactionsManager);

        $this->previous = Container::getInstance();
        $app = Facade::getFacadeApplication();
        Container::setInstance($app);

        $this->root = sys_get_temp_dir().'/xe-swap-'.bin2hex(random_bytes(8));
        $app['config']['filesystems.disks'] = [];
        $this->disks = new FilesystemManager($app);

        foreach ([
            'media',
            'other',
        ] as $disk) {
            $this->disks->set(
                $disk,
                $this->disks->createLocalDriver([
                    'root' => $this->root.'/'.$disk,
                    'throw' => true,
                ]),
            );
        }

        $app->instance('filesystem', $this->disks);

        $site = m::mock();
        $site->shouldReceive('getCurrentSiteKey')->andReturn('default');
        $app->instance(SiteHandler::class, $site);

        $user = m::mock(User::class);
        $user->shouldReceive('isAdmin')->andReturn(false);
        $user->shouldReceive('getId')->andReturn('owner');

        $auth = m::mock();
        $auth->shouldReceive('authenticate')->andReturn($user);
        $app->instance('auth', $auth);

        Facade::clearResolvedInstance('auth');
        Facade::clearResolvedInstance(SiteHandler::class);

        foreach ([
            'Storage' => StorageFacade::class,
            'XeMedia' => XeMedia::class,
            'XeStorage' => XeStorage::class,
            'XeSite' => XeSite::class,
        ] as $alias => $class) {
            if (! class_exists($alias, false)) {
                class_alias($class, $alias);
            }
        }

        $app->instance(Keygen::class, new readonly class extends Keygen
        {
            public function generate(): string
            {
                return 'swap-temporary';
            }
        });

        $interception = new InterceptionHandler(
            new AdvisorRegistry,
            new ProxyGenerator(
                new EvalLoader,
                [
                    new ClassPipe,
                    new MethodDefinitionPipe,
                ],
            ),
        );

        $app->instance(InterceptionHandler::class, $interception);

        $storageClass = $interception->proxy(Storage::class, 'XeStorage');

        $app->instance(Distributor::class, m::mock(Distributor::class));
        $app->instance(FilesystemHandler::class, new FilesystemHandler($this->disks));
        $app->instance(ResponseFactory::class, m::mock(ResponseFactory::class));
        $app->instance(
            FilesystemConfigStore::class,
            new FilesystemConfigStore(new \Illuminate\Config\Repository),
        );

        $storage = $app->make($storageClass);

        $media = new MediaManager(
            $storage,
            new CommandFactory,
            [
                'type' => 'fit',
                'dimensions' => [],
            ],
        );

        $media->extend(
            Media::TYPE_IMAGE,
            new ImageHandler(new ImageRepository, $storage),
        );

        XeMedia::swap($media);
        XeStorage::swap($storage);

        $app->instance(MediaManager::class, $media);
        (new MediaServiceProvider($app))->boot();

        $app->instance(MediaLibraryFileRepository::class, new MediaLibraryFileRepository);
        $app->instance(
            MediaLibraryFolderRepository::class,
            new MediaLibraryFolderRepository,
        );

        $this->originalBytes = $this->imageBytes(21, false);
        $this->replacementBytes = $this->imageBytes(31, true);
        $this->originalThumbnailBytes = $this->imageBytes(11, false);
        $this->replacementThumbnailBytes = $this->imageBytes(15, true);
    }

    protected function tearDown(): void
    {
        while (DB::connection()->transactionLevel() > 0) {
            DB::connection()->rollBack();
        }

        Container::setInstance($this->previous);

        (new Filesystem)->deleteDirectory($this->root);

        parent::tearDown();
    }

    private function files(string $replacementDisk): array
    {
        $this->storeImage(
            'original',
            'media',
            $this->originalBytes,
            21,
            'image/png',
        );

        $this->storeImage(
            'replacement',
            $replacementDisk,
            $this->replacementBytes,
            31,
            'image/jpeg',
        );

        $this->storeImage(
            'original-thumb',
            'media',
            $this->originalThumbnailBytes,
            11,
            'image/png',
            'original',
        );

        $this->storeImage(
            'replacement-thumb',
            $replacementDisk,
            $this->replacementThumbnailBytes,
            15,
            'image/jpeg',
            'replacement',
        );

        DB::table('media_library_files')->insert([
            'id' => 'entry',
            'file_id' => 'original',
            'folder_id' => 'root',
            'site_key' => 'default',
            'user_id' => 'owner',
        ]);

        DB::table('fileables')->insert([
            'file_id' => 'replacement',
            'fileable_id' => 'entry',
        ]);

        return [
            MediaLibraryFile::find('entry'),
            File::find('replacement'),
        ];
    }

    private function storeImage(
        string $id,
        string $disk,
        string $bytes,
        int $width,
        string $mime,
        ?string $origin = null,
    ): void {
        DB::table('files')->insert([
            'id' => $id,
            'disk' => $disk,
            'path' => 'images',
            'filename' => $id.'.png',
            'origin_id' => $origin,
            'clientname' => $id.'.png',
            'mime' => $mime,
            'size' => strlen(
                $bytes,
            ),
            'use_count' => 1,
            'site_key' => 'default',
        ]);

        DB::table('files_image')->insert([
            'file_id' => $id,
            'width' => $width,
            'height' => 20,
            'code' => $origin === null ? null : 'S',
            'site_key' => 'default',
        ]);

        $this->disks->disk($disk)->put('images/'.$id.'.png', $bytes);
    }

    private function imageBytes(int $width, bool $jpeg): string
    {
        $image = imagecreatetruecolor($width, 20);

        ob_start();

        if ($jpeg) {
            imagejpeg($image);
        } else {
            imagepng($image);
        }

        return ob_get_clean();
    }

    private function assertUnchanged(string $replacementDisk, MediaLibraryFile $entry): void
    {
        $this->assertSame(
            $this->originalBytes,
            $this->disks->disk('media')->get('images/original.png'),
        );
        $this->assertSame(
            $this->replacementBytes,
            $this->disks->disk($replacementDisk)->get('images/replacement.png'),
        );
        $this->assertNull($entry->fresh()->origin_file_id);
        $this->assertSame(strlen($this->originalBytes), (int) File::find('original')->size);
        $this->assertSame(21, (int) Image::find('original')->meta->width);
        $this->assertSame('image/png', File::find('original')->mime);
        $this->assertSame(
            $this->originalThumbnailBytes,
            $this->disks->disk('media')->get('images/original-thumb.png'),
        );
        $this->assertSame(
            $this->replacementThumbnailBytes,
            $this->disks->disk($replacementDisk)->get('images/replacement-thumb.png'),
        );
        $this->assertSame(
            strlen($this->originalThumbnailBytes),
            (int) File::find('original-thumb')->size,
        );
        $this->assertSame('image/png', File::find('original-thumb')->mime);
        $this->assertSame(11, (int) Image::find('original-thumb')->meta->width);
    }
}
