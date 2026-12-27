<?php

/**
 * Class FormCheckbox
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
 * Class FormCheckbox
 *
 * checkbox 목록과 label/description wrapper를 렌더링한다.
 *
 * - options/checkboxes 정의를 개별 checkbox input 목록으로 변환한다.
 * - value 인자를 기준으로 checked 상태를 계산한다.
 * - 선택값 저장이나 validation 처리는 담당하지 않는다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormCheckbox extends AbstractUIObject
{
    use BuildsHtmlElements;

    /**
     * 입력 name.
     */
    private ?string $name = null;

    /**
     * 선택 가능한 checkbox 목록.
     *
     * @var array<int|string, mixed>
     */
    private array $checkboxes = [];

    /**
     * 현재 선택된 값 목록.
     *
     * @var array<int, mixed>
     */
    private array $selectedValues = [];

    /**
     * label 텍스트.
     */
    private mixed $label = null;

    /**
     * description 텍스트.
     */
    private mixed $description = null;

    /**
     * checkbox wrapper id.
     */
    private mixed $wrapperId = null;

    /**
     * The component id
     */
    protected static string $id = 'uiobject/xpressengine@formCheckbox';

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
     * 전달된 인자로 FormCheckbox UIObject 인스턴스를 생성한다.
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
     * checkbox UIObject 인자를 HTML element에 반영해 렌더링 문자열을 반환한다.
     */
    public function render(): string
    {
        $container = $this->htmlElement('div', [
            'class' => 'form-group',
        ]);

        $containerLabel = $this->createContainerLabel();
        $checkboxWrapper = $this->createCheckboxWrapper();
        $description = $this->createDescription();

        $checkboxWrapper = $this->appendCheckboxes(
            $checkboxWrapper,
        );

        $this->template = $this->renderHtmlElement(
            $container->children([
                $containerLabel,
                $checkboxWrapper,
                $description,
            ]),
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
        $name = Arr::get($args, key: 'name');

        $checkboxes = $this->resolveCheckboxes(
            $args,
        );

        $selectedValues = Arr::wrap(
            Arr::get($args, key: 'value', default: []),
        );

        $label = Arr::get($args, key: 'label');
        $description = Arr::get($args, key: 'description');
        $wrapperId = Arr::get($args, key: 'id');

        $this->name = is_string($name) ? $name : null;
        $this->checkboxes = $checkboxes;
        $this->selectedValues = $selectedValues;

        $this->label = $label;
        $this->description = $description;
        $this->wrapperId = $wrapperId;
    }

    /**
     * checkbox wrapper를 만든다.
     */
    private function createCheckboxWrapper(): Element
    {
        $checkboxWrapper = $this->htmlElement('div', [
            'class' => 'checkboxWrap',
        ]);

        // wrapperId가 있으면 wrapper의 id 속성으로 반영한다.
        if ($this->wrapperId !== null) {
            $checkboxWrapper = $checkboxWrapper->attribute(
                attribute: 'id',
                value: $this->wrapperId,
            );
        }

        return $checkboxWrapper;
    }

    /**
     * label element를 만든다.
     */
    private function createContainerLabel(): Element
    {
        $containerLabel = $this->htmlElement('label', [
            'class' => 'hidden',
        ]);

        if ($this->label === null) {
            return $containerLabel;
        }

        $visibleContainerLabel = $this->removeHtmlElementClass(
            $containerLabel,
            class: 'hidden',
        );

        return $this->setElementContent(
            $visibleContainerLabel,
            (string) $this->label,
        );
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
            $description,
            (string) $this->description,
        );
    }

    /**
     * checkbox 목록을 wrapper에 추가한다.
     */
    private function appendCheckboxes(Element $checkboxWrapper): Element
    {
        foreach ($this->checkboxes as $itemKey => $itemValue) {
            $checkboxItem = $this->createCheckboxItem(
                $itemKey,
                $itemValue,
            );

            $checkboxWrapper = $checkboxWrapper->addChild(
                $checkboxItem,
            );
        }

        return $checkboxWrapper;
    }

    /**
     * 단일 checkbox item을 만든다.
     */
    private function createCheckboxItem(string|int $itemKey, mixed $itemValue): Element
    {
        $resolvedItem = $this->resolveCheckboxItem(
            $itemKey,
            $itemValue,
        );

        $checkbox = $this->htmlElement('input', ['type' => 'checkbox'])
            ->attribute('value', $resolvedItem['value'])
            ->attribute('name', $this->name.'[]');

        if ($resolvedItem['checked']) {
            $checkbox = $checkbox->attribute('checked', 'checked');
        }

        $label = $this->htmlElement('label')->children([
            $checkbox,
            $resolvedItem['text'],
        ]);

        return $this->htmlElement('div', ['class' => 'checkbox'])->children(
            $label,
        );
    }

    /**
     * checkbox 정의를 렌더링용 payload로 정규화한다.
     *
     * `$itemValue` 예시:
     * - `string` / `int` 스칼라:
     *   - `1 => '관리자'`
     *   - `2 => '매니저'`
     *   - 이 경우 `text`는 값 자체를 쓰고, `value`는 `$itemKey`를 사용한다.
     * - 배열 형태:
     *   - `['text' => '관리자', 'value' => 'super', 'checked' => true]`
     *   - `['text' => '매니저', 'value' => 'manager']`
     *   - `['text' => '게스트', 'value' => 'guest', 'checked' => false]`
     *   - `checked`가 없으면 현재 선택값(`$this->selectedValues`)과 비교해 체크 여부를 판단한다.
     *
     * 해석 규칙:
     * - 스칼라 값은 빠른 정의용 축약형으로 취급한다.
     * - 배열 값은 표시 텍스트, 제출 값, 체크 상태를 명시적으로 제어할 때 사용한다.
     * - `value`가 비어 있으면 체크 판단은 선택값 목록과의 비교에 의존한다.
     *
     * @return array{
     *     text: mixed,
     *     value: mixed,
     *     checked: bool
     * }
     */
    private function resolveCheckboxItem(string|int $itemKey, mixed $itemValue): array
    {
        $itemValue = value($itemValue);

        // FormSelect/Radio의 축약형 처리와 동일하게 스칼라 항목은 text/value를 축약 규칙으로 정규화하고 선택 목록으로 checked를 판단한다.
        if (! is_array($itemValue)) {
            return [
                'text' => $itemValue,
                'value' => $itemKey,
                'checked' => $this->isSelectedValue($itemKey),
            ];
        }

        // 배열 항목은 text/value를 각각 추출하고, checked는 명시값 우선(기본 false) + 선택값 매칭 OR 조건으로 합성한다.
        $checked = (bool) Arr::get($itemValue, 'checked', false);
        $selectedValue = Arr::get($itemValue, 'value');

        $isSelected = $this->isSelectedValue(
            $selectedValue,
        );

        return [
            'text' => Arr::get($itemValue, 'text'),
            'value' => $selectedValue,
            'checked' => $checked || $isSelected,
        ];
    }

    /**
     * selected value 목록에 포함되는지 확인한다.
     */
    private function isSelectedValue(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        return in_array($value, $this->selectedValues);
    }

    /**
     * checkbox/option 인자를 정규화한다.
     *
     * @param array<string, mixed> $args
     *
     * @return array<int|string, mixed>
     */
    private function resolveCheckboxes(array $args): array
    {
        $checkboxes = Arr::get($args, 'checkboxes');

        if (! is_array($checkboxes)) {
            $checkboxes = Arr::get($args, 'options', []);
        }

        return is_array($checkboxes) ? $checkboxes : [];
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
}
