<?php

/**
 * Class CounterServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\Counter\Factory as CounterFactory;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class CounterServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CounterServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->singleton(
            CounterFactory::class,
            function ($app) {
                $interceptionHandler = $app[InterceptionHandler::class];

                return new CounterFactory($interceptionHandler);
            },
        );

        $this->app->alias(CounterFactory::class, 'xe.counter');
    }
}
