<?php

/**
 * Class MediaLibraryBindServiceProvider
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\MediaLibrary\MediaLibraryHandler;
use Xpressengine\MediaLibrary\Services\NormalizeFileTitlesService;
use Xpressengine\MediaLibrary\Stores\MediaLibraryConfigStores;
use Xpressengine\MediaLibrary\Stores\MediaLibraryRuntimeConfigStore;

/**
 * Class MediaLibraryBindServiceProvider
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryBindServiceProvider extends ServiceProvider
{
    private const string MEDIA_LIBRARY_ALIAS = 'xe.media_library.handler';

    public function register(): void
    {
        $this->registerStores();
        $this->registerServices();
        $this->registerAliases();
    }

    private function registerStores(): void
    {
        $this->app->singleton(MediaLibraryConfigStores::class);
        $this->app->singleton(MediaLibraryRuntimeConfigStore::class);
    }

    private function registerServices(): void
    {
        $this->app->singleton(NormalizeFileTitlesService::class);
    }

    private function registerAliases(): void
    {
        $this->app->alias(
            MediaLibraryHandler::class,
            self::MEDIA_LIBRARY_ALIAS,
        );
    }
}
