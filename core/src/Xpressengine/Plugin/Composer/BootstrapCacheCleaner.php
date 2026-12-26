<?php

declare(strict_types=1);

namespace Xpressengine\Plugin\Composer;

use FilesystemIterator;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use RuntimeException;
use Xpressengine\Foundation\Application;

final class BootstrapCacheCleaner
{
    public static function clear(): void
    {
        if (defined('__RUN_IN_ARTISAN__')) {
            $application = Application::getInstance();
        } else {
            $application = new Application(getcwd());
            (new LoadEnvironmentVariables)->bootstrap($application);
        }

        $routeCachePath = $application->getCachedRoutesPath();

        if (file_exists($routeCachePath) && ! @unlink($routeCachePath)) {
            clearstatcache(true, $routeCachePath);

            if (file_exists($routeCachePath)) {
                throw new RuntimeException("Failed to remove the stale route cache at [{$routeCachePath}].");
            }
        }

        foreach ([
            $application->getCachedPackagesPath(),
            $application->getCachedServicesPath(),
            $application->getCachedPluginsPath(),
        ] as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        $proxiesPath = $application->proxiesPath();

        if (! is_dir($proxiesPath)) {
            return;
        }

        foreach (new FilesystemIterator($proxiesPath, FilesystemIterator::SKIP_DOTS) as $file) {
            if ($file->isFile()) {
                @unlink($file->getPathname());
            }
        }
    }
}
