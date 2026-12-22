<?php

declare(strict_types=1);

namespace Xpressengine\Tests\Theme;

use Illuminate\Container\Container;

use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use Xpressengine\Theme\Providers\ThemeBindServiceProvider;
use Xpressengine\Theme\Stores\ThemeEntityCacheStore;

final class ThemeEntityCacheStoreTest extends TestCase
{
    public function test_provider_uses_the_application_storage_for_theme_view_cache(): void
    {
        $original = Container::getInstance();

        try {
            $app = new Application(dirname(__DIR__, 3));
            $app->useStoragePath($app->basePath('custom-storage'));
            $app->register(FilesystemServiceProvider::class);
            $app->register(ThemeBindServiceProvider::class);

            $store = $app->make(ThemeEntityCacheStore::class);
            $view = 'themes/example/views/layout.blade.php';

            self::assertSame(
                $app->storagePath('app/theme/views/'.md5($view)),
                $store->resolveCacheFilePath($view),
            );
        } finally {
            Container::setInstance($original);
        }
    }
}
