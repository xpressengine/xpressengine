<?php

/**
 * Class DatabaseServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\ServiceProvider;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnection;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Register\Container;

/**
 * Class DatabaseServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DatabaseServiceProvider extends ServiceProvider
{
    private const string QUERY_LOGGER_CHANNEL = 'query';

    private const string QUERY_LOG_FILE = 'logs/query.log';

    private const int QUERY_LOG_MAX_FILES = 7;

    public function register(): void
    {
        DynamicModel::clearBootedModels();

        $this->registerDatabaseProxyManager();
        $this->registerDatabaseHandler();
        $this->app->bind(
            VirtualConnectionInterface::class,
            function ($app): VirtualConnectionInterface {
                return $app[DatabaseHandler::class]->connection();
            },
        );
    }

    public function boot(): void
    {
        $this->registerQueryLoggerWhenEnabled();
        $this->configureDynamicModelDependencies();
        $this->configureVirtualConnectionCache();
    }

    private function registerDatabaseProxyManager(): void
    {
        $this->app->singleton(
            ProxyManager::class,
            function (Application $app): ProxyManager {
                return ProxyManager::instance($app->make(Container::class));
            },
        );

        $this->app->alias(ProxyManager::class, 'xe.db.proxy');
    }

    private function registerDatabaseHandler(): void
    {
        $this->app->singleton(
            DatabaseHandler::class,
            function (Application $app): DatabaseHandler {
                return $this->createDatabaseHandler($app);
            },
        );

        $this->app->alias(DatabaseHandler::class, 'xe.db');
    }

    private function createDatabaseHandler(Application $app): DatabaseHandler
    {
        $proxyClass = $app->make(InterceptionHandler::class)->proxy(
            targetClass: DatabaseHandler::class,
            alias: 'XeDB',
        );

        return new $proxyClass($app->make('db'), $app->make(ProxyManager::class));
    }

    private function registerQueryLoggerWhenEnabled(): void
    {
        if ($this->shouldLogQueries() === false) {
            return;
        }

        $this->registerQueryLogListener(queryLogger: $this->createQueryLogger());
    }

    private function shouldLogQueries(): bool
    {
        return $this->app->make('config')->get('database.log_queries') === true;
    }

    private function createQueryLogger(): Logger
    {
        $queryLogger = new Logger(self::QUERY_LOGGER_CHANNEL);

        $queryLogger->pushHandler(
            new RotatingFileHandler(
                filename: storage_path(self::QUERY_LOG_FILE),
                maxFiles: self::QUERY_LOG_MAX_FILES,
                level: Level::Info,
            ),
        );

        return $queryLogger;
    }

    private function registerQueryLogListener(Logger $queryLogger): void
    {
        $this->app->make('events')->listen(QueryExecuted::class, function (QueryExecuted $executed) use ($queryLogger): void {
            $queryLogger->info($this->interpolateQueryBindings(
                query: $executed->sql,
                bindings: $executed->bindings,
            ));
        });
    }

    private function configureDynamicModelDependencies(): void
    {
        DynamicModel::setKeyGen($this->app->make(Keygen::class));
        DynamicModel::setConnectionResolver($this->app->make(DatabaseHandler::class));
        DynamicModel::setEventDispatcher($this->app->make('events'));
    }

    private function configureVirtualConnectionCache(): void
    {
        VirtualConnection::setCache($this->app->make('cache')->driver('schema'));
    }

    private function interpolateQueryBindings(string $query, array $bindings): string
    {
        foreach ($bindings as $binding) {
            $query = preg_replace_callback('/\?/', function () use ($binding): string {
                return $this->formatQueryBinding($binding);
            }, $query, 1);
        }

        return $query;
    }

    private function formatQueryBinding(mixed $binding): string
    {
        if ($binding instanceof DateTimeInterface) {
            $binding = new Carbon($binding->format('Y-m-d H:i:s.u'), $binding->getTimezone());
        }

        if (is_numeric($binding)) {
            return (string) $binding;
        }

        return "'".(string) $binding."'";
    }
}
