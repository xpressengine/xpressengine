<?php

/**
 * Class PluginMigrationPaths
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Migrations;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\PluginEntity;

/**
 * Class PluginMigrationPaths
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginMigrationPaths
{
    public const string GENERATED = 'migrations';

    public const string DATABASE = 'database/migrations';

    /**
     * @return list<string>
     */
    public static function resolve(PluginEntity $plugin, Filesystem $filesystem, array $paths = []): array
    {
        if ($paths !== []) {
            foreach ($paths as $path) {
                self::withinPlugin($plugin, $path);

                if (! $filesystem->exists($path)) {
                    throw new RuntimeException("Migration path [{$path}] does not exist.");
                }
            }

            return $paths;
        }

        foreach ([self::GENERATED, self::DATABASE] as $directory) {
            $path = $plugin->getPath($directory);

            if ($filesystem->isDirectory($path)) {
                $paths[] = self::withinPlugin($plugin, $path);
            }
        }

        if ($paths === []) {
            throw new RuntimeException('No migration directory found for plugin ['.$plugin->getId().'].');
        }

        return $paths;
    }

    public static function ensureDirectory(Filesystem $filesystem, string $path): void
    {
        $filesystem->ensureDirectoryExists($path, 0755);

        if (! $filesystem->isDirectory($path)) {
            throw new RuntimeException("Cannot make directory [{$path}]");
        }
    }

    public static function withinPlugin(PluginEntity $plugin, string $path): string
    {
        if (
            $path === ''
            || str_contains($path, "\0")
            || str_contains($path, '://')
            || preg_match('#(^|[/\\\\])\.\.?([/\\\\]|$)#', $path)
        ) {
            throw new RuntimeException('Invalid plugin migration path.');
        }

        $root = realpath($plugin->getPath());
        $ancestor = $path;

        while (! file_exists($ancestor) && ! is_link($ancestor)) {
            $ancestor = dirname($ancestor);
        }

        $resolved = realpath($ancestor);

        if (
            $root === false
            || $resolved === false
            || ($resolved !== $root && ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR))
        ) {
            throw new RuntimeException('Plugin migration path escapes the plugin.');
        }

        return $path;
    }
}
