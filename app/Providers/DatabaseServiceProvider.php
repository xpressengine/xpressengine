<?php

/**
 * DatabaseServiceProvider.php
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

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\ServiceProvider;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnection;

/**
 * Class DatabaseServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class DatabaseServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot()
    {
        if ($this->app['config']->get('database.query_log') === true) {
            $logger = new Logger('log', [new RotatingFileHandler(storage_path('logs/query.log'), 7, Logger::INFO)]);

            $this->app['events']->listen(
                QueryExecuted::class,
                static function (QueryExecuted $executed) use ($logger) {
                    $prep = $executed->sql;

                    foreach ($executed->bindings as $binding) {
                        if ($binding instanceof DateTimeInterface) {
                            $binding = new Carbon(
                                $binding->format('Y-m-d H:i:s.u'),
                                $binding->getTimezone(),
                            );
                        }

                        $prep = preg_replace('#\?#', is_numeric($binding) ? $binding : "'".$binding."'", $prep, 1);
                    }

                    $logger->info($prep);
                },
            );
        }

        DynamicModel::setKeyGen($this->app['xe.keygen']);
        DynamicModel::setConnectionResolver($this->app['xe.db']);
        DynamicModel::setEventDispatcher($this->app['events']);

        VirtualConnection::setCache($this->app['cache']->driver('schema'));
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        DynamicModel::clearBootedModels();

        $this->app->singleton('xe.db.proxy', function ($app) {
            return ProxyManager::instance($app['xe.register']);
        });

        $this->app->singleton(DatabaseHandler::class, function ($app) {
            $proxyClass = $app['xe.interception']->proxy(DatabaseHandler::class, 'XeDB');

            return new $proxyClass($app['db'], $app['xe.db.proxy']);
        });

        $this->app->alias(DatabaseHandler::class, 'xe.db');
    }
}
