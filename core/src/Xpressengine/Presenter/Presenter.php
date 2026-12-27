<?php

/**
 * Class Presenter
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter;

use Closure;
use Illuminate\Http\Request;
use Illuminate\View\Factory as ViewFactory;
use Xpressengine\Presenter\Enums\RenderType;
use Xpressengine\Presenter\Exceptions\InvalidPresenterException;
use Xpressengine\Presenter\Exceptions\NotFoundFormatException;
use Xpressengine\Presenter\Html\HtmlPresenter;
use Xpressengine\Presenter\Json\JsonPresenter;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Settings\SettingsHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class Presenter
 *
 * 요청 format을 기준으로 HTML, JSON, redirect 렌더러를 선택하고 출력 컨텍스트를 보관한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Presenter
{
    /**
     * 기본 theme wrapper까지 포함한 전체 렌더링 모드다.
     */
    public const string RENDER_ALL = RenderType::All->value;

    /**
     * popup wrapper만 적용하는 렌더링 모드다.
     */
    public const string RENDER_POPUP = RenderType::Popup->value;

    /**
     * skin 출력만 반환하는 렌더링 모드다.
     */
    public const string RENDER_CONTENT = RenderType::Content->value;

    /**
     * 현재 렌더링 대상 view 식별자다.
     */
    protected ?string $viewId = null;

    /**
     * 모든 renderer가 공통으로 참조할 shared data다.
     *
     * @var array<string, mixed>
     */
    protected array $sharedData = [];

    /**
     * 현재 presenter에만 적용되는 view data다.
     *
     * @var array<string, mixed>
     */
    protected array $viewData = [];

    /**
     * settings 전용 skin 경로를 사용하는지 여부다.
     */
    protected bool $isSettings = false;

    /**
     * 현재 skin target 식별자다.
     */
    protected ?string $skinTargetId = null;

    /**
     * 현재 render type을 나타낸다.
     */
    protected string $renderType = RenderType::All->value;

    /**
     * API output 지원 여부다.
     */
    protected bool $supportsApi = false;

    /**
     * HTML output 지원 여부다.
     */
    protected bool $supportsHtml = true;

    /**
     * format별 renderer factory를 보관한다.
     *
     * 등록된 callback은 Presentable을 반환해야 하며, 실제 계약 위반은 getPresenter()에서 검증한다.
     *
     * @var array<string, Closure(self): mixed>
     */
    protected array $presenterFactories = [];

    /**
     * widget code parsing 여부다.
     */
    protected bool $widgetParsingEnabled = true;

    /**
     * Presenter가 사용할 view, request, theme, skin, settings, instance boundary를 주입한다.
     */
    public function __construct(
        private readonly ViewFactory $viewFactory,
        private Request $request,
        private readonly ThemeHandler $themeHandler,
        private readonly SkinHandler $skinHandler,
        private readonly SettingsHandler $settingsHandler,
        private readonly InstanceConfig $instanceConfig,
    ) {
    }

    /**
     * Keep registered renderer factories, but never carry a response into the next request.
     */
    public function resetForRequest(Request $request): void
    {
        $this->request = $request;
        $this->viewId = null;
        $this->sharedData = [];
        $this->viewData = [];
        $this->isSettings = false;
        $this->skinTargetId = null;
        $this->renderType = RenderType::All->value;
        $this->setUse(true, false);
        $this->widgetParsingEnabled = true;
    }

    /**
     * 현재 view factory를 반환한다.
     */
    public function getViewFactory(): ViewFactory
    {
        return $this->viewFactory;
    }

    /**
     * 현재 request를 반환한다.
     */
    public function getRequest(): Request
    {
        return $this->request;
    }

    /**
     * 현재 instance config를 반환한다.
     */
    public function getInstanceConfig(): InstanceConfig
    {
        return $this->instanceConfig;
    }

    /**
     * 현재 skin handler를 반환한다.
     */
    public function getSkinHandler(): SkinHandler
    {
        return $this->skinHandler;
    }

    /**
     * 현재 theme handler를 반환한다.
     */
    public function getThemeHandler(): ThemeHandler
    {
        return $this->themeHandler;
    }

    /**
     * 현재 settings handler를 반환한다.
     *
     * @noinspection PhpUnused
     */
    public function getSettingsHandler(): SettingsHandler
    {
        return $this->settingsHandler;
    }

    /**
     * 특정 format에 사용할 renderer factory를 등록한다.
     */
    public function register(string $format, Closure $callback): void
    {
        $this->presenterFactories[$format] = $callback;
    }

    /**
     * 등록된 factory를 호출해 format에 맞는 renderer를 생성한다.
     *
     * @throws InvalidPresenterException factory가 Presentable 계약을 따르지 않는 객체를 반환할 때
     */
    public function getPresenter(string $format): Presentable
    {
        $presenter = ($this->presenterFactories[$format])($this);

        if (! $presenter instanceof Presentable) {
            throw new InvalidPresenterException([
                'name' => get_debug_type($presenter),
            ]);
        }

        return $presenter;
    }

    /**
     * 일반 skin target id를 저장한다.
     */
    public function setSkinTargetId(string $skinTargetId): void
    {
        $this->skinTargetId = $skinTargetId;
    }

    /**
     * 지정된 skin target id를 비워, 이후 view를 skin 없이 테마로만 감싸 렌더링하게 한다.
     *
     * 오류 페이지처럼 요청 처리 중 앞서 지정된 skin(예: 'user/auth', 게시판 skin)을
     * 거치지 않고 자체 view를 그려야 할 때 사용한다.
     * settings 모드(isSettings)는 유지해 관리자 화면 오류는 관리자 테마로 렌더링되게 한다.
     */
    public function resetSkinTargetId(): void
    {
        $this->skinTargetId = null;
    }

    /**
     * settings 전용 skin target id를 저장하고 settings 모드를 활성화한다.
     */
    public function setSettingsSkinTargetId(string $skinTargetId): void
    {
        $this->skinTargetId = $skinTargetId;
        $this->isSettings = true;
    }

    /**
     * content-only 렌더링 모드를 활성화하거나 해제한다.
     */
    public function htmlRenderPartial(bool $partial = true): void
    {
        if ($partial === true) {
            $this->renderType = RenderType::Content->value;

            return;
        }

        $this->renderType = RenderType::All->value;
    }

    /**
     * popup 렌더링 모드를 활성화하거나 해제한다.
     */
    public function htmlRenderPopup(bool $popup = true): void
    {
        if ($popup === true) {
            $this->renderType = RenderType::Popup->value;

            return;
        }

        $this->renderType = RenderType::All->value;
    }

    /**
     * shared data를 하나씩 또는 배열 형태로 병합한다.
     *
     * @param string|array<string, mixed> $key
     */
    public function share(string|array $key, mixed $value = null): mixed
    {
        if (is_array($key) === false) {
            return $this->sharedData[$key] = $value;
        }

        foreach ($key as $innerKey => $innerValue) {
            $this->share($innerKey, $innerValue);
        }

        return null;
    }

    /**
     * shared data를 반환한다.
     *
     * @return array<string, mixed>
     */
    public function getShared(): array
    {
        return $this->sharedData;
    }

    /**
     * 요청 format과 render 옵션에 맞는 renderer를 생성한다.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $mergeData
     */
    public function make(
        ?string $id,
        array $data = [],
        array $mergeData = [],
        bool $html = true,
        bool $api = false,
    ): Presentable {
        $this->setUse($html, $api);

        $this->viewData = array_merge($data, $mergeData);
        $this->viewId = $id;

        return $this->get();
    }

    /**
     * API-only 렌더링에 사용할 renderer를 생성한다.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $mergeData
     */
    public function makeApi(array $data = [], array $mergeData = []): Presentable
    {
        return $this->make(
            id: null,
            data: $data,
            mergeData: $mergeData,
            html: false,
            api: true,
        );
    }

    /**
     * HTML과 API를 모두 허용하는 renderer를 생성한다.
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    public function makeAll(string $id, array $data = [], array $mergeData = []): Presentable
    {
        return $this->make(
            id: $id,
            data: $data,
            mergeData: $mergeData,
            html: true,
            api: true,
        );
    }

    /**
     * XE redirect helper와 동일한 호출 형태로 redirect 응답을 반환한다.
     *
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $data
     */
    public function redirect(
        ?string $to = null,
        int $status = 302,
        array $headers = [],
        ?bool $secure = null,
        array $data = [],
    ): RedirectResponse|Redirector {
        return xe_redirect($to, $status, $headers, $secure, $data);
    }

    /**
     * 현재 렌더링 대상 id를 반환한다.
     */
    public function getId(): ?string
    {
        return $this->viewId;
    }

    /**
     * 렌더링 대상 id를 저장한다.
     */
    public function setId(?string $id): void
    {
        $this->viewId = $id;
    }

    /**
     * current view data를 반환한다.
     */
    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->viewData;
    }

    /**
     * current view data를 저장한다.
     */
    /**
     * @param array<string, mixed> $data
     */
    public function setData(array $data): void
    {
        $this->viewData = $data;
    }

    /**
     * 현재 skin target id를 반환한다.
     */
    public function getSkinTargetId(): ?string
    {
        return $this->skinTargetId;
    }

    /**
     * settings 모드 여부를 반환한다.
     */
    public function getIsSettings(): bool
    {
        return $this->isSettings;
    }

    /**
     * 현재 render type을 반환한다.
     */
    public function getRenderType(): string
    {
        return $this->renderType;
    }

    /**
     * widget parsing 여부를 설정한다.
     */
    public function widgetParsing(bool $parse = true): void
    {
        $this->widgetParsingEnabled = $parse;
    }

    /**
     * widget parsing 여부를 반환한다.
     */
    public function isWidgetParsing(): bool
    {
        return $this->widgetParsingEnabled;
    }

    /**
     * 요청 format에 맞는 renderer를 선택하고, 등록되지 않았거나 계약을 위반하면 예외를 던진다.
     */
    protected function get(): Presentable
    {
        $format = $this->request->format();

        // JSON 프레젠터가 등록되어 있어도 API 응답을 허용하지 않은 경우에는 JSON 형식을 거부한다.
        if (! isset($this->presenterFactories[$format]) || ($format === JsonPresenter::format() && ! $this->supportsApi)) {
            throw new NotFoundFormatException([
                'name' => $format,
            ]);
        }

        // HTML 요청이지만 API-only 모드라면 JSON renderer로 우회한다.
        if ($format == HtmlPresenter::format()
            && $this->supportsApi === true
            && $this->supportsHtml === false) {
            $format = JsonPresenter::format();
        }

        return $this->getPresenter(
            $format,
        );
    }

    /**
     * html/api 사용 가능 여부를 함께 갱신한다.
     */
    private function setUse(bool $html, bool $api): void
    {
        $this->setHtml($html);
        $this->setApi($api);
    }

    /**
     * API 출력 가능 여부를 설정한다.
     */
    private function setApi(bool $use = true): void
    {
        $this->supportsApi = $use;
    }

    /**
     * HTML 출력 가능 여부를 설정한다.
     */
    private function setHtml(bool $use = true): void
    {
        $this->supportsHtml = $use;
    }
}
