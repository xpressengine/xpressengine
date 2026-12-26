<?php

/**
 * Class HtmlPresenter
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Support\Renderable;
use LogicException;
use Throwable;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Enums\RenderType;
use Xpressengine\Presenter\Events\HtmlRenderingAfter;
use Xpressengine\Presenter\Events\HtmlRenderingBefore;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Seo\SeoHandler;
use Xpressengine\Seo\SeoUsable;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Theme\Actions\RenderThemeAction;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\WidgetParser;

/**
 * Class HtmlPresenter
 *
 * HTML 출력을 조합하고 최종 view wrapper를 적용하는 presenter다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see HtmlRenderingBefore
 * @see HtmlRenderingAfter
 */
class HtmlPresenter implements Presentable
{
    /**
     * Presenter format resolver가 HTML 렌더러를 찾을 때 사용하는 고정 키다.
     */
    private const string FORMAT = 'html';

    /**
     * @var array<string, mixed>
     */
    protected array $data = [];

    /**
     * Presenter, SEO, widget parser, theme action을 연결해 HTML 렌더링 경계를 구성한다.
     */
    public function __construct(
        protected Presenter $presenter,
        protected SeoHandler $seo,
        protected WidgetParser $widgetParser,
        protected RenderThemeAction $renderThemeAction,
        protected string $fullPageHtmlWrapper,
        protected string $popupHtmlWrapper,
    ) {
    }

    /**
     * Presenter format resolver가 HTML 렌더러를 식별할 때 사용하는 key를 반환한다.
     */
    public static function format(): string
    {
        return self::FORMAT;
    }

    /**
     * 현재 presenter 인스턴스를 반환한다.
     */
    public function getPresenter(): Presenter
    {
        return $this->presenter;
    }

    /**
     * Presenter의 shared data와 current data를 하나의 view payload로 합친다.
     */
    public function setData(): self
    {
        $this->data = array_merge(
            $this->presenter->getShared(),
            $this->presenter->getData(),
        );

        return $this;
    }

    /**
     * skin/theme 렌더링을 실행하고 render type에 따라 최종 HTML을 반환한다.
     *
     * @throws BindingResolutionException
     *
     * @see HtmlRenderingBefore
     * @see HtmlRenderingAfter
     */
    public function render(): string
    {
        $id = $this->resolveViewId();
        $skinTargetId = $this->presenter->getSkinTargetId();

        event(
            HtmlRenderingBefore::make($id, $skinTargetId),
        );

        $this->setData();
        $this->importSeoUsableData();

        $renderedResponse = $this->renderResponseByType();

        event(
            HtmlRenderingAfter::make($id, $skinTargetId),
        );

        return $renderedResponse;
    }

    /**
     * @throws BindingResolutionException
     */
    public function renderSkin(): Renderable|string
    {
        return $this->resolveSkinView();
    }

    /**
     * 원본 presenter data를 배열 형태로 반환한다.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->presenter->getData();
    }

    /**
     * 현재 요청과 skin target에 맞는 skin view를 해석한다.
     *
     * @throws BindingResolutionException
     * @throws SkinNotFoundException
     */
    private function resolveSkinView(): Renderable|string
    {
        $skinTargetId = $this->presenter->getSkinTargetId();
        $viewId = $this->resolveViewId();

        if (! $skinTargetId) {
            return $this->presenter->getViewFactory()->make(
                $viewId,
                $this->data,
            );
        }

        return $this->resolveAssignedSkinEntity($skinTargetId)
            ->setView($viewId)
            ->setData($this->data)
            ->render();
    }

    /**
     * skin view에 현재 theme wrapper를 적용한다.
     *
     * @param \Illuminate\Contracts\Support\Renderable|string $skinView
     *
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     * @throws Throwable
     */
    private function renderThemedSkinView(Renderable|string $skinView): string
    {
        return $this->renderRenderableContent(
            $this->renderThemeAction->renderAssignedTheme($skinView),
        );
    }

    /**
     * 현재 render type을 기준으로 content, popup, full page 렌더 경로를 선택한다.
     *
     * @throws BindingResolutionException
     */
    private function renderResponseByType(): string
    {
        $skinView = $this->resolveSkinView();
        $requestUser = $this->resolveWidgetParserUser();

        $renderType = RenderType::from(
            $this->presenter->getRenderType(),
        );

        // Presenter render type을 최종 응답 조립 경로로 매핑해, wrapper 적용 범위를 여기서만 결정한다.
        return match ($renderType) {
            RenderType::Content => $this->renderContentResponse($skinView, $requestUser),
            RenderType::Popup => $this->renderPopupResponse($skinView, $requestUser),
            default => $this->renderFullPageResponse($skinView, $requestUser),
        };
    }

    /**
     * content-only 응답은 skin 결과를 문자열로 정규화한 뒤 필요하면 widget parsing만 적용한다.
     */
    private function renderContentResponse(Renderable|string $skinView, ?UserInterface $user): string
    {
        return $this->renderParsedWidgetContent(
            $skinView,
            $user,
        );
    }

    /**
     * popup 응답은 popup wrapper에 content 슬롯만 채워 전체 HTML을 조립한다.
     */
    private function renderPopupResponse(Renderable|string $skinView, ?UserInterface $user): string
    {
        $viewFactory = $this->presenter->getViewFactory();

        $baseTheme = $viewFactory->make(
            $this->popupHtmlWrapper,
        );

        $viewContent = $this->renderParsedWidgetContent(
            $skinView,
            $user,
        );

        $baseTheme->with(
            'content',
            $viewContent,
        );

        return $baseTheme->render();
    }

    /**
     * full page 응답은 theme 적용 후 공통 wrapper까지 감싸 최종 문서를 조립한다.
     *
     * @throws BindingResolutionException
     */
    private function renderFullPageResponse(Renderable|string $skinView, ?UserInterface $user): string
    {
        $viewFactory = $this->presenter->getViewFactory();

        $baseTheme = $viewFactory->make(
            $this->fullPageHtmlWrapper,
            ['isSettingsPage' => $this->presenter->getIsSettings()],
        );

        $viewContent = $this->renderParsedWidgetContent(
            $this->renderThemedSkinView($skinView),
            $user,
        );

        $baseTheme->with(
            'content',
            $viewContent,
        );

        return $baseTheme->render();
    }

    /**
     * Renderable|string 입력을 최종 본문 문자열로 정규화하고 widget parsing 여부를 적용한다.
     * @throws Throwable
     */
    private function renderParsedWidgetContent(Renderable|string $content, ?UserInterface $user): string
    {
        $renderedContent = $this->renderRenderableContent(
            $content,
        );

        if (! $this->presenter->isWidgetParsing()) {
            return $renderedContent;
        }

        return $this->widgetParser->parseXml(
            $renderedContent,
            $user,
        );
    }

    /**
     * 현재 skin target에 대해 settings skin 또는 일반 skin 할당 경로를 선택한다.
     *
     * @throws BindingResolutionException
     * @throws SkinNotFoundException
     */
    private function resolveAssignedSkinEntity(string $skinTargetId): SkinEntity
    {
        $skinHandler = $this->presenter->getSkinHandler();

        $skinInstanceId = $this->presenter->getInstanceConfig()->getInstanceId();

        $skinAssignmentTarget = [
            $skinTargetId,
            $skinInstanceId,
        ];

        // settings 화면은 인스턴스별 skin 선택보다 target에 연결된 settings skin 해석을 우선한다.
        if ($this->shouldUseSettingsSkin($skinTargetId)) {
            return $skinHandler->getAssignedSettings($skinTargetId);
        }

        return $skinHandler->getAssignedSkinEntity(
            $skinAssignmentTarget,
            $this->resolveSkinRenderMode(),
        );
    }

    /**
     * settings 화면에서는 별도 settings skin을 우선 사용하고, error target은 일반 skin 흐름에 남긴다.
     */
    private function shouldUseSettingsSkin(string $skinTargetId): bool
    {
        return $this->presenter->getIsSettings() && $skinTargetId !== 'error';
    }

    /**
     * skin handler가 이해하는 mode 문자열로 현재 요청 컨텍스트를 축약한다.
     */
    private function resolveSkinRenderMode(): string
    {
        return $this->shouldUseMobileSkin() ? 'mobile' : 'desktop';
    }

    /**
     * Renderable 인스턴스는 즉시 문자열로 평가하고, 이미 문자열이면 그대로 통과시킨다.
     */
    private function renderRenderableContent(Renderable|string $content): string
    {
        if ($content instanceof Renderable) {
            return $content->render();
        }

        return $content;
    }

    /**
     * HTML 렌더링 경로에서는 view id가 항상 필요하므로, 누락된 상태를 조용히 빈 문자열로 넘기지 않는다.
     */
    private function resolveViewId(): string
    {
        $viewId = $this->presenter->getId();

        if ($viewId === null) {
            throw new LogicException(
                'HtmlPresenter requires a non-null view id for HTML rendering.',
            );
        }

        return $viewId;
    }

    /**
     * XE Request가 아닌 경우에도 호출 가능하므로 mobile 판별 실패는 false로 수렴시킨다.
     */
    private function shouldUseMobileSkin(): bool
    {
        $request = $this->presenter->getRequest();

        if (! $request instanceof Request) {
            return false;
        }

        return $request->isMobile();
    }

    /**
     * widget parsing 경계에 전달할 사용자만 추려서, 프레임워크 기본 사용자 타입 누수를 막는다.
     */
    private function resolveWidgetParserUser(): ?UserInterface
    {
        $user = $this->presenter->getRequest()->user();

        return $user instanceof UserInterface ? $user : null;
    }

    /**
     * SEO 파이프라인에는 SeoUsable 계약을 구현한 payload만 전달한다.
     */
    private function importSeoUsableData(): void
    {
        $seoItems = array_values(
            array_filter(
                $this->data,
                static fn (mixed $item): bool => $item instanceof SeoUsable,
            ),
        );

        $this->seo->import(
            $seoItems,
        );
    }
}
