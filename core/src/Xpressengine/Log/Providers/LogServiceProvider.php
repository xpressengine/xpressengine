<?php

/**
 * Class LogServiceProvider
 *
 * @category    Log
 * @package     Xpressengine\Log\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\Log\Actions\InitializeLoggersAction;
use Xpressengine\Log\Enums\LoggerGroupKey;
use Xpressengine\Log\Loggers\AuthLogger;
use Xpressengine\Log\Loggers\UserLogger;
use Xpressengine\Log\Resolvers\Contracts\LogDetailResolver;
use Xpressengine\Log\Resolvers\LogDetailResolver as ChainLogDetailResolver;
use Xpressengine\Log\Resolvers\Strategies\LoggerDetailStrategy;
use Xpressengine\Log\Stores\LoggerStore;

/**
 * Class LogServiceProvider
 *
 * Log 모듈 바인딩과 초기화 규약을 등록한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LogServiceProvider extends ServiceProvider
{
    /**
     * Log 모듈의 Store/Resolver 바인딩을 등록한다.
     */
    public function register(): void
    {
        $this->registerBindings();
        $this->registerLoggerStoreResolving();
    }

    /**
     * 부트 완료 시점 로거 초기화 훅을 설정한다.
     */
    public function boot(): void
    {
        $this->app->booted(
            function (): void {
                $initializeLoggersAction = $this->app->make(
                    InitializeLoggersAction::class,
                );

                $initializeLoggersAction->execute($this->app);
            },
        );
    }

    /**
     * LoggerStore/LogDetailResolver 바인딩을 등록한다.
     */
    private function registerBindings(): void
    {
        $this->app->singleton(LoggerStore::class);

        $this->app->singleton(
            LogDetailResolver::class,
            static fn ($application): LogDetailResolver => new ChainLogDetailResolver([
                new LoggerDetailStrategy($application->make(LoggerStore::class)),
            ]),
        );
    }

    /**
     * LoggerStore 해석 시 기본 로거를 동적으로 등록하는 resolving 훅을 설정한다.
     */
    private function registerLoggerStoreResolving(): void
    {
        $this->app->resolving(
            LoggerStore::class,
            static function (LoggerStore $loggerStore): void {
                $loggerStore->appendLogger(
                    LoggerGroupKey::ADMIN->value,
                    AuthLogger::class,
                );

                $loggerStore->appendLogger(
                    LoggerGroupKey::ADMIN->value,
                    UserLogger::class,
                );
            },
        );
    }
}
