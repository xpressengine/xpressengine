<?php

/**
 * Class WidgetFactory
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

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Xpressengine\Widget\Constructs\AbstractWidget;
use Xpressengine\Widget\Exceptions\InvalidWidgetClassException;
use Xpressengine\Widget\Exceptions\NotFoundWidgetException;
use Xpressengine\Widget\Stores\WidgetComponentStore;

/**
 * Class WidgetFactory
 *
 * 등록된 Widget 클래스를 검증한 뒤 런타임 인스턴스로 생성한다.
 *
 * registry lookup, Widget 계약 검증, container 인스턴스화 순서를 한 곳에서 고정한다.
 * 호출자는 widget class 유효성이나 container 반환 타입을 직접 확인할 필요가 없다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetFactory
{
    /**
     * registry 조회 경계와 container 인스턴스화 경계를 조합한다.
     */
    public function __construct(
        private WidgetComponentStore $widgetComponentStore,
        private Container $container,
    ) {
    }

    /**
     * 정규화된 widget id로 등록 class-string을 조회한다.
     *
     * 조회 단계에서도 Widget 계약을 만족하는 class 후보만 통과시킨다.
     *
     * @return class-string<AbstractWidget>|null
     */
    public function findClass(string $widgetId): ?string
    {
        $widgetClass = $this->widgetComponentStore->findWidgetClass($widgetId);

        if ($widgetClass === null) {
            return null;
        }

        return $this->resolveValidWidgetClass($widgetClass);
    }

    /**
     * @return array<string, class-string<AbstractWidget>>
     *
     * 현재 registry에 등록된 Widget class 목록을 caller 친화적인 id => class 맵으로 반환한다.
     */
    public function allClasses(): array
    {
        $widgetClasses = $this->widgetComponentStore->resolveWidgetClasses();

        $resolved = [];

        foreach ($widgetClasses as $widgetId => $widgetClass) {
            $validatedWidgetClass = $this->resolveValidWidgetClass(
                $widgetClass,
            );

            if ($validatedWidgetClass === null) {
                continue;
            }

            $resolved[$widgetId] = $validatedWidgetClass;
        }

        return $resolved;
    }

    /**
     * 등록 id로 Widget class-string을 찾고 유효한 Widget 인스턴스로 생성한다.
     *
     * @param array<string, mixed>|null $args
     *
     * @throws InvalidWidgetClassException
     * @throws NotFoundWidgetException
     * @throws BindingResolutionException Widget class 생성에 필요한 의존성을 container가 해석하지 못한 경우
     */
    public function make(string $widgetId, ?array $args = null): AbstractWidget
    {
        $widgetClass = $this->findClass($widgetId);

        if ($widgetClass === null) {
            throw new NotFoundWidgetException($widgetId);
        }

        return $this->makeFromClass(
            $widgetClass,
            $args,
        );
    }

    /**
     * 외부 registry에서 넘어온 class-string이 Widget 계약을 만족하는지 검증한다.
     * registry 문자열을 그대로 container에 넘기지 않고 먼저 계약을 확인해, 잘못 등록된 plugin이 런타임 전체를 오염시키지 않게 한다.
     *
     * @param class-string $widgetClass
     * @param array<string, mixed>|null $args
     *
     * @throws InvalidWidgetClassException
     * @throws BindingResolutionException Widget class 생성에 필요한 의존성을 container가 해석하지 못한 경우
     */
    public function makeFromClass(string $widgetClass, ?array $args = null): AbstractWidget
    {
        $validatedWidgetClass = $this->resolveValidWidgetClass(
            widgetClass: $widgetClass,
        );

        if ($validatedWidgetClass === null) {
            throw new InvalidWidgetClassException(AbstractWidget::class, $widgetClass);
        }

        // 검증된 widget class를 container로 생성해 생성자 의존성과 runtime config를 함께 주입한다.
        $widget = $this->container->make($validatedWidgetClass, [
            'config' => $args ?? [],
        ]);

        return $this->requireWidget($widget);
    }

    // Container binding이 교체돼도 실제 반환 객체가 Widget 계약을 유지하는지 한 번 더 확인한다.
    private function requireWidget(mixed $widget): AbstractWidget
    {
        if (! $widget instanceof AbstractWidget) {
            throw new InvalidWidgetClassException(AbstractWidget::class, get_debug_type($widget));
        }

        return $widget;
    }

    /**
     * registry class-string이 AbstractWidget 상속 계약을 만족하는지 확인한다.
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function isWidgetClass(string $widgetClass): bool
    {
        return is_subclass_of($widgetClass, class: AbstractWidget::class, allow_string: true);
    }

    /**
     * 외부 registry class-string 후보를 검증 가능한 FQCN 형태로 정리한다.
     */
    private function normalizeWidgetClass(string $widgetClass): ?string
    {
        $normalizedWidgetClass = ltrim(trim($widgetClass), '\\');

        if (filled($normalizedWidgetClass)) {
            return $normalizedWidgetClass;
        }

        return null;
    }

    /**
     * @return class-string<AbstractWidget>|null
     */
    private function resolveValidWidgetClass(string $widgetClass): ?string
    {
        // registry 입력값을 FQCN 후보로 정리한 뒤 widget 상속 계약을 검증한다.
        $normalizedWidgetClass = $this->normalizeWidgetClass(
            $widgetClass,
        );

        // 빈 class-string 또는 AbstractWidget 구현체가 아닌 후보는 생성 대상에서 제외한다.
        if ($normalizedWidgetClass === null || ! $this->isWidgetClass($normalizedWidgetClass)) {
            return null;
        }

        return $normalizedWidgetClass;
    }
}
