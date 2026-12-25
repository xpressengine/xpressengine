<?php

/**
 * Class ThemeEntityCacheStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Stores;

use Illuminate\Filesystem\Filesystem;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Theme\ThemeEntity;

/**
 * Class ThemeEntityCacheStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeEntityCacheStore
{
    private array $themes = [];

    private ?string $siteKey = null;

    public function __construct(
        private readonly string $cacheDirectory,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
    }

    public function resolveCacheFilePath(string $themeFilePath): string
    {
        $extension = pathinfo($themeFilePath, PATHINFO_EXTENSION);

        return $extension !== '' && $extension !== 'php'
            ? storage_path('app/public/assets').'/'.md5($themeFilePath).'.'.$extension
            : $this->cacheDirectory.'/'.md5($themeFilePath);
    }

    public function hasCache(string $themeFilePath): bool
    {
        return $this->filesystem->exists($this->resolveCacheFilePath($themeFilePath));
    }

    public function remember(string $themeIdentifier, callable $factory): ThemeEntity
    {
        $site = app()->bound(SiteHandler::class) ? (string) app(SiteHandler::class)->getCurrentSiteKey() : '';

        if ($site !== $this->siteKey) {
            $this->clear();
            $this->siteKey = $site;
        }

        return $this->themes[$themeIdentifier] ??= $factory();
    }

    public function clear(): void
    {
        $this->themes = [];
    }
}
