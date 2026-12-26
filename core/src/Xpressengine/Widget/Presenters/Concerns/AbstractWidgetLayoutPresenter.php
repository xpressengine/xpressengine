<?php

/**
 * Class AbstractWidgetLayoutPresenter
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Presenters\Concerns;

use Closure;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Spatie\Html\Elements\Element as HtmlElement;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Events\Presenter\ColumnContentElementCreated;
use Xpressengine\Widget\Events\Presenter\PresenterRendered;
use Xpressengine\Widget\Events\Presenter\PresenterRenderFinished;
use Xpressengine\Widget\Events\Presenter\PresenterRenderStarting;
use Xpressengine\Widget\Events\Presenter\RowContentElementCreated;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;
use Xpressengine\Widget\WidgetLayoutNormalizer;

/**
 * Class AbstractWidgetLayoutPresenter
 *
 * WidgetBox layout 데이터를 row/column/widget HTML로 변환하는 공통 presenter 흐름을 제공한다.
 *
 * row·column 순회와 widget 코드 생성 호출을 조율하고, wrapper 규칙은 하위 presenter에 위임한다.
 * 또한 presenter lifecycle 이벤트를 통해 외부 계층에서 렌더링 과정을 관찰할 수 있게 한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractWidgetLayoutPresenter implements PresenterInterface
{
    public const string NAME = '';

    public const int COLS = 0;

    public const bool SUPPORT_CONTAINER = false;

    /**
     * layout wrapper에 허용할 HTML attribute 이름 집합이다.
     */
    private const string SAFE_ATTRIBUTE_NAME_PATTERN = '/^(?:id|role|title|tabindex|class|style|data-[A-Za-z0-9_.:-]+|aria-[A-Za-z0-9_.:-]+)$/D';

    /**
     * inline style에서 script 실행이나 외부 resource 참조로 이어질 수 있는 표현이다.
     */
    private const string UNSAFE_STYLE_VALUE_PATTERN = '/expression\s*\(|javascript\s*:|url\s*\(/i';

    /**
     * CSS property 이름으로 허용할 최소 안전 문자 집합이다.
     */
    private const string SAFE_STYLE_NAME_PATTERN = '/^[A-Za-z][A-Za-z0-9-]*$/';

    /**
     * presenter가 해석할 layout 원본 데이터.
     *
     * @var array<int, mixed>
     */
    protected array $data;

    /**
     * presenter 출력 정책(속성, wrapper 옵션 등).
     *
     * @var array<string, mixed>
     */
    protected array $options = [];

    /**
     * container 지원 정책 분기 플래그.
     */
    protected bool $supportContainer = false;

    /**
     * widget payload를 HTML 코드로 직렬화하는 외부 위임 콜백.
     *
     * 보통 `WidgetHandler::generateCode`를 연결한다.
     *
     * @var (Closure(string, array<string, mixed>): string)|null
     */
    protected static ?Closure $generator = null;

    /**
     * 렌더링 대상 layout 데이터와 출력 옵션을 보관한다.
     *
     * @param array<int, array<string, mixed>> $data
     * @param array<string, mixed> $options
     */
    public function __construct(array $data, array $options = [])
    {
        $this->data = $data;
        $this->options = $options;
    }

    /**
     * presenter lifecycle 이벤트를 발행하고 최종 HTML을 반환한다.
     */
    public function render(): string
    {
        $this->dispatchPresenterEvent(
            new PresenterRenderStarting(static::class, $this->data, $this->options),
        );

        $content = $this->renderRoot();

        $this->dispatchPresenterEvent(
            new PresenterRendered(static::class, $content),
        );

        $this->dispatchPresenterEvent(
            new PresenterRenderFinished(static::class, $content),
        );

        return $content;
    }

    /**
     * @param array<string, mixed> $options
     *
     * 인스턴스 재생성 없이 출력 옵션만 교체한다.
     */
    public function setOptions(array $options): AbstractWidgetLayoutPresenter
    {
        $this->options = $options;

        return $this;
    }

    /**
     * presenter가 widget 내부 HTML 생성 경계를 외부 callback으로 위임하도록 고정한다.
     *
     * 보통 `WidgetHandler::generateCode`를 연결해 presenter가 widget 생성 책임을 직접 갖지 않게 한다.
     *
     * @param callable(string, array<string, mixed>): string $generator
     */
    public static function setWidgetCodeGenerator(callable $generator): void
    {
        static::$generator = $generator instanceof Closure
            ? $generator
            : $generator(...);
    }

    /**
     * 기본 presenter 진입점이다.
     *
     * container presenter가 아닌 경우에는 전달받은 data를 row 목록으로 해석해 그대로 렌더링한다.
     */
    protected function renderRoot(): string
    {
        return $this->renderContainerWrapper(
            $this->renderRows($this->data),
        );
    }

    /**
     * presenter 전체 결과를 한 번 더 감싸야 할 때 사용하는 최상위 wrapper 지점이다.
     *
     * 기본 구현은 pass-through이며, ContainerPresenter 같은 구현체만 이 단계를 실질적으로 사용한다.
     */
    protected function renderContainerWrapper(string $content): string
    {
        return $content;
    }

    /**
     * @param array<int|string, mixed> $rows
     *
     * 숫자 인덱스 column payload가 직접 들어온 경우에도 row 렌더 경로를 재사용하도록 한 번 감싼다.
     */
    protected function renderRows(array $rows): string
    {
        $fragments = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            if ($this->isColumn($row)) {
                $row = [$row];
            }

            $fragments[] = $this->renderRow($row);
        }

        return implode('', $fragments);
    }

    /**
     * row 데이터의 column 목록을 렌더링하고 presenter별 row wrapper를 적용한다.
     *
     * @param array<string, mixed> $rowData
     */
    protected function renderRow(array $rowData): string
    {
        $columns = WidgetLayoutNormalizer::columnsNode($rowData);
        $options = WidgetLayoutNormalizer::resolveOptions($rowData);

        if (! is_array($columns)) {
            $row = $this->createRowElement('', []);

            $this->dispatchPresenterEvent(
                new RowContentElementCreated(static::class, $row, []),
            );

            return $row->render()->toHtml();
        }

        $row = $this->createRowElement(
            $this->renderColumns($columns),
            $options,
        );

        $this->dispatchPresenterEvent(
            new RowContentElementCreated(static::class, $row, $options),
        );

        return $row->render()->toHtml();
    }

    /**
     * @param array<string, mixed> $options
     *
     * 하위 presenter는 row 의미를 가진 HTML element만 결정하고, 내부 child 조립 순서는 공통 흐름을 그대로 사용한다.
     */
    abstract protected function createRowElement(string $content, array $options): HtmlElement;

    /**
     * @param array<int, mixed> $columns
     *
     * 비어 있거나 legacy 형식인 column 후보는 여기서 정리한 뒤 실제 column 렌더 단계로 넘긴다.
     */
    protected function renderColumns(array $columns): string
    {
        $fragments = [];

        foreach ($columns as $column) {
            if (! is_array($column) || blank($column)) {
                continue;
            }

            $normalizedColumn = WidgetLayoutNormalizer::normalizeColumnPayload($column);

            if (blank($normalizedColumn)) {
                continue;
            }

            $fragments[] = $this->renderColumn($normalizedColumn);
        }

        return implode('', $fragments);
    }

    /**
     * column 내부의 nested row 또는 활성 widget 목록을 렌더링한다.
     *
     * @param array<string, mixed> $columnData
     */
    protected function renderColumn(array $columnData): string
    {
        $options = WidgetLayoutNormalizer::resolveOptions(
            $columnData,
        );

        $grid = WidgetLayoutNormalizer::resolveGrid(
            $columnData,
        );

        $column = $this->createColumnElement(
            $this->renderColumnContent($columnData),
            $grid,
            $options,
        );

        $this->dispatchPresenterEvent(
            new ColumnContentElementCreated(static::class, $column, $grid, $options),
        );

        return $column->render()->toHtml();
    }

    /**
     * @param array<string, mixed> $grid
     * @param array<string, mixed> $options
     *
     * grid 값 해석은 presenter별 CSS 체계가 다르므로, column wrapper 생성 책임은 하위 presenter에 남긴다.
     */
    abstract protected function createColumnElement(
        string $content,
        array $grid = [],
        array $options = [],
    ): HtmlElement;

    /**
     * @param array<string, mixed> $columnData
     *
     * nested row가 있으면 widget 목록보다 row 구조를 우선한다. 즉 column은 row subtree 또는 widget leaf 중 하나로만 해석된다.
     */
    protected function renderColumnContent(array $columnData): string
    {
        $nestedRows = WidgetLayoutNormalizer::resolveNestedRows($columnData);

        if (filled($nestedRows)) {
            return $this->renderRows($nestedRows);
        }

        return $this->renderWidgets($columnData);
    }

    /**
     * @param array<string, mixed> $columnData
     *
     * 저장 데이터에는 비활성 widget도 남아 있을 수 있으므로, 실제 렌더 단계에서는 활성 항목만 필터링한다.
     */
    protected function renderWidgets(array $columnData): string
    {
        $fragments = [];

        foreach ($this->resolveActiveWidgets($columnData) as $widget) {
            $fragments[] = $this->renderWidget($widget);
        }

        return implode('', $fragments);
    }

    /**
     * layout option으로 전달된 class/style/속성을 HTML element에 반영한다.
     *
     * @param array<array-key, mixed> $attrs
     *
     * presenter 옵션은 저장 포맷을 그대로 받으므로, HTML element가 이해할 수 있는 attribute 표현으로만 이 단계에서 좁힌다.
     */
    protected function setElementAttributes(HtmlElement $element, array $attrs): HtmlElement
    {
        foreach ($attrs as $key => $attributeValue) {
            if (! is_string($key) || ($attributeName = trim($key)) === '') {
                continue;
            }

            if ($attributeName === 'class') {
                $element = $element->addClass($attributeValue);

                continue;
            }

            if ($attributeName === 'style') {
                $element = $this->applyStyleAttribute($element, $attributeValue);

                continue;
            }

            $element = $this->applyGenericAttribute(
                $element,
                $attributeName,
                $attributeValue,
            );
        }

        return $element;
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * Spatie HTML element 생성 지점을 한 곳으로 모아 하위 presenter가 같은 초기화 규칙을 쓰게 한다.
     */
    protected function htmlElement(string $tag, array $attributes = []): HtmlElement
    {
        return HtmlElement::withTag($tag)->attributes($attributes);
    }

    /**
     * widget raw 데이터를 generator callback이 기대하는 속성 형식으로 정규화해 HTML을 생성한다.
     *
     * @param array<string, mixed> $widgetPayload
     *
     * presenter는 widget 구현을 직접 알지 않고, XML generator 입력 형태로만 정규화한 뒤 외부 callback에 위임한다.
     */
    protected function renderWidget(array $widgetPayload): string
    {
        $widgetId = WidgetAttribute::getId($widgetPayload);

        if (! is_string($widgetId) || ($widgetId = trim($widgetId)) === '') {
            return '';
        }

        if (! is_callable(static::$generator)) {
            return '';
        }

        $attributes = $this->resolveWidgetAttributes($widgetPayload);

        $titleKey = '@'.WidgetAttribute::TITLE;

        if (array_key_exists($titleKey, $attributes) && is_scalar($attributes[$titleKey])) {
            $attributes[$titleKey] = $this->escapeHtmlScalar($attributes[$titleKey]);
        }

        // 설정값은 escape하지 않는다. XML 직렬화와 widget resolveSetting()이 이미 escape하므로
        // 여기서 한 번 더 escape하면 HTML 위젯 본문이 태그 대신 텍스트로 출력된다.
        $widgetInput = Arr::except(
            $widgetPayload,
            WidgetAttribute::ROOT,
        );

        return call_user_func(
            static::$generator,
            $widgetId,
            array_merge($widgetInput, $attributes),
        );
    }

    /**
     * 현재 layout 조각이 column 데이터인지 확인한다.
     *
     * @param array<string, mixed> $layoutNode
     *
     * 명시적 grid 키 존재 여부를 기준으로 row payload와 column payload를 구분한다.
     */
    protected function isColumn(array $layoutNode): bool
    {
        return WidgetLayoutNormalizer::isColumnPayload(
            $layoutNode,
        );
    }

    /**
     * Laravel Event facade root가 준비된 경우에만 presenter lifecycle 이벤트를 발행한다.
     * 이벤트 시스템이 없는 테스트나 초기 부트스트랩 구간에서도 presenter 자체는 독립적으로 렌더링될 수 있어야 한다.
     */
    protected function dispatchPresenterEvent(object $event): void
    {
        $dispatcher = $this->resolveEventDispatcher();

        if ($dispatcher === null) {
            return;
        }

        $dispatcher->dispatch($event);
    }

    /**
     * widget XML 생성 전에 title 입력을 HTML attribute 안전 문자열로 escape한다.
     */
    private function escapeHtmlScalar(mixed $value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
        );
    }

    /**
     * column 데이터에서 활성 상태인 widget payload만 반환한다.
     *
     * @param array<string, mixed> $column
     *
     * @return array<int, array<string, mixed>>
     *
     * 저장 데이터에는 비활성 widget도 남아 있을 수 있으므로, 실제 렌더 단계에서는 활성 항목만 필터링한다.
     */
    private function resolveActiveWidgets(array $column): array
    {
        $widgets = WidgetLayoutNormalizer::resolveWidgets($column);

        return array_values(array_filter(
            $widgets,
            static fn ($widget) => is_array($widget) && WidgetAttribute::isActivePayload($widget),
        ));
    }

    /**
     * 문자열 또는 key/value 배열 style 옵션을 HTML style 문자열로 정규화한다.
     *
     * 저장 포맷에서 style이 문자열 또는 맵 둘 다 올 수 있어 wrapper 적용 전에 단일 표현으로 맞춘다.
     */
    private function normalizeStyleAttribute(mixed $value): ?string
    {
        if (is_string($value)) {
            return $this->isSafeStyleValue($value) ? $value : null;
        }

        if (! is_array($value)) {
            return null;
        }

        $styles = [];

        foreach ($value as $styleKey => $styleValue) {
            $normalizedStyleValue = $this->stringifyAttributeValue(
                $styleValue,
            );

            // style map은 CSS property 이름과 값이 모두 안전할 때만 inline style로 조립한다.
            if (
                ! is_string($styleKey)
                || ! preg_match(self::SAFE_STYLE_NAME_PATTERN, $styleKey)
                || ! $this->isSafeStyleValue($normalizedStyleValue)
            ) {
                continue;
            }

            $styles[] = sprintf('%s: %s;', $styleKey, $normalizedStyleValue);
        }

        return blank($styles) ? null : implode(' ', $styles);
    }

    /**
     * widget 속성을 XML generator가 기대하는 `@key` 형식으로 변환한다.
     *
     * @param array<string, mixed> $raw
     *
     * @return array<string, mixed>
     *
     * parser가 만든 `@attributes` 구조와 generator 입력 계약 사이의 차이를 presenter 경계에서 흡수한다.
     */
    private function resolveWidgetAttributes(array $raw): array
    {
        $attributes = WidgetAttribute::resolveAttributes($raw);

        $normalized = [];

        foreach ($attributes as $key => $value) {
            $normalized['@'.$key] = $value;
        }

        return $normalized;
    }

    /**
     * HTML attribute 값으로 사용할 수 있는 문자열 표현으로 제한한다.
     *
     * 배열이나 객체가 섞여 들어와도 wrapper 렌더 단계가 깨지지 않도록 문자열 표현으로만 축소한다.
     */
    private function stringifyAttributeValue(mixed $value): string
    {
        if (is_scalar($value) || $value === null) {
            return (string) $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    /**
     * facade root가 준비된 런타임에서만 Dispatcher 계약을 꺼내 presenter 이벤트 발행에 사용한다.
     */
    private function resolveEventDispatcher(): ?Dispatcher
    {
        $app = Event::getFacadeApplication();
        $dispatcher = $app?->bound('events') ? Event::getFacadeRoot() : null;

        return $dispatcher instanceof Dispatcher ? $dispatcher : null;
    }

    /**
     * style 속성은 문자열/배열 입력을 단일 style 문자열로 정규화해 적용한다.
     */
    private function applyStyleAttribute(HtmlElement $element, mixed $attributeValue): HtmlElement
    {
        $style = $this->normalizeStyleAttribute($attributeValue);

        if ($style === null) {
            return $element;
        }

        return $element->attribute('style', $style);
    }

    /**
     * 그 외 속성은 배열/스칼라 입력을 모두 허용해 반복 적용한다.
     *
     * 배열 값은 같은 attribute를 여러 번 지정하려는 레거시 옵션 표현으로 취급한다.
     */
    private function applyGenericAttribute(HtmlElement $element, string $key, mixed $attributeValue): HtmlElement
    {
        if (! $this->isSafeAttributeName($key)) {
            return $element;
        }

        foreach ((array) $attributeValue as $attributePart) {
            $element = $element->attribute($key, $attributePart);
        }

        return $element;
    }

    /**
     * layout wrapper가 script/event handler 속성으로 승격되지 않도록 이름을 allowlist로 제한한다.
     */
    private function isSafeAttributeName(string $key): bool
    {
        return preg_match(self::SAFE_ATTRIBUTE_NAME_PATTERN, $key) === 1;
    }

    /**
     * style 값에서 script URL, CSS expression, resource URL 표현을 차단한다.
     */
    private function isSafeStyleValue(string $value): bool
    {
        return ! str_contains($value, '\\')
            && ! preg_match('/[\x00-\x1f\x7f]/', $value)
            && ! preg_match(self::UNSAFE_STYLE_VALUE_PATTERN, $value);
    }
}
