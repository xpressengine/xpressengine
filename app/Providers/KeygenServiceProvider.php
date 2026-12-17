<?php

/**
 * KeygenServiceProvider.php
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

use Illuminate\Support\ServiceProvider;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Keygen\Keygen;

/**
 * Class KeygenServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class KeygenServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(Keygen::class, function ($app) {
            $proxyClass = $app[InterceptionHandler::class]->proxy(Keygen::class, 'XeKeygen');

            return new $proxyClass($app['config']['xe.uid']);
        });

        $this->app->alias(Keygen::class, 'xe.keygen');
    }
}
