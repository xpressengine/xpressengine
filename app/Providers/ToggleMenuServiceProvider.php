<?php

/**
 * ToggleMenuServiceProvider.php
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
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\ToggleMenu\ToggleMenuHandler;

/**
 * Class ToggleMenuServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class ToggleMenuServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(ToggleMenuHandler::class, function ($app) {
            return $this->createToggleMenuHandler($app);
        });

        $this->app->alias(ToggleMenuHandler::class, 'xe.toggleMenu');
    }

    private function createToggleMenuHandler(Application $app): ToggleMenuHandler
    {
        $proxyClass = $app[InterceptionHandler::class]->proxy(ToggleMenuHandler::class, 'ToggleMenu');

        return new $proxyClass($app['xe.pluginRegister'], $app[ConfigManager::class], $app);
    }
}
