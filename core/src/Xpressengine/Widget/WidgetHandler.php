<?php

/**
 * Class WidgetHandler
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget;

use Illuminate\Contracts\Auth\Guard;
use Stringable;
use Throwable;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Actions\RenderWidgetAction;
use Xpressengine\Widget\Actions\SerializeWidgetCodeAction;
use Xpressengine\Widget\Actions\WidgetErrorResponseAction;
use Xpressengine\Widget\Constructs\AbstractWidget;
use Xpressengine\Widget\Exceptions\InvalidWidgetClassException;
use Xpressengine\Widget\Exceptions\NotFoundWidgetException;

/**
 * Class WidgetHandler
 *
 * Widget 공개 API 경계에서 렌더링 요청을 조율하고 Factory/Action/오류 처리로 위임한다.
 *
 * Widget 생성은 `WidgetFactory`, 렌더링 조건 검사는 `RenderWidgetAction`에 위임하고,
 * XML 코드 생성과 오류 노출 정책은 이 핸들러에서 일관되게 조율한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class WidgetHandler
{
    /**
     * Widget 공개 API 경계에서 생성/렌더/직렬화 액션과 오류 처리 의존성을 조합한다.
     */
    public function __construct(
        protected WidgetFactory $widgetFactory,
        protected RenderWidgetAction $renderWidgetAction,
        protected SerializeWidgetCodeAction $serializeWidgetCodeAction,
        protected WidgetErrorResponseAction $widgetErrorResponseAction,
        protected WidgetXmlSerializer $xmlGenerator,
        protected Guard $guard,
    ) {
    }

    /**
     * 외부 caller가 widget id로 등록 class를 조회할 수 있게 하는 레거시 조회 API다.
     *
     * @return class-string<AbstractWidget>|null
     */
    public function getClassName(string $widgetId): ?string
    {
        return $this->widgetFactory->findClass($widgetId);
    }

    /**
     * filter가 없으면 전체 widget registry를 반환하고, 있을 경우 caller가 필요한 subset만 남긴다.
     *
     * @param (callable(class-string<AbstractWidget>): bool)|null $filter
     *
     * @return array<string, class-string<AbstractWidget>>
     */
    public function getAll(?callable $filter = null): array
    {
        $widgets = $this->widgetFactory->allClasses();

        return $filter === null
            ? $widgets
            : array_filter($widgets, $filter);
    }

    /**
     * Widget을 렌더링하고, 실패 시 사용자 등급에 맞는 오류 응답으로 접는다.
     *
     * @param array<string, mixed> $args
     *
     * @throws Throwable
     */
    public function render(string $widgetId, array $args = []): mixed
    {
        $user = $this->resolveCurrentUser();

        return $this->executeWithErrorPolicy(
            fn (): mixed => $this->renderWidgetAction->render($widgetId, $args, $user),
            $user,
        );
    }

    /**
     * Widget 설정 UI 렌더링은 구현체 경계에 위임한다.
     *
     * @param array<string, mixed> $configs
     *
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     * @throws Throwable
     */
    public function setup(string $widgetId, array $configs = []): mixed
    {
        $instance = $this->getInstance(
            $widgetId,
        );

        return $instance->renderSetting($configs);
    }

    /**
     * Widget 설정 저장 전처리를 적용한 뒤 XML 코드로 직렬화한다.
     * 저장 전처리 실패도 렌더링 오류와 같은 정책으로 다뤄 호출자에게는 항상 문자열만 반환한다.
     *
     * @param array<string, mixed> $inputs
     *
     * @throws Throwable
     */
    public function generateCode(string $widgetId, array $inputs): string
    {
        $user = $this->resolveCurrentUser();

        $serializedCode = $this->executeWithErrorPolicy(
            fn (): string => $this->serializeWidgetCodeAction->serialize($widgetId, $inputs),
            $user,
        );

        return $this->normalizeStringResult($serializedCode);
    }

    /**
     * @param array<string|int, mixed> $inputs
     *
     * 하위 serializer가 XML 규칙을 이미 보유하므로, handler는 레거시 공개 API 시그니처만 유지한다.
     */
    public function generateXml(string $element, array $inputs): string
    {
        return $this->xmlGenerator->serialize($element, $inputs);
    }

    /**
     * WidgetFactory 경계에서 등록 class 검증과 인스턴스 생성을 수행한다.
     *
     * @param array<string, mixed>|null $args
     *
     * @throws \Illuminate\Contracts\Container\BindingResolutionException Widget class 생성에 필요한 의존성을 container가 해석하지 못한 경우
     * @throws InvalidWidgetClassException 등록 class가 Widget 계약을 따르지 않는 경우
     * @throws NotFoundWidgetException 등록된 Widget id를 찾을 수 없는 경우
     */
    protected function getInstance(string $widgetId, ?array $args = null): AbstractWidget
    {
        return $this->widgetFactory->make($widgetId, $args);
    }

    /**
     * 예외가 발생할 수 있는 위젯 실행 경계를 공통 오류 노출 정책으로 감싼다.
     *
     * @param callable(): mixed $callback
     * @param \Xpressengine\User\UserInterface $user
     *
     * @throws Throwable
     */
    private function executeWithErrorPolicy(callable $callback, UserInterface $user): mixed
    {
        try {
            return $callback();
        } catch (Throwable $throwable) {
            return $this->widgetErrorResponseAction->toResponse($throwable, $user);
        }
    }

    /**
     * 인증 guard에서 위젯 실행 주체를 해석한다.
     */
    private function resolveCurrentUser(): UserInterface
    {
        $guardUser = $this->guard->user();

        return $guardUser instanceof UserInterface ? $guardUser : new Guest;
    }

    /**
     * @return string XML/코드 생성 경계에서 문자열 결과만 허용한다.
     */
    private function normalizeStringResult(mixed $value): string
    {
        return match (true) {
            $value instanceof Stringable, is_scalar($value) => (string) $value,
            default => '',
        };
    }
}
