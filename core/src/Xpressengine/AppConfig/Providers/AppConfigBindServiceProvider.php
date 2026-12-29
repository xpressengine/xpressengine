<?php

/**
 * Class AppConfigBindServiceProvider
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\AppConfig\Providers;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\ServiceProvider;
use Xpressengine\AppConfig\Services\SmtpConfigService;
use Xpressengine\AppConfig\Stores\DebugConfigStore;
use Xpressengine\AppConfig\Stores\SmtpConfigStore;

/**
 * Class AppConfigBindServiceProvider
 *
 * application config 판정 서비스와 store를 컨테이너에 등록한다.
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AppConfigBindServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerStores();
        $this->registerServices();
    }

    /**
     * application config store singleton을 등록한다.
     */
    private function registerStores(): void
    {
        $this->app->singleton(
            DebugConfigStore::class,
            static fn ($application): DebugConfigStore => new DebugConfigStore(
                $application->make(ConfigRepository::class),
            ),
        );

        $this->app->singleton(
            SmtpConfigStore::class,
            static fn ($application): SmtpConfigStore => new SmtpConfigStore(
                $application->make(ConfigRepository::class),
            ),
        );
    }

    /**
     * application config service singleton을 등록한다.
     */
    private function registerServices(): void
    {
        $this->app->singleton(
            SmtpConfigService::class,
            static fn ($application): SmtpConfigService => new SmtpConfigService(
                $application->make(SmtpConfigStore::class),
            ),
        );
    }
}
