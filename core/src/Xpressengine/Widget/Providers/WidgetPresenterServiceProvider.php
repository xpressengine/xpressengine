<?php

/**
 * Class WidgetPresenterServiceProvider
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

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Widget\Presenters\BootstrapPresenter;
use Xpressengine\Widget\Presenters\Concerns\AbstractWidgetLayoutPresenter;
use Xpressengine\Widget\Presenters\ContainerPresenter;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\WidgetBoxHandler;
use Xpressengine\Widget\WidgetHandler;

/**
 * Class WidgetPresenterServiceProvider
 *
 * Widget presenter 전역 설정과 등록을 담당한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetPresenterServiceProvider extends ServiceProvider
{
    /**
     * WidgetBox 편집 UI에서 선택 가능한 기본 presenter 목록이다.
     *
     * @var array<int, class-string<PresenterInterface>>
     */
    private const array WIDGET_BOX_PRESENTERS = [
        BootstrapPresenter::class,
        XEUIPresenter::class,
        ContainerPresenter::class,
    ];

    /**
     * WidgetBox presenter 목록 등록을 boot 완료 시점으로 지연한다.
     */
    public function register(): void
    {
        $this->app->booted(function (): void {
            $this->registerWidgetBoxPresenters(
                $this->app->make(WidgetBoxHandler::class),
            );
        });
    }

    /**
     * presenter 런타임 환경을 초기화한다.
     *
     * @throws BindingResolutionException
     */
    public function boot(): void
    {
        $widgetHandler = $this->app->make(WidgetHandler::class);

        AbstractWidgetLayoutPresenter::setWidgetCodeGenerator(
            static function (string $widgetId, array $inputs) use ($widgetHandler): string {
                // 비활성 플러그인의 위젯은 저장된 배치에 남겨 두고 출력에서만 제외한다.
                if ($widgetHandler->getClassName($widgetId) === null) {
                    return '';
                }

                return $widgetHandler->generateCode($widgetId, $inputs);
            },
        );
    }

    /**
     * 기본 presenter 목록 중 presenter 계약을 만족하는 class만 handler registry에 추가한다.
     */
    private function registerWidgetBoxPresenters(WidgetBoxHandler $widgetBoxHandler): void
    {
        foreach (self::WIDGET_BOX_PRESENTERS as $presenterClass) {
            $widgetBoxHandler->addPresenter($presenterClass);
        }
    }
}
