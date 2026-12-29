<?php

/**
 * Class WidgetServiceProvider
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Providers;

use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Widget\Models\Policies\WidgetBoxPolicy;
use Xpressengine\Widget\Models\WidgetBox;

/**
 * Class WidgetServiceProvider
 *
 * Widget provider 구성을 역할별 하위 provider로 위임하는 진입점이다.
 *
 * 외부 진입점인 service provider 클래스명은 유지한다.
 * 실제 bind/presenter/component 초기화는 하위 provider로 위임한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetServiceProvider extends ServiceProvider
{
    /**
     * Widget 도메인을 역할별로 초기화하는 하위 provider 목록이다.
     *
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [
        WidgetBindServiceProvider::class,
        WidgetPresenterServiceProvider::class,
        WidgetComponentServiceProvider::class,
    ];

    /**
     * Widget 도메인 하위 provider를 한 번에 등록한다.
     *
     * 진입점 provider는 조립 순서만 책임지고,
     * 실제 바인딩/프리젠터/컴포넌트 초기화는 각 전담 provider로 위임한다.
     */
    public function register(): void
    {
        foreach (self::PROVIDERS as $providerClass) {
            $this->app->register($providerClass);
        }
    }

    /**
     * Widget 도메인 모델 정책을 Laravel Gate에 연결한다.
     */
    public function boot(GateContract $gate): void
    {
        $gate->policy(WidgetBox::class, WidgetBoxPolicy::class);
    }
}
