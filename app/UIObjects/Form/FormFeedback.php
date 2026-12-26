<?php

/**
 * Class FormFeedback
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\UIObjects\Form;

use App\Facades\XeFrontend;
use App\UIObjects\Concerns\BuildsHtmlElements;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Arr;
use Spatie\Html\Elements\Element;
use Spatie\Html\Exceptions\InvalidHtml;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class FormFeedback
 *
 * 별점(star rating) 입력 UIObject다.
 *
 * - 일반 인풋 args를 받아 value/id/label/description을 정리한다.
 * - vue-star-rating 컴포넌트를 렌더링하고 hidden input에 선택값을 전달한다.
 * - 별점 위젯 자산을 로딩한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormFeedback extends AbstractUIObject
{
    use BuildsHtmlElements;

    /**
     * 별점 필드 기본 id.
     */
    private const string DEFAULT_INPUT_ID = 'start';

    /**
     * star-rating 컴포넌트 기본 general props.
     *
     * @var array<string, mixed>
     */
    private const array DEFAULT_GENERAL_PROPS = [
        'increment' => 1,
        'rating' => 0,
        'max-rating' => 5,
        'star-points' => [],
        'read-only' => false,
        'show-rating' => true,
        'fixed-points' => null,
        'rtl' => false,
        'round-start-rating' => true,
        'clearable' => false,
        'active-on-click' => false,
    ];

    /**
     * star-rating 컴포넌트 기본 style props.
     *
     * @var array<string, mixed>
     */
    private const array DEFAULT_STYLE_PROPS = [
        'star-size' => 50,
        'inactive-color' => '#d8d8d8',
        'active-color' => '#ffd055',
        'border-color' => '#999',
        'active-border-color' => null,
        'animate' => false,
        'padding' => 0,
        'rounded-corners' => false,
        'inline' => false,
        'glow' => 0,
        'glow-color' => '#fff',
        'text-class' => '',
    ];

    /**
     * The component id
     */
    protected static string $id = 'uiobject/xpressengine@formFeedback';

    /**
     * Vue 자산 목록이다.
     *
     * @var string[]
     */
    protected array $jsFiles = [
        'https://unpkg.com/vue@2.5.21/dist/vue.min.js',
        'https://unpkg.com/vue-star-rating/dist/VueStarRating.umd.min.js',
    ];

    /**
     * wrapper에 사용되는 id값이다.
     */
    private mixed $inputId = null;

    /**
     * label 텍스트.
     */
    private mixed $label = null;

    /**
     * description 텍스트.
     */
    private mixed $description = null;

    /**
     * 입력값이다.
     */
    private mixed $value = null;

    /**
     * form에 전달할 일반 prop 집합이다.
     *
     * @var array<string, mixed>
     */
    private array $generalProps = [];

    /**
     * form에 전달할 style prop 집합이다.
     *
     * @var array<string, mixed>
     */
    private array $styleProps = [];

    /**
     * 원본 인자를 정규화해 위젯 렌더링 상태를 준비한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        parent::__construct($args);

        $this->initializeProperties($args);
    }

    /**
     * 전달된 인자로 FormFeedback UIObject 인스턴스를 생성한다.
     *
     * @param array<string, mixed> $arguments
     *
     * @throws BindingResolutionException
     * @throws UnexpectedUIObjectException
     */
    public static function make(array $arguments): self
    {
        /** @var UIObjectHandler $uiObjectHandler */
        $uiObjectHandler = app(UIObjectHandler::class);

        $uiObject = $uiObjectHandler->create(
            self::$id,
            $arguments,
        );

        if (! $uiObject instanceof self) {
            throw new UnexpectedUIObjectException(
                expectedClass: self::class,
                uiObjectId: self::$id,
            );
        }

        return $uiObject;
    }

    /**
     * 별점 위젯을 포함한 form-group 문자열을 렌더링한다.
     */
    public function render(): string
    {
        $this->loadAssets();

        $box = $this->createBox();
        $label = $this->createLabel();
        $feedback = $this->createFeedback();
        $description = $this->createDescription();

        $this->template = $this->renderHtmlElement(
            $box->children([
                $label,
                $feedback,
                $description,
            ]),
        );

        return parent::render();
    }

    /**
     * 원본 인자를 정규화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $this->inputId = $this->resolveInputId($args);
        $this->value = $this->resolveValue($args);
        $this->label = Arr::get($args, 'label');
        $this->description = Arr::get($args, 'description');
        $this->generalProps = $this->resolveGeneralProps($args);
        $this->styleProps = $this->resolveStyleProps($args);
    }

    /**
     * form-group wrapper를 만든다.
     */
    private function createBox(): Element
    {
        return $this->htmlElement('div', [
            'class' => 'form-group',
        ]);
    }

    /**
     * label element를 만든다.
     */
    private function createLabel(): Element
    {
        $label = $this->htmlElement('label', [
            'class' => 'hidden',
        ]);

        if ($this->inputId !== null) {
            $label = $label->attribute('for', $this->inputId);
        }

        if ($this->label === null) {
            return $label;
        }

        $label = $this->removeHtmlElementClass($label, class: 'hidden');

        return $this->setElementContent($label, (string) $this->label);
    }

    /**
     * 별점 컴포넌트 영역을 만든다.
     */
    private function createFeedback(): Element
    {
        $div = $this->htmlElement('div', [
            'id' => (string) $this->inputId,
        ]);

        $feedbackHtml = $this->buildFeedbackHtml();

        return $this->setElementContent($div, $feedbackHtml);
    }

    /**
     * description element를 만든다.
     */
    private function createDescription(): Element
    {
        $description = $this->htmlElement('p', [
            'class' => 'help-block',
        ]);

        if ($this->description === null) {
            return $description;
        }

        return $this->setElementContent(
            element: $description,
            content: (string) $this->description,
        );
    }

    /**
     * star-rating 태그 + hidden input + Vue 스크립트를 문자열로 만든다.
     */
    private function buildFeedbackHtml(): string
    {
        $name = Arr::get($this->arguments, key: 'name');
        $inputName = is_string($name) ? $this->resolveInputName($name) : null;
        $value = (string) $this->value;

        $parts = [
            $this->createStarRatingElement(),
            $this->createHiddenInput(inputName: $inputName, value: $value),
            $this->createFeedbackScript(),
        ];

        return implode(
            "\n",
            array_filter(
                $parts,
                static fn (string $part): bool => $part !== '',
            ),
        );
    }

    private function createHiddenInput(?string $inputName, string $value): string
    {
        if ($inputName === null || $inputName === '') {
            return '';
        }

        return $this->renderHtmlElement(
            $this->htmlElement('input', [
                'type' => 'hidden',
                'name' => $this->escapeAttribute($inputName),
                'value' => $this->escapeAttribute($value),
                'v-model' => 'star',
            ]),
        );
    }

    private function createStarRatingElement(): string
    {
        $starRatingAttributes = [
            'v-model' => 'star',
        ];

        foreach ($this->generalProps as $key => $value) {
            $starRatingAttributes[':'.$key] = (string) $value;
        }

        foreach ($this->styleProps as $key => $value) {
            $starRatingAttributes[$key] = (string) $value;
        }

        return $this->renderHtmlElement(
            $this->htmlElement('star-rating', $starRatingAttributes),
        );
    }

    private function createFeedbackScript(): string
    {
        $elementId = json_encode((string) $this->inputId);
        $initialStarValue = $this->resolveInitialStarValue();

        $scriptContent = '(function () {'."\n"
            .'    $(function () {'."\n"
            .'        Vue.component(\'star-rating\', VueStarRating.default);'."\n"."\n"
            .'        new Vue({'."\n"
            .'            el: document.getElementById('.$elementId.'),'."\n"
            .'            data: {'."\n"
            .'                star: '.$initialStarValue."\n"
            .'            }'."\n"
            .'        })'."\n"
            .'    });'."\n"
            .'})( );';

        return $this->renderHtmlElement(
            $this->htmlElement('script', [], $scriptContent),
        );
    }

    /**
     * value 우선순위를 star -> value로 계산한다.
     *
     * @param array<string, mixed> $arguments
     */
    private function resolveValue(array $arguments): mixed
    {
        return Arr::get(
            $arguments,
            key: 'star',
            default: Arr::get($arguments, 'value', Arr::get($arguments, 'rating', 0)),
        );
    }

    private function resolveInputId(array $arguments): mixed
    {
        return Arr::get(
            $arguments,
            key: 'id',
            default: self::DEFAULT_INPUT_ID.'-'.$this->seq(),
        );
    }

    /**
     * 일반 props를 기본값 + args 병합 후 Vue 바인딩 문자열용 포맷으로 변환한다.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function resolveGeneralProps(array $arguments): array
    {
        $arguments['max-rating'] ??= $arguments['max'] ?? self::DEFAULT_GENERAL_PROPS['max-rating'];
        $arguments['increment'] ??= $arguments['step'] ?? self::DEFAULT_GENERAL_PROPS['increment'];
        $arguments['read-only'] ??= $arguments['readonly'] ?? self::DEFAULT_GENERAL_PROPS['read-only'];

        return $this->resolveWidgetProps(
            arguments: $arguments,
            defaults: self::DEFAULT_GENERAL_PROPS,
        );
    }

    /**
     * style props를 기본값 + args 병합 후 Vue 속성 문자열용 포맷으로 변환한다.
     */
    private function resolveStyleProps(array $arguments): array
    {
        return $this->resolveWidgetProps(
            arguments: $arguments,
            defaults: self::DEFAULT_STYLE_PROPS,
        );
    }

    private function resolveWidgetProps(array $arguments, array $defaults): array
    {
        $widgetProps = array_merge(
            $defaults,
            Arr::only(
                $arguments,
                array_keys($defaults),
            ),
        );

        $formattedValues = array_map(
            fn (mixed $value): string => $this->formatAsHtmlAttribute($value),
            $widgetProps,
        );

        return array_combine(
            array_keys($widgetProps),
            $formattedValues,
        ) ?: [];
    }

    /**
     * 스크립트 초기값을 JSON 문자열로 만든다.
     */
    private function resolveInitialStarValue(): int|string
    {
        $value = $this->resolveInputValueAsNumber($this->value);

        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 10, '.', ''), '0'), '.');
        }

        return 0;
    }

    /**
     * 입력값을 숫자형으로 정규화한다.
     */
    private function resolveInputValueAsNumber(mixed $value): int|float|null
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            $normalized = (float) $value;

            return $normalized === floor($normalized) ? (int) $normalized : $normalized;
        }

        return null;
    }

    /**
     * 값/속성 변환용 포맷.
     */
    private function formatAsHtmlAttribute(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value) || is_object($value)) {
            return (string) json_encode($value);
        }

        if ($value === null) {
            return 'null';
        }

        return (string) $value;
    }

    /**
     * dot notation name을 HTML form 배열 표기법으로 변환한다.
     */
    private function resolveInputName(mixed $name): string
    {
        if (! is_string($name) || $name === '') {
            return '';
        }

        $nameSegments = explode('.', $name);
        $resolvedName = array_shift($nameSegments);
        $suffix = implode(
            '',
            array_map(
                fn (string $seg): string => "[{$seg}]",
                $nameSegments,
            ),
        );

        $resolvedName .= $suffix;

        return $resolvedName;
    }

    /**
     * HTML 속성값을 안전하게 escape한다.
     */
    private function escapeAttribute(string $value): string
    {
        return $value;
    }

    /**
     * HTML 조각 렌더링이 불가능하면 plain text로 안전하게 폴백한다.
     */
    private function setElementContent(Element $element, string $content): Element
    {
        try {
            return $element->html($content);
        } catch (InvalidHtml) {
            return $element->text($content);
        }
    }

    /**
     * 위젯 자산을 로드한다.
     */
    private function loadAssets(): void
    {
        if (request()->ajax()) {
            XeFrontend::js($this->jsFiles)->loadAsync();

            return;
        }

        XeFrontend::js($this->jsFiles)->appendTo(location: 'head')->load();
    }
}
