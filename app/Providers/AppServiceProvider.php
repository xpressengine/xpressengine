<?php

/**
 * Class AppServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Foundation\Operations\OperationErrorClassifier;
use Xpressengine\Foundation\Operator;

/**
 * Class AppServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AppServiceProvider extends ServiceProvider
{
    private const string OPERATIONS_FILE_PATH = 'app/operations.json';

    private const string LOGIN_LOG_TABLE = 'user_login_log';

    public function register(): void
    {
        $this->registerLoginLogListener();

        $this->app->singleton(Operator::class, function () {
            $operationsFilePath = storage_path(path: self::OPERATIONS_FILE_PATH);

            return new Operator($operationsFilePath);
        });

        $this->app->singleton(OperationErrorClassifier::class, function () {
            return new OperationErrorClassifier;
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapThree();
        Blade::withoutDoubleEncoding();
    }

    private function registerLoginLogListener(): void
    {
        // Bind once to the dispatcher, including when the auth singleton is rebuilt.
        $this->app->make('events')->listen(Login::class, function (Login $event) {
            $this->recordLoginLog($this->app, $event);
        });
    }

    /**
     * @param Application $app
     */
    private function recordLoginLog($app, Login $event): void
    {
        if (! $this->hasLoginLogTable($app)) {
            return;
        }

        $app->make('db')->table(self::LOGIN_LOG_TABLE)->insert([
            'user_id' => $event->user->getAuthIdentifier(),
            'user_agent' => $app->make('request')->userAgent(),
            'ip' => $app->make('request')->ip(),
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * @param Application $app
     */
    private function hasLoginLogTable($app): bool
    {
        return $app->make('db')->connection()->getSchemaBuilder()->hasTable(self::LOGIN_LOG_TABLE);
    }
}
