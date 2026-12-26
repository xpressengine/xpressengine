<?php

/**
 * Class ComposerRouteCacheTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Plugin;

use Composer\Composer as ComposerApplication;
use Composer\Config;
use Composer\IO\NullIO;
use Composer\Script\Event;
use Composer\Script\ScriptEvents;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xpressengine\Foundation\Application;
use Xpressengine\Plugin\Composer\Composer;

/**
 * Class ComposerRouteCacheTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ComposerRouteCacheTest extends TestCase
{
    /**
     * @return array<string, array{
     *     ?string,
     *     bool
     * }>
     */
    public static function cacheLocations(): array
    {
        return [
            'default standalone path' => [
                null,
                false,
            ],
            'standalone project dotenv override' => [
                'runtime/plugin-routes.php',
                false,
            ],
            'active Artisan application bootstrap path' => [
                null,
                true,
            ],
        ];
    }

    #[DataProvider('cacheLocations')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_autoload_dump_removes_routes_without_booting(
        ?string $dotenvPath,
        bool $insideArtisan,
    ): void {
        $cwd = getcwd();

        self::assertIsString($cwd);

        $files = new Filesystem();
        $root = sys_get_temp_dir().'/xe-composer-routes-'.bin2hex(random_bytes(8));
        $files->ensureDirectoryExists($root);

        try {
            self::assertTrue(chdir($root));

            unset($_ENV['APP_ROUTES_CACHE'], $_SERVER['APP_ROUTES_CACHE']);

            putenv('APP_ROUTES_CACHE');

            $application = new Application($root);

            if ($insideArtisan) {
                define('__RUN_IN_ARTISAN__', true);

                $application->useBootstrapPath($root.'/host-bootstrap');
            }

            $routeCache = $application->getCachedRoutesPath();

            if ($dotenvPath !== null) {
                $files->put($root.'/.env', "APP_ROUTES_CACHE={$dotenvPath}\n");

                $routeCache = $application->basePath($dotenvPath);
            }

            $files->ensureDirectoryExists(dirname($routeCache));
            $files->put(
                $routeCache,
                '<?php throw new \RuntimeException("The pre-upgrade route cache must not be loaded.");',
            );

            $unrelatedCache = $application->getCachedEventsPath();
            $files->ensureDirectoryExists(dirname($unrelatedCache));
            $files->put($unrelatedCache, '<?php return [];');

            $composer = new ComposerApplication();
            $config = new Config(
                useEnvironment: false,
                baseDir: dirname(__DIR__, 3),
            );

            $composer->setConfig($config);

            Composer::postAutoloadDump(new Event(
                ScriptEvents::POST_AUTOLOAD_DUMP,
                $composer,
                new NullIO(),
            ));

            self::assertFalse(Application::getInstance()->isBooted());
            self::assertFileDoesNotExist($routeCache);
            self::assertFileExists($unrelatedCache);
        } finally {
            chdir($cwd);

            $files->deleteDirectory($root);
        }
    }
}
