<?php

/**
 * Class AppConfigServiceProvider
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

use Illuminate\Support\ServiceProvider;

/**
 * Class AppConfigServiceProvider
 *
 * AppConfig provider 구성을 역할별 하위 provider로 위임하는 진입점이다.
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AppConfigServiceProvider extends ServiceProvider
{
    /**
     * AppConfig 도메인 하위 provider 목록이다.
     *
     * @var list<class-string<ServiceProvider>>
     */
    private array $providers = [
        AppConfigBindServiceProvider::class,
    ];

    public function register(): void
    {
        foreach ($this->providers as $provider) {
            $this->app->register($provider);
        }
    }
}
