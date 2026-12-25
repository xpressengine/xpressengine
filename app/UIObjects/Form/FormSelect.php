<?php

/**
 * Class FormSelect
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
 * Class FormSelect
 *
 * select 입력과 option/optgroup 목록을 렌더링한다.
 *
 * - selected/value 인자를 기준으로 선택 상태를 계산한다.
 * - callable options와 optgroups 정의를 HTML option 목록으로 변환한다.
 * - option 데이터의 출처나 저장 처리는 담당하지 않는다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormSelect extends AbstractUIObject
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
     * input/label이 공유하는 id.
     */
    private mixed $inputId = null;

    /**
     * 선택 기준 값.
     */
    private mixed $selectedValue = null;

    /**
     * 원본 입력 인자.
     *
     * @var array<string, mixed>
     */
    private array $inputAttributes = [];

    /**
     * UIObject 레지스트리에서 FormSelect 구현체를 식별하는 공개 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@formSelect';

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
     * 전달된 인자로 FormSelect UIObject 인스턴스를 생성한다.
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
     * select UIObject 인자를 HTML element에 반영해 렌더링 문자열을 반환한다.
     */
    public function render(): string
    {
        $box = $this->createBox();
        $label = $this->createLabel();
        $select = $this->createSelect();
        $description = $this->createDescription();

        $select = $this->applySelectAttributes($select);

        $this->template = $this->renderHtmlElement(
            $box->children([
                $label,
                $select,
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
        $resolvedSelectedValue = $this->resolveSelectedValue($args);

        $this->name = $this->resolveInputName(
            Arr::get($args, key: 'name'),
        );

        $this->label = Arr::get($args, key: 'label');
        $this->description = Arr::get($args, key: 'description');
        $this->inputId = Arr::get($args, key: 'id');
        $this->selectedValue = $resolvedSelectedValue;
        $this->inputAttributes = $args;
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
     *
     * @noinspection DuplicatedCode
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

        $visibleLabel = $this->removeHtmlElementClass($label, 'hidden');

        return $this->setElementContent(
            $visibleLabel,
            (string) $this->label,
        );
    }

    /**
     * select element를 만든다.
     */
    private function createSelect(): Element
    {
        return $this->htmlElement('select', [
            'class' => 'form-control',
        ]);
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
     * 원본 input attribute를 HTML element에 반영한다.
     */
    private function applySelectAttributes(Element $select): Element
    {
        // label/description은 출력에서 제외하고, name/id/옵션/옵션그룹/일반 속성은 타입에 맞게 분기해 select에 반영한다.
        foreach ($this->inputAttributes as $key => $arg) {
            switch ($key) {
                case 'class':
                    $select = $select->addClass($arg);

                    break;

                case 'label':
                case 'description':
                    break;

                case 'name':
                    if ($this->name !== null) {
                        $select = $select->attribute($key, $this->name);
                    }

                    break;

                case 'id':
                    $select = $select->attribute($key, $arg);

                    break;

                case 'optgroups':
                    $select = $this->appendOptgroups($select, $arg);

                    break;

                case 'options':
                    $select = $this->appendOptions($select, $arg);

                    break;

                default:
                    if (
                        is_string($arg)
                        || is_int($arg)
                        || is_float($arg)
                        || is_bool($arg)
                    ) {
                        $select = $select->attribute($key, $arg);
                    }

                    break;
            }
        }

        return $select;
    }

    /**
     * optgroup 목록을 select element에 추가한다.
     */
    private function appendOptgroups(Element $select, mixed $groups): Element
    {
        if (! is_array($groups)) {
            return $select;
        }

        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }

            $select = $select->addChild(
                $this->createOptgroupElement($group),
            );
        }

        return $select;
    }

    /**
     * options 목록을 select element에 추가한다.
     */
    private function appendOptions(Element $select, mixed $options): Element
    {
        if (is_callable($options)) {
            $options = $options();
        }

        if (! is_array($options)) {
            return $select;
        }

        foreach ($options as $value => $option) {
            $select = $select->addChild(
                $this->createOptionElement($value, $option),
            );
        }

        return $select;
    }

    /**
     * optgroup element를 만든다.
     *
     * @param array<string, mixed> $group
     */
    private function createOptgroupElement(array $group): Element
    {
        $options = Arr::get($group, 'options', []);
        $groupAttrs = Arr::except($group, ['options']);

        $optgroupElement = $this->htmlElement(
            'optgroup',
            $groupAttrs,
        );

        if (is_callable($options)) {
            $options = $options();
        }

        if (! is_array($options)) {
            return $optgroupElement;
        }

        foreach ($options as $value => $option) {
            $optgroupElement = $optgroupElement->addChild(
                $this->createOptionElement($value, $option),
            );
        }

        return $optgroupElement;
    }

    /**
     * 단일 option 정의를 HTML option element로 변환한다.
     */
    private function createOptionElement(string|int $value, mixed $option): Element
    {
        $optionData = $this->resolveOptionData($value, $option);

        $optionElement = $this->htmlElement('option', [
            'value' => $optionData['value'],
        ]);

        if ($optionData['selected']) {
            $optionElement = $optionElement->attribute('selected', 'selected');
        }

        if ($optionData['disabled']) {
            $optionElement = $optionElement->attribute('disabled', 'disabled');
        }

        return $this->setElementContent(
            $optionElement,
            (string) $optionData['text'],
        );
    }

    /**
     * option 정의를 렌더링용 payload로 정규화한다.
     *
     * 해석 규칙은 FormCheckbox::resolveCheckboxItem과 동일한 형태다.
     * - 스칼라 값은 축약형으로 취급한다.
     *   - `1 => '관리자'`는 text가 `'관리자'`, value가 `1`(or 전달 key)로 매핑된다.
     * - 배열 값은 구조를 그대로 해석한다.
     *   - `['text' => '관리자', 'value' => 'super', 'selected' => true]`
     *   - `['text' => '매니저', 'value' => 'manager']`
     * - 선택 상태는 `selected` 기준:
     *   - selectedValue가 존재하면 `selectedValue` 기준으로 비교한다.
     *   - 없으면 배열의 `selected` 플래그를 읽어 판단한다.
     *
     * @return array{
     *     text: mixed,
     *     value: mixed,
     *     selected: bool,
     *     disabled: bool
     * }
     */
    private function resolveOptionData(string|int $value, mixed $option): array
    {
        $resolvedOption = value($option);
        $hasSelectedValue = $this->selectedValue !== null;

        // scalar로 넘어온 option은 label=value 구조로 간주해 text/value를 구성하고, selected는 현재 selectedValue 비교 결과로 계산한다.
        if (! is_array($resolvedOption)) {
            $optionValue = is_string($value) ? $value : $resolvedOption;

            return [
                'text' => $resolvedOption,
                'value' => $optionValue,
                'selected' => $hasSelectedValue && $this->isSelectedValue($optionValue),
                'disabled' => false,
            ];
        }

        // 배열 옵션에서는 value/text를 각각 정규화하고, selected는
        // selectedValue가 있는 경우에는 값 매칭으로, 없는 경우에는 배열의 selected 플래그로 판단한다.
        $optionValue = Arr::get($resolvedOption, 'value', $value);
        $text = Arr::get($resolvedOption, 'text', $optionValue);

        $selected = $hasSelectedValue
            ? $this->isSelectedValue($optionValue)
            : $this->isTruthyFlag($resolvedOption, 'selected');

        return [
            'text' => $text,
            'value' => $optionValue,
            'selected' => $selected,
            'disabled' => $this->isTruthyFlag($resolvedOption, 'disabled'),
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
     * option 플래그를 불리언으로 정규화한다.
     *
     * @param array<string, mixed> $option
     */
    private function isTruthyFlag(array $option, string $key): bool
    {
        return in_array(
            Arr::get($option, $key, default: false),
            [
                true,
                $key,
            ],
            strict: true,
        );
    }

    /**
     * selected/value 기준으로 기준값을 정규화한다.
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function resolveSelectedValue(array $args): mixed
    {
        $selectedValue = Arr::get($args, key: 'selected', default: null);

        if ($selectedValue !== null) {
            return $selectedValue;
        }

        return Arr::get($args, key: 'value', default: null);
    }

    /**
     * dot notation name을 HTML form 배열 표기법으로 변환한다.
     */
    private function resolveInputName(mixed $name): ?string
    {
        if (! is_string($name) || $name === '') {
            return null;
        }

        $nameSegments = explode('.', $name);
        $resolvedName = $nameSegments[0];

        if ($resolvedName === '') {
            return null;
        }

        foreach (array_slice($nameSegments, 1) as $seg) {
            $resolvedName .= "[{$seg}]";
        }

        return $resolvedName;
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
