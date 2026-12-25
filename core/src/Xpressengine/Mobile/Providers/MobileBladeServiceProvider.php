<?php

/**
 * Class MobileBladeServiceProvider
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Mobile\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Mobile\Directives\MobileBladeCondition;

/**
 * Class MobileBladeServiceProvider
 *
 * Mobile Blade 공개 계약을 Laravel 조건부 directive로 등록한다.
 *
 * [Compatibility]
 * `@mobileonly`와 `@desktoponly`는 테마와 플러그인 템플릿이 직접 참조하는 이름이므로 변경하지 않는다.
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileBladeServiceProvider extends ServiceProvider
{
    /**
     * Blade compiler가 준비된 이후 조건부 directive를 등록한다.
     */
    public function boot(): void
    {
        $this->registerBladeDirectives();
    }

    /**
     * Blade directive 이름과 조건 콜백을 한 provider 안에서 함께 등록한다.
     */
    private function registerBladeDirectives(): void
    {
        Blade::if(MobileBladeCondition::MOBILE_ONLY, MobileBladeCondition::mobileOnly(...));
        Blade::if(MobileBladeCondition::DESKTOP_ONLY, MobileBladeCondition::desktopOnly(...));
    }
}
