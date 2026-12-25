<?php

/**
 * Class UIObjectServiceProvider
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Class UIObjectServiceProvider
 *
 * UIObject 도메인 provider들을 하나의 진입점으로 묶는다.
 *
 * - config/app.php에는 이 provider만 노출하고, 내부에서 세부 provider를 조합한다.
 * - 실제 binding, Blade bridge, component registration, view namespace 등록 책임은 하위 provider에 위임한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectServiceProvider extends ServiceProvider
{
    /**
     * UIObject 도메인 책임을 목적별 provider로 분배한다.
     */
    public function register(): void
    {
        foreach ($this->providers() as $providerClass) {
            $this->app->register($providerClass);
        }
    }

    /**
     * 등록 순서는 이벤트 subscriber가 초기 alias 등록보다 먼저 준비되도록 고정한다.
     *
     * UIObjectHandler를 처음 생성할 때 설정 기반 alias마다 UIObjectAliasRegistered 이벤트가 발행된다.
     * 따라서 Blade bridge subscriber가 이 초기 동기화 이벤트를 놓치지 않도록
     * UIObjectEventServiceProvider를 먼저 등록한다.
     *
     * @return array<int, class-string<ServiceProvider>>
     */
    private function providers(): array
    {
        return [
            UIObjectEventServiceProvider::class,
            UIObjectBindServiceProvider::class,
            UIObjectComponentServiceProvider::class,
        ];
    }
}
