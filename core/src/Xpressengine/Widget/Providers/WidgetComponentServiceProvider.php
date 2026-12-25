<?php

/**
 * Class WidgetComponentServiceProvider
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

use Illuminate\Support\ServiceProvider;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\UIObject\UIObjectHandler;
use Xpressengine\Widget\Components\UIObjects\WidgetBoxUIObject;
use Xpressengine\Widget\Components\UIObjects\WidgetGeneratorUIObject;
use Xpressengine\Widget\Components\UIObjects\WidgetRenderUIObject;
use Xpressengine\Widget\Components\Widgets\BoardTrend;
use Xpressengine\Widget\Components\Widgets\ContentInfo;
use Xpressengine\Widget\Components\Widgets\DownloadRank;
use Xpressengine\Widget\Components\Widgets\HtmlWidget;
use Xpressengine\Widget\Components\Widgets\MenuPrint;
use Xpressengine\Widget\Components\Widgets\StorageSpace;
use Xpressengine\Widget\Components\Widgets\SystemInfo;
use Xpressengine\Widget\Components\Widgets\UserInfo;
use Xpressengine\Widget\Components\Widgets\WelcomeMessage;
use Xpressengine\Widget\Components\WidgetSkins\BoardTrendSkin;
use Xpressengine\Widget\Components\WidgetSkins\ContentInfoSkin;
use Xpressengine\Widget\Components\WidgetSkins\DownloadRankSkin;
use Xpressengine\Widget\Components\WidgetSkins\HtmlWidgetSkin;
use Xpressengine\Widget\Components\WidgetSkins\MenuPrintSkin;
use Xpressengine\Widget\Components\WidgetSkins\StorageSpaceSkin;
use Xpressengine\Widget\Components\WidgetSkins\SystemInfoSkin;
use Xpressengine\Widget\Components\WidgetSkins\UserInfoSkin;
use Xpressengine\Widget\Components\WidgetSkins\WelcomeMessageSkin;

/**
 * Class WidgetComponentServiceProvider
 *
 * Widget 도메인 컴포넌트와 관련 UIObject alias를 런타임 registry에 연결한다.
 *
 * [설계 의도]
 * - Widget UIObject alias 소유권을 전역 config가 아니라 Widget 도메인 provider에 둬
 *   component 등록과 공개 alias 등록이 같은 변경 지점에서 관리되게 한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetComponentServiceProvider extends ServiceProvider
{
    /**
     * 등록할 Widget 도메인 컴포넌트 목록이다.
     *
     * @var array<int, class-string>
     */
    private array $components = [
        // Widgets
        StorageSpace::class,
        ContentInfo::class,
        SystemInfo::class,
        HtmlWidget::class,
        DownloadRank::class,
        MenuPrint::class,
        UserInfo::class,
        WelcomeMessage::class,
        BoardTrend::class,

        // Widget Skins
        SystemInfoSkin::class,
        ContentInfoSkin::class,
        StorageSpaceSkin::class,
        HtmlWidgetSkin::class,
        DownloadRankSkin::class,
        MenuPrintSkin::class,
        UserInfoSkin::class,
        WelcomeMessageSkin::class,
        BoardTrendSkin::class,

        // Widget UIObjects
        WidgetGeneratorUIObject::class,
        WidgetBoxUIObject::class,
        WidgetRenderUIObject::class,
    ];

    /**
     * Widget component registry와 UIObject alias registry를 각 공개 진입점에 연결한다.
     */
    public function register(): void
    {
        $this->registerComponents();
        $this->registerUIObjectAliases();
    }

    /**
     * Widget 도메인 component 등록 callback을 PluginRegister resolving 시점에 연결한다.
     *
     * [설계 의도]
     * - provider register 단계에서 PluginRegister를 강제로 resolve하지 않고,
     *   실제 registry가 준비되는 시점에만 component 추가 로직이 실행되게 한다.
     */
    private function registerComponents(): void
    {
        $this->app->resolving(
            abstract: PluginRegister::class,
            callback: fn (PluginRegister $pluginRegister) => $this->addComponents(
                $pluginRegister,
            ),
        );
    }

    /**
     * Widget 도메인 component class를 PluginRegister에 추가한다.
     *
     * [정책]
     * - 중복 등록으로 기존 component id 계약을 덮어쓰지 않도록
     *   이미 등록된 컴포넌트는 건너뛴다.
     */
    private function addComponents(PluginRegister $pluginRegister): void
    {
        foreach ($this->components as $component) {
            if (method_exists($pluginRegister, 'exists') && $pluginRegister->exists($component)) {
                continue;
            }

            $pluginRegister->add($component);
        }
    }

    /**
     * Widget 도메인 UIObject alias 등록 callback을 UIObjectHandler resolving 시점에 연결한다.
     *
     * [설계 의도]
     * - provider register 단계에서 UIObjectHandler를 강제로 resolve하지 않고,
     *   실제 handler가 준비되는 시점에만 Widget 도메인 alias를 주입한다.
     */
    private function registerUIObjectAliases(): void
    {
        $this->app->resolving(
            abstract: UIObjectHandler::class,
            callback: fn (UIObjectHandler $uiObjectHandler) => $this->addUIObjectAliases(
                $uiObjectHandler,
            ),
        );
    }

    /**
     * Widget 도메인 UIObject alias를 UIObjectHandler 공개 진입점에 등록한다.
     *
     * [설계 의도]
     * - alias store를 직접 수정하지 않고 UIObjectHandler 경유로 등록해
     *   alias 저장과 후속 동기화가 동일한 공개 경로를 타게 유지한다.
     */
    private function addUIObjectAliases(UIObjectHandler $uiObjectHandler): void
    {
        foreach ($this->provideUIObjectAliases() as $alias => $componentId) {
            $uiObjectHandler->setAlias($alias, $componentId);
        }
    }

    /**
     * Widget 도메인 UIObject 공개 alias 목록을 반환한다.
     *
     * [설계 의도]
     * - `widget`과 `widgetbox`는 기존 호출 계약을 유지한다.
     * - `widgetGenerator`는 생성기 의미를 드러내는 명시적 alias로 함께 노출한다.
     * - 단일 widget 렌더링 UIObject는 `widgetRender`로 구분해 충돌을 피한다.
     *
     * @return array<string, string>
     */
    private function provideUIObjectAliases(): array
    {
        return [
            'widget' => WidgetGeneratorUIObject::getId(),
            'widgetGenerator' => WidgetGeneratorUIObject::getId(),
            'widgetbox' => WidgetBoxUIObject::getId(),
            'widgetRender' => WidgetRenderUIObject::getId(),
        ];
    }
}
