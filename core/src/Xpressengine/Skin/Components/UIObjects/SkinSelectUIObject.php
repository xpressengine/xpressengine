<?php

/**
 * Class SkinSelectUIObject
 *
 * @category    UIObjects
 * @package     Xpressengine\Skin\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Components\UIObjects;

use Illuminate\Contracts\Container\BindingResolutionException;
use Spatie\Html\Elements\Element;
use Spatie\Html\Elements\Option;
use Spatie\Html\Elements\Select;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\UIObject\AbstractUIObject;

/**
 * Class SkinSelectUIObject
 *
 * Skin selector UIObject다.
 *
 * @category    UIObjects
 * @package     Xpressengine\Skin\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinSelectUIObject extends AbstractUIObject
{
    /**
     * Component id.
     */
    protected static string $id = 'uiobject/xpressengine@skinSelect';

    /**
     * UIObject 인자와 스킨 조회 의존성을 함께 초기화한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(
        private readonly SkinHandler $skinHandler,
        private readonly SkinEntityFactory $skinEntityFactory,
        array $args = [],
    ) {
        parent::__construct($args);
    }

    /**
     * target의 skin 목록을 option 문자열로 렌더링한다.
     *
     * @throws BindingResolutionException
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function render()
    {
        $selectElement = $this->buildSelectElement(
            $this->skinOptions(),
            $this->resolveSelectedValue(),
        );

        $this->template = $this->buildTemplate(
            $selectElement,
        );

        return parent::render();
    }

    /**
     * target에 등록된 skin 목록을 option value/text 맵으로 변환한다.
     *
     * @return array<string, string>
     *
     * @throws BindingResolutionException
     */
    private function skinOptions(): array
    {
        $target = $this->resolveTargetForSkinLookup();

        if ($target === null) {
            return [];
        }

        $skinClasses = $this->skinHandler->getClassList($target);
        $skins = $this->skinEntityFactory->makeMany($skinClasses);
        $options = [];

        foreach ($skins as $skin) {
            $options[$skin->getId()] = $skin->getTitle();
        }

        return $options;
    }

    /**
     * select element와 option 목록을 구성한다.
     *
     * @param array<string, string> $options
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    private function buildSelectElement(array $options, mixed $selectedValue): Select
    {
        $selectElement = Select::create()->addClass(
            'form-control',
        );

        $selectElement = $this->applySelectAttributes(
            $selectElement,
        );

        // option 정의와 selected/value 판정을 한 경계에서 묶어 select child 순서를 고정한다.
        foreach ($options as $value => $text) {
            $selectElement = $selectElement->addChild(
                $this->makeOptionElement(
                    (string) $value,
                    (string) $text,
                    $selectedValue,
                ),
            );
        }

        return $selectElement;
    }

    /**
     * arguments의 class/name/id를 select 속성으로 반영한다.
     */
    private function applySelectAttributes(Select $select): Select
    {
        $class = $this->getClassArgument();

        if ($class !== null) {
            $select = $select->addClass($class);
        }

        $name = $this->getNameArgument();

        if ($name !== null) {
            $select = $select->attribute(
                attribute: 'name',
                value: $this->normalizeName($name),
            );
        }

        $id = $this->getIdArgument();

        if ($id !== null) {
            $select = $select->id($id);
        }

        return $select;
    }

    /**
     * 개별 option element를 생성하고 선택 상태를 계산한다.
     */
    private function makeOptionElement(string $value, string $text, mixed $selectedValue): Option
    {
        return Option::create()
            ->value($value)
            ->text($text)
            ->selectedIf(
                $this->isSelectedOption($value, $selectedValue),
            );
    }

    /**
     * selected/value 인자 기준으로 option 선택 여부를 계산한다.
     */
    private function isSelectedOption(string $value, mixed $selectedValue): bool
    {
        if ($selectedValue === null) {
            return $this->isOptionMarkedSelectedArgument($value);
        }

        return in_array($value, (array) $selectedValue, strict: true);
    }

    /**
     * form-group 템플릿 전체를 조립해 HTML 문자열로 반환한다.
     */
    private function buildTemplate(Select $select): string
    {
        return Element::withTag('div')
            ->addClass('form-group')
            ->children([
                $this->labelElement(),
                $select,
                $this->descriptionElement(),
            ])
            ->render()
            ->toHtml();
    }

    /**
     * label 인자를 기반으로 label element를 생성한다.
     */
    private function labelElement(): Element
    {
        $label = $this->getLabelArgument();

        $labelElement = Element::withTag('label')
            ->text($label);

        if ($label === '') {
            return $labelElement->addClass('hidden');
        }

        return $labelElement;
    }

    /**
     * description 인자를 기반으로 help-block element를 생성한다.
     */
    private function descriptionElement(): Element
    {
        $description = $this->getDescriptionArgument();

        return Element::withTag('p')
            ->addClass('help-block')
            ->text($description);
    }

    /**
     * dot notation name을 HTML 배열 name 형식으로 정규화한다.
     */
    private function normalizeName(string $name): string
    {
        $nameSegments = explode('.', $name);
        $normalizedName = array_shift($nameSegments);

        foreach ($nameSegments as $nameSegment) {
            $normalizedName .= '['.$nameSegment.']';
        }

        return (string) $normalizedName;
    }

    /**
     * 렌더링 대상 target 값을 읽는다.
     */
    private function getTargetArgument(): mixed
    {
        return $this->argument('target');
    }

    /**
     * selected 우선, value 차순으로 선택값을 읽는다.
     */
    private function resolveSelectedValue(): mixed
    {
        $selectedValue = $this->getSelectedArgumentValue();

        if ($selectedValue === null) {
            $selectedValue = $this->getValueArgumentValue();
        }

        return $selectedValue;
    }

    /**
     * selected 값을 읽는다.
     */
    private function getSelectedArgumentValue(): mixed
    {
        return $this->argument('selected');
    }

    /**
     * value 값을 읽는다.
     */
    private function getValueArgumentValue(): mixed
    {
        return $this->argument('value');
    }

    /**
     * class 인자를 읽는다.
     */
    private function getClassArgument(): ?string
    {
        $class = $this->argument('class');

        return is_string($class) ? $class : null;
    }

    /**
     * name 인자를 읽는다.
     */
    private function getNameArgument(): ?string
    {
        $name = $this->argument('name');

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * id 인자를 읽는다.
     */
    private function getIdArgument(): ?string
    {
        $id = $this->argument('id');

        return is_string($id) ? $id : null;
    }

    /**
     * label 인자를 읽는다.
     */
    private function getLabelArgument(): string
    {
        return (string) $this->argument('label', '');
    }

    /**
     * description 인자를 읽는다.
     */
    private function getDescriptionArgument(): string
    {
        return (string) $this->argument('description', '');
    }

    /**
     * 특정 option의 selected 인자를 읽는다.
     *
     * [Security]
     * - dot notation path 조합 대신 원본 options 배열을 직접 조회해 key 해석 혼선을 줄인다.
     * - legacy 문자열 플래그(`selected`)는 유지하되, 허용값 화이트리스트로 truthy 오인식을 줄인다.
     */
    private function isOptionMarkedSelectedArgument(string $value): bool
    {
        $options = $this->getOptionsArgument();

        if (! is_array($options) || ! array_key_exists($value, $options)) {
            return false;
        }

        $option = $options[$value];

        if (! is_array($option)) {
            return false;
        }

        $selected = $option['selected'] ?? false;

        return in_array($selected, [true, 1, '1', 'true', 'selected'], strict: true);
    }

    /**
     * arguments 배열에서 경로 기반 값을 읽는다.
     */
    private function argument(string $path, mixed $default = null): mixed
    {
        return array_get($this->arguments, $path, $default);
    }

    /**
     * options 인자를 읽는다.
     */
    private function getOptionsArgument(): ?array
    {
        $options = $this->argument('options');

        return is_array($options) ? $options : null;
    }

    /**
     * 스킨 조회에 사용할 target 인자를 정규화한다.
     *
     * @return string|array<int, string>|null
     */
    private function resolveTargetForSkinLookup(): string|array|null
    {
        $target = $this->getTargetArgument();

        if (is_string($target)) {
            $normalizedTarget = trim($target);

            return $normalizedTarget !== '' ? $normalizedTarget : null;
        }

        if (! is_array($target)) {
            return null;
        }

        $normalizedTargets = [];

        foreach ($target as $targetItem) {
            if (! is_string($targetItem)) {
                continue;
            }

            $normalizedTargetItem = trim($targetItem);

            if ($normalizedTargetItem === '') {
                continue;
            }

            $normalizedTargets[] = $normalizedTargetItem;
        }

        return $normalizedTargets !== [] ? $normalizedTargets : null;
    }
}
