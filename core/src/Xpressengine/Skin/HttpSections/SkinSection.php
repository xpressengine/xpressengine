<?php

/**
 * Class SkinSection
 *
 * @category    Skin
 * @package     Xpressengine\Skin\HttpSections
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\HttpSections;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\View;
use Spatie\Html\Elements\Element;
use Spatie\Html\Exceptions\InvalidHtml;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Skin\Values\SkinTarget;

/**
 * Class SkinSection
 *
 * 스킨 설정 섹션 화면에 필요한 스킨 목록/선택 상태를 조립해 뷰를 렌더링한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\HttpSections
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinSection implements Renderable
{
    /**
     * 스킨 설정 섹션 초기화 스크립트를 frontend html 태그 레지스트리에 등록할 때 사용하는 alias다.
     */
    private const string FRONTEND_SKIN_SETTING_ALIAS = 'skin.loadSkinSetting';

    /**
     * 데스크톱 스킨 선택 조회에 사용하는 디바이스 모드 키.
     */
    private const string DEVICE_MODE_DESKTOP = 'desktop';

    /**
     * 모바일 스킨 선택 조회에 사용하는 디바이스 모드 키.
     */
    private const string DEVICE_MODE_MOBILE = 'mobile';

    private SkinHandler $skinHandler;

    private FrontendHandler $frontendHandler;

    /**
     * target/instance 문맥으로 SkinSection 인스턴스를 생성한다.
     *
     * 레거시 호환을 위해 `new SkinSection($target, $instanceId)` 형태를 허용하며,
     * 핸들러 인자가 생략되면 컨테이너에서 기본 구현을 조회한다.
     *
     * @throws BindingResolutionException
     */
    public function __construct(
        private string $target,
        private ?string $instanceId = null,
        ?SkinHandler $skinHandler = null,
        ?FrontendHandler $frontend = null,
    ) {
        /** @var SkinHandler $resolvedSkinHandler */
        $resolvedSkinHandler = $skinHandler ?? app()->makeWith(
            SkinHandler::class,
        );

        /** @var FrontendHandler $resolvedFrontend */
        $resolvedFrontend = $frontend ?? app()->makeWith(
            FrontendHandler::class,
        );

        $this->skinHandler = $resolvedSkinHandler;
        $this->frontendHandler = $resolvedFrontend;
    }

    /**
     * target/instance 문맥으로 SkinSection 인스턴스를 생성한다.
     *
     * @throws BindingResolutionException
     */
    public static function make(string $target, ?string $instanceId = null): self
    {
        return new self($target, $instanceId);
    }

    /**
     * section view를 문자열로 평가한다.
     *
     * @throws InvalidHtml
     * @throws BindingResolutionException
     */
    public function render(): string
    {
        return $this->makeView()->render();
    }

    /**
     * 스킨 설정 section view 모델을 조립한다.
     *
     * @throws BindingResolutionException
     * @throws InvalidHtml
     */
    private function makeView(): ViewContract
    {
        $skinInstanceId = SkinTarget::buildStoreKey(
            $this->target,
            $this->instanceId,
        );

        $selectedSkins = $this->getSelectedSkins();
        $skinList = $this->skinHandler->getList($this->target);

        $this->loadFrontendAssets();

        $viewData = [
            'skinInstanceId' => $skinInstanceId,
            'skinList' => $skinList,
            'selectedSkin' => $selectedSkins,
        ];

        return View::make('skin.section', $viewData);
    }

    /**
     * target+instance 기준 desktop/mobile 선택 스킨을 조회한다.
     *
     * @return array{
     *     desktop:mixed,
     *     mobile:mixed
     * }
     *
     * @throws BindingResolutionException
     */
    private function getSelectedSkins(): array
    {
        $legacyTarget = $this->instanceId === null
            ? [$this->target]
            : [$this->target, $this->instanceId];

        return [
            self::DEVICE_MODE_DESKTOP => $this->skinHandler->getAssignedSkinEntity(
                $legacyTarget,
                self::DEVICE_MODE_DESKTOP,
            ),
            self::DEVICE_MODE_MOBILE => $this->skinHandler->getAssignedSkinEntity(
                $legacyTarget,
                self::DEVICE_MODE_MOBILE,
            ),
        ];
    }

    /**
     * 스킨 설정 section에 필요한 script 자산을 로딩한다.
     *
     * @throws InvalidHtml
     */
    private function loadFrontendAssets(): void
    {
        $settingsUrl = route(
            'settings.skin.section.setting',
        );

        $settingsUrlLiteral = var_export($settingsUrl, return: true);

        $script = Element::withTag('script')
            ->html(implode("\n", [
                'var skinSection = {',
                "    loadUrl: {$settingsUrlLiteral},",
                "    saveUrl: {$settingsUrlLiteral}",
                '};',
            ]))
            ->toHtml();

        $this->frontendHandler->html(self::FRONTEND_SKIN_SETTING_ALIAS)->content(
            $script,
        )->load();

        $this->frontendHandler->js([
            'assets/core/xe-ui-component/js/xe-page.js',
            'assets/core/skin/section.js',
        ])->load();
    }
}
