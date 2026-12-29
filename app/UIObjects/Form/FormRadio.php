<?php

/**
 * Class FormRadio
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\UIObjects\Form;

use App\UIObjects\Concerns\BuildsHtmlElements;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Arr;
use Spatie\Html\Elements\Element;
use Spatie\Html\Exceptions\InvalidHtml;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class FormRadio
 *
 * radio option 목록과 보조 label/description 영역을 렌더링한다.
 *
 * - options/radioboxes 정의를 개별 radio input 목록으로 변환한다.
 * - value, required, disabled 인자를 기준으로 radio 상태 속성을 계산한다.
 * - 선택값 저장이나 validation 처리는 담당하지 않는다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormRadio extends AbstractUIObject
{
    use BuildsHtmlElements;

    /**
     * 입력 name.
     */
    private ?string $name = null;

    /**
     * label 텍스트.
     */
    private mixed $label = null;

    /**
     * description 텍스트.
     */
    private mixed $description = null;

    /**
     * small 보조 설명 텍스트.
     */
    private mixed $small = null;

    /**
     * wrapper id.
     */
    private mixed $wrapperId = null;

    /**
     * 현재 선택된 값.
     */
    private mixed $selectedValue = null;

    /**
     * required 상태.
     */
    private bool $required = false;

    /**
     * radio 옵션 목록.
     *
     * @var array<int|string, mixed>
     */
    private array $radioOptions = [];

    /**
     * UIObject 레지스트리에서 FormRadio 구현체를 식별하는 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@formRadio';

    /**
     * 원본 인자를 저장하고, 렌더에 필요한 상태를 미리 준비한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        parent::__construct($args);

        $this->initializeProperties($args);
    }

    /**
     * 전달된 인자로 FormRadio UIObject 인스턴스를 생성한다.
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
     * radio UIObject 인자를 HTML element에 반영해 렌더링 문자열을 반환한다.
     *
     * @throws InvalidHtml
     */
    public function render(): string
    {
        $formGroupElement = $this->htmlElement('div', [
            'class' => 'form-group',
        ]);

        $formGroupLabelElement = $this->labelElement();
        $smallElement = $this->smallElement();

        $radioWrapperElement = $this->radioWrapperElement();
        $descriptionElement = $this->descriptionElement();

        $radioWrapperElement = $this->appendRadioOptionElements(
            $radioWrapperElement,
        );

        $formGroupElement = $formGroupElement->children([
            $formGroupLabelElement,
            $smallElement,
            $radioWrapperElement,
            $descriptionElement,
        ]);

        $this->template = $this->renderHtmlElement(
            $formGroupElement,
        );

        return parent::render();
    }

    /**
     * 원본 인자에서 렌더링에 필요한 상태를 초기화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $this->name = $this->resolveInputName(
            Arr::get($args, 'name'),
        );

        $this->label = Arr::get($args, key: 'label');
        $this->description = Arr::get($args, key: 'description');
        $this->small = Arr::get($args, key: 'small');
        $this->wrapperId = Arr::get($args, key: 'id');
        $this->selectedValue = Arr::get($args, key: 'value');

        $this->required = $this->resolveRequired(
            Arr::get($args, key: 'required', default: false),
        );

        $this->radioOptions = $this->resolveRadioOptions(
            $args,
        );
    }

    /**
     * label 인자와 required 상태를 반영한 label element를 만든다.
     *
     * @throws InvalidHtml
     */
    private function labelElement(): Element
    {
        $labelElement = $this->htmlElement('label', [
            'class' => 'hidden',
        ]);

        if ($this->label !== null) {
            $labelElement = $this->removeHtmlElementClass($labelElement, 'hidden')->html(
                (string) $this->label,
            );
        }

        if ($this->required) {
            $labelElement = $labelElement->addClass(
                'xe-form__label--required',
            );
        }

        return $labelElement;
    }

    /**
     * radio option 목록을 감싸는 wrapper element를 만든다.
     */
    private function radioWrapperElement(): Element
    {
        $radioWrapperElement = $this->htmlElement('div', [
            'class' => 'radioWrap',
        ]);

        if ($this->wrapperId !== null) {
            $radioWrapperElement = $radioWrapperElement->attribute('id', $this->wrapperId);
        }

        return $radioWrapperElement;
    }

    /**
     * description 인자가 있을 때 노출되는 help text element를 만든다.
     *
     * @throws InvalidHtml
     */
    private function descriptionElement(): Element
    {
        $descriptionElement = $this->htmlElement('p', [
            'class' => [
                'help-block',
                'hidden',
            ],
        ]);

        if ($this->description !== null) {
            $descriptionElement = $this->removeHtmlElementClass(
                $descriptionElement,
                class: 'hidden',
            )->html(
                (string) $this->description,
            );
        }

        return $descriptionElement;
    }

    /**
     * small 인자가 있을 때 노출되는 보조 설명 element를 만든다.
     *
     * @throws InvalidHtml
     */
    private function smallElement(): Element
    {
        $smallElement = $this->htmlElement('small', [
            'class' => 'hidden',
        ]);

        if ($this->small !== null) {
            $smallElement = $this->removeHtmlElementClass($smallElement, class: 'hidden')->html(
                (string) $this->small,
            );
        }

        return $smallElement;
    }

    /**
     * options/radioboxes 인자를 radio option element 목록으로 추가한다.
     */
    private function appendRadioOptionElements(Element $radioWrapperElement): Element
    {
        // radio 옵션들을 wrapper에 순서대로 추가한다.
        foreach ($this->radioOptions as $itemKey => $itemValue) {
            $radioWrapperElement = $radioWrapperElement->addChild(
                $this->radioOptionElement($itemKey, $itemValue),
            );
        }

        return $radioWrapperElement;
    }

    /**
     * 단일 radio option 정의를 label과 input을 포함한 HTML element로 변환한다.
     */
    private function radioOptionElement(string|int $itemKey, mixed $itemValue): Element
    {
        $resolvedRadioOption = $this->resolveRadioOption($itemKey, $itemValue);
        $radioInput = $this->createRadioInput($resolvedRadioOption);

        $radioLabel = $this->htmlElement('label')->children([
            $radioInput,
            $resolvedRadioOption['text'],
        ]);

        return $this->htmlElement('div', ['class' => 'radio'])->children(
            $radioLabel,
        );
    }

    /**
     * radio input element를 만들고 공통 속성을 반영한다.
     *
     * @param array{
     *     text: mixed,
     *     value: mixed,
     *     checked: bool,
     *     disabled: bool
     * } $resolvedRadioOption
     */
    private function createRadioInput(array $resolvedRadioOption): Element
    {
        $radioInput = $this->htmlElement('input', ['type' => 'radio'])->attribute(
            attribute: 'value',
            value: $resolvedRadioOption['value'],
        );

        return $this->applyRadioInputAttributes(
            $radioInput,
            $resolvedRadioOption,
        );
    }

    /**
     * radio input에 name, checked, disabled, required 속성을 반영한다.
     *
     * @param array{
     *     text: mixed,
     *     value: mixed,
     *     checked: bool,
     *     disabled: bool
     * } $resolvedRadioOption
     */
    private function applyRadioInputAttributes(Element $radioInput, array $resolvedRadioOption): Element
    {
        if ($this->name !== null) {
            $radioInput = $radioInput->attribute('name', $this->name);
        }

        if ($resolvedRadioOption['checked']) {
            $radioInput = $radioInput->attribute('checked', 'checked');
        }

        if ($resolvedRadioOption['disabled']) {
            $radioInput = $radioInput->attribute('disabled', 'disabled');
        }

        if ($this->required) {
            $radioInput = $radioInput->attribute('required', 'required');
        }

        return $radioInput;
    }

    /**
     * radio option 정의를 렌더링용 payload로 정규화한다.
     *
     * @return array{
     *     text: mixed,
     *     value: mixed,
     *     checked: bool,
     *     disabled: bool
     * }
     */
    private function resolveRadioOption(string|int $itemKey, mixed $itemValue): array
    {
        $itemValue = value($itemValue);

        // 스칼라 항목은 축약형으로 간주해 text/value를 단일 규칙으로 정규화하고 선택 여부만 비교해 checked 처리한다.
        if (! is_array($itemValue)) {
            $value = $itemKey;

            return [
                'text' => $itemValue,
                'value' => $value,
                'checked' => $this->isSelectedValue($value),
                'disabled' => false,
            ];
        }

        // 배열 항목은 text/value/checked/disabled를 각각 명시적으로 제어하되,
        // 기본 checked는 선택값 매칭(또는 checked 플래그)으로 계산한다.
        $value = Arr::get($itemValue, 'value', $itemKey);
        $text = Arr::get($itemValue, 'text', $value);

        // 선택값과 일치하면 체크하고, 옵션 정의에 checked 플래그가 있으면 강제로 체크한다.
        $isChecked = $this->isSelectedValue($value) || $this->isFlagEnabled($itemValue, 'checked');
        $isDisabled = $this->isFlagEnabled($itemValue, 'disabled');

        return [
            'text' => $text,
            'value' => $value,
            'checked' => $isChecked,
            'disabled' => $isDisabled,
        ];
    }

    /**
     * 현재 선택값과 실제 option value를 비교한다.
     */
    private function isSelectedValue(mixed $value): bool
    {
        if ($this->selectedValue === null) {
            return false;
        }

        if (is_array($this->selectedValue)) {
            return in_array($value, $this->selectedValue);
        }

        return $this->selectedValue === $value;
    }

    /**
     * required 인자를 불리언으로 정규화한다.
     */
    private function resolveRequired(mixed $required): bool
    {
        $isTrue = $required === true;
        $isRequiredString = $required === 'required';

        return $isTrue || $isRequiredString;
    }

    /**
     * options/radioboxes 인자를 radio option 배열로 정규화한다.
     *
     * @param array<string, mixed> $args
     *
     * @return array<int|string, mixed>
     */
    private function resolveRadioOptions(array $args): array
    {
        $options = Arr::get($args, 'options');

        if ($options === null) {
            $options = Arr::get($args, 'radioboxes', []);
        }

        return is_array($options) ? $options : [];
    }

    /**
     * name 값을 문자열로 정규화한다.
     */
    private function resolveInputName(mixed $name): ?string
    {
        if (! is_string($name) || $name === '') {
            return null;
        }

        return $name;
    }

    /**
     * option 배열에서 checked/disabled 플래그를 안전하게 읽는다.
     *
     * @param array<string, mixed> $itemValue
     */
    private function isFlagEnabled(array $itemValue, string $key): bool
    {
        $allowedValues = match ($key) {
            'checked' => [
                true,
                'checked',
            ],
            'disabled' => [
                true,
                'disabled',
            ],
            default => [true],
        };

        return in_array(
            Arr::get($itemValue, $key, false),
            $allowedValues,
            strict: true,
        );
    }
}
