<?php

/**
 * Class PresenterServiceProvider
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Class PresenterServiceProvider
 *
 * Presenter 도메인 Provider들을 하나의 진입점으로 묶어 등록한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PresenterServiceProvider extends ServiceProvider
{
    /**
     * Presenter 도메인 하위 provider 목록이다.
     *
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [
        PresenterBindServiceProvider::class,
        FrontendTagServiceProvider::class,
        PresenterInterceptServiceProvider::class,
    ];

    /**
     * Presenter 도메인 하위 provider를 한 번에 등록한다.
     */
    public function register(): void
    {
        foreach (self::PROVIDERS as $providerClass) {
            $this->app->register($providerClass);
        }
    }
}
