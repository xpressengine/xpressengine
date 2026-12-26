<?php

/**
 * Class AbstractSkin
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Constructs;

use BadMethodCallException;
use Closure;
use Illuminate\Contracts\Support\Renderable;
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;
use Xpressengine\Skin\Events\SkinRenderingAfter;
use Xpressengine\Skin\Events\SkinRenderingBefore;
use Xpressengine\Skin\Renderers\SkinMethodResolver;

/**
 * Class AbstractSkin
 *
 * Skin 구현체가 공통으로 따라야 하는 render와 설정 처리 계약을 제공한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractSkin implements ComponentInterface, Renderable
{
    use ComponentTrait;

    /**
     * 이 Skin이 desktop 렌더링 경로를 지원하는지 나타낸다.
     *
     * SkinHandler가 target/mode별 후보를 고를 때 필터 조건으로 사용되며,
     * 하위 Skin은 mode 지원 범위를 바꾸려면 static 값만 재정의하면 된다.
     */
    protected static bool $supportDesktop = true;

    /**
     * 이 Skin이 mobile 렌더링 경로를 지원하는지 나타낸다.
     *
     * desktop 지원 여부와 함께 mode 선택 fallback 순서에 관여하므로,
     * false로 두면 mobile 전용 렌더링 후보 집합에서 제외된다.
     */
    protected static bool $supportMobile = false;

    /**
     * 현재 render 호출에서 view에 전달할 payload다.
     *
     * setData()로 주입된 값을 하위 Skin의 render method/Blade view가 소비하며,
     * 형식 제약은 하위 구현이 책임지므로 여기서는 mixed 계약을 유지한다.
     */
    protected mixed $data = [];

    /**
     * 현재 렌더링할 view 식별자다.
     *
     * legacy 흐름에서는 `board.list` 같은 식별자를 method명(`boardList`)으로
     * 변환하는 입력 원본이며, GenericSkin에서는 Blade view 선택 기준으로도 사용된다.
     */
    protected ?string $view = null;

    public function __construct(
        protected mixed $config = null,
        protected readonly SkinMethodResolver $renderMethodResolver = new SkinMethodResolver,
    ) {
        $this->init();
    }

    /**
     * render 단계에서 사용할 데이터를 지정하고 chaining을 유지한다.
     *
     * @return $this
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function setData($data)
    {
        $this->data = $data;

        return $this;
    }

    /**
     * render 대상 view id를 지정하고 chaining을 유지한다.
     *
     * @return $this
     */
    public function setView(string $view): static
    {
        $this->view = $view;

        return $this;
    }

    /**
     * view id를 method 이름으로 변환해 구체 Skin의 render method를 호출한다.
     *
     * @return Renderable|string
     *
     * @throws BadMethodCallException view가 비어있거나 호출 가능한 render method로 해석되지 않을 때
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function render()
    {
        $this->dispatchSkinRenderingEvent(
            new SkinRenderingBefore(clone $this),
        );

        $this->beforeRender();

        $rendered = $this->resolveRenderedOutput();

        $this->dispatchSkinRenderingEvent(
            new SkinRenderingAfter(clone $this),
        );

        return $rendered;
    }

    /**
     * 설정 화면이 없는 Skin의 기본 동작으로 빈 응답을 반환한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function renderSetting(array $config = [])
    {
        return null;
    }

    /**
     * 설정 저장 전 입력값을 보정할 수 있는 hook을 제공한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function resolveSetting(array $inputs = [])
    {
        return $inputs;
    }

    /**
     * Skin instance의 설정값을 조회하거나 교체한다.
     *
     * @param array<string, mixed>|null $config
     */
    public function setting(?array $config = null): mixed
    {
        if ($config !== null) {
            $this->config = $config;
        }

        return $this->config;
    }

    /**
     * 기본 Skin fallback을 지원하지 않는 구현체를 위한 no-op hook이다.
     */
    public function setDefaultSkin(self $skin): void
    {
        // 하위 구현(GenericSkin 등)에서는 fallback skin 참조를 저장해,
        // 현재 skin이 view를 처리하지 못할 때 render 위임 경로로 사용한다.
    }

    /**
     * Component 메타데이터에서 Skin 표시 이름을 조회한다.
     */
    public static function getTitle()
    {
        return static::getComponentInfo('name');
    }

    /**
     * Component 메타데이터에서 Skin 설명을 조회한다.
     */
    public static function getDescription()
    {
        return static::getComponentInfo('description');
    }

    /**
     * Component 메타데이터에서 대표 screenshot 정보를 조회한다.
     */
    public static function getScreenshot()
    {
        $screenshots = static::getComponentInfo('screenshot');

        if (is_array($screenshots)) {
            return array_shift($screenshots);
        }

        return $screenshots;
    }

    /**
     * desktop 출력 지원 여부를 반환한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public static function supportDesktop()
    {
        return static::$supportDesktop;
    }

    /**
     * mobile 출력 지원 여부를 반환한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public static function supportMobile()
    {
        return static::$supportMobile;
    }

    /**
     * desktop만 지원하는 Skin인지 확인한다.
     */
    public static function supportDesktopOnly(): bool
    {
        return static::supportDesktop() && static::supportMobile() === false;
    }

    /**
     * mobile만 지원하는 Skin인지 확인한다.
     */
    public static function supportMobileOnly(): bool
    {
        return static::supportMobile() && static::supportDesktop() === false;
    }

    /**
     * legacy version 문자열을 지원 여부로 변환한다.
     */
    public static function support(string $version): ?bool
    {
        if ($version === 'desktop') {
            return static::supportDesktop();
        }

        if ($version === 'mobile') {
            return static::supportMobile();
        }

        return null;
    }

    /**
     * Skin 생성 직후 필요한 초기화 확장 지점이다.
     */
    protected function init(): void
    {
        // 기본 구현은 no-op이다.
        // 하위 Skin이 필요할 때만 초기화 로직을 추가한다.
    }

    /**
     * render 출력 결정 전에 필요한 준비 작업을 수행한다.
     */
    protected function beforeRender(): void
    {
        // 기본 구현은 준비 작업을 강제하지 않는다.
    }

    /**
     * Skin 렌더 lifecycle 이벤트는 이벤트 디스패처가 실제로 바인딩된 경우에만 발행한다.
     */
    protected function dispatchSkinRenderingEvent(object $event): void
    {
        if (! app()->bound('events')) {
            return;
        }

        event($event);
    }

    /**
     * 현재 상태에서 실제로 렌더링할 출력을 결정한다.
     *
     * @throws BadMethodCallException view가 비어있거나 호출 가능한 render method로 해석되지 않을 때
     */
    protected function resolveRenderedOutput(): Renderable|string
    {
        $renderer = $this->resolveViewRenderMethod($this->view);

        if (! $renderer instanceof Closure) {
            throw new BadMethodCallException(
                sprintf(
                    'Skin view [%s] does not resolve to an invokable render method.',
                    trim((string) $this->view),
                ),
            );
        }

        return $renderer();
    }

    /**
     * view 식별자를 동적 render method로 해석하고 호출 가능한지 검증한다.
     *
     * @param string|null $view
     *
     * @return (Closure(): (Renderable|string))|null
     */
    protected function resolveViewRenderMethod(?string $view): ?Closure
    {
        return $this->renderMethodResolver->resolve(
            skin: $this,
            view: $view,
            except: [self::class],
            name: $this->methodNameForView(...),
        );
    }

    /**
     * legacy view 식별자를 메서드 명명 규칙으로 변환한다.
     */
    protected function methodNameForView(string $view): string
    {
        $normalizedView = ucwords(
            str_replace(['-', '_', '.'], ' ', $view),
        );

        return lcfirst(
            str_replace(' ', '', $normalizedView),
        );
    }
}
