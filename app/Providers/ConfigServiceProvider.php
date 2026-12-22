<?php

/**
 * ConfigServiceProvider.php
 *
 * PHP version 7
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class ConfigServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(ConfigManager::class, static function (Application $app): ConfigManager {
            $repository = new DatabaseRepository($app[DatabaseHandler::class]->connection());

            if ($app['config']->get('app.debug') !== true) {
                $repository = new CacheDecorator($repository, $app['cache.store']);
            }

            $proxy = $app[InterceptionHandler::class]->proxy(ConfigManager::class, 'XeConfig');

            return new $proxy($repository);
        });

        $this->app->alias(ConfigManager::class, 'xe.config');
    }
}
