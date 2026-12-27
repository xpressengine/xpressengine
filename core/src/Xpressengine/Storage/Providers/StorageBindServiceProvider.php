<?php

/**
 * Class StorageBindServiceProvider
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Providers;

use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Storage\Actions\DeleteFileAction;
use Xpressengine\Storage\Actions\DownloadFileAction;
use Xpressengine\Storage\Actions\FileAttachmentAction;
use Xpressengine\Storage\Actions\StoreUploadedFileAction;
use Xpressengine\Storage\Actions\ValidateUploadAction;
use Xpressengine\Storage\Actions\WriteFileAction;
use Xpressengine\Storage\Distributors\RoundRobinDistributor;
use Xpressengine\Storage\Factories\TempFileFactory;
use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Storage\Support\UrlMaker;

/**
 * Class StorageBindServiceProvider
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageBindServiceProvider extends ServiceProvider
{
    private const string STORAGE_ALIAS = 'xe.storage';

    private const string STORAGE_TEMP_ALIAS = 'xe.storage.temp';

    private const string STORAGE_INTERCEPTION_NAME = 'XeStorage';

    private const array CONTAINER_ALIASES = [
        Storage::class => self::STORAGE_ALIAS,
        TempFileFactory::class => self::STORAGE_TEMP_ALIAS,
    ];

    private const array SINGLETONS = [
        TempFileFactory::class,
    ];

    public function register(): void
    {
        $this->bindSingletons();
        $this->bindStorage();
        $this->bindAliases();
        $this->registerTempFileCleanup();
    }

    public function boot(): void
    {
        File::setContentReader(function (File $file): string {
            return $this->app->make(FilesystemHandler::class)->read($file);
        });

        File::setUrlMaker(
            $this->app->make(UrlMaker::class),
        );

    }

    private function bindSingletons(): void
    {
        foreach (self::SINGLETONS as $singleton) {
            $this->app->singleton($singleton);
        }
    }

    private function bindStorage(): void
    {
        $this->app->singleton(
            Storage::class,
            fn (Application $app): Storage => $this->createInterceptedStorage($app),
        );
    }

    private function createInterceptedStorage(Application $app): Storage
    {
        $storageDistributor = RoundRobinDistributor::fromFilesystemConfigStore(
            $app[FilesystemConfigStore::class],
            $app[FileRepository::class],
        );

        $proxyClass = $app[InterceptionHandler::class]->proxy(
            Storage::class,
            self::STORAGE_INTERCEPTION_NAME,
        );

        return new $proxyClass(
            $app[FileRepository::class],
            $storageDistributor,
            $app[ValidateUploadAction::class],
            $app[StoreUploadedFileAction::class],
            $app[WriteFileAction::class],
            $app[DownloadFileAction::class],
            $app[DeleteFileAction::class],
            $app[FileAttachmentAction::class],
        );
    }

    private function bindAliases(): void
    {
        foreach (self::CONTAINER_ALIASES as $abstract => $alias) {
            $this->app->alias($abstract, $alias);
        }
    }

    private function registerTempFileCleanup(): void
    {
        $this->app->terminating(function (): void {
            if ($this->app->resolved(TempFileFactory::class)) {
                $this->app->make(TempFileFactory::class)->destroyCreatedFiles();
            }
        });
    }
}
