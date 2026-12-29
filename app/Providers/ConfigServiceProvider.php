<?php

/**
 * Class ConfigServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Repositories\CacheDecorator;
use Xpressengine\Config\Repositories\DatabaseRepository;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class ConfigServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfigServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerConfigManager();
    }

    private function registerConfigManager(): void
    {
        $this->app->singleton(
            ConfigManager::class,
            function (Application $app): ConfigManager {
                return $this->createConfigManager($app);
            },
        );

        $this->app->alias(ConfigManager::class, 'xe.config');
    }

    private function createConfigManager(Application $app): ConfigManager
    {
        $proxyClass = $app->make(InterceptionHandler::class)->proxy(
            targetClass: ConfigManager::class,
            alias: 'XeConfig',
        );

        return new $proxyClass($this->createConfigRepository($app));
    }

    private function createConfigRepository(Application $app)
    {
        $configRepository = new DatabaseRepository($app->make(DatabaseHandler::class)->connection());

        if ($app->make('config')->get('app.debug') === true) {
            return $configRepository;
        }

        return new CacheDecorator($configRepository, $app->make('cache.store'));
    }
}
