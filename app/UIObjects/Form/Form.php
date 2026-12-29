<?php

/**
 * Class Form
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Form;

use App\UIObjects\Concerns\BuildsHtmlElements;
use App\UIObjects\Contracts\NormalizesValue;
use Exception;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Arr;
use Spatie\Html\Elements\Element as HtmlElement;
use UnexpectedValueException;
use Xpressengine\UIObject\AbstractUIObject as LegacyAbstractUIObject;
use Xpressengine\UIObject\Constructs\AbstractUIObject as BaseUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class Form
 *
 * 여러 Form UIObject를 section 단위로 조합해 하나의 form 또는 wrapper HTML로 렌더링한다.
 *
 * - fields/inputs 정의를 개별 Form UIObject 생성으로 위임한다.
 * - section 정보에 따라 panel/fieldset wrapper와 필드 배치를 구성한다.
 * - 실제 입력 컴포넌트의 세부 HTML과 값 표현 규칙은 각 하위 Form UIObject가 담당한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Form extends LegacyAbstractUIObject
{
    use BuildsHtmlElements;

    /**
     * field 정의에서 하위 Form UIObject 타입을 지정할 때 사용하는 내부 key다.
     */
    private const string FIELD_TYPE_KEY = '_type';

    /**
     * field 또는 section 정의에서 섹션 배치 정보를 전달할 때 사용하는 내부 key다.
     */
    private const string FIELD_SECTION_KEY = '_section';

    /**
     * fieldset 스타일의 root/section wrapper를 식별하는 내부 style 값이다.
     */
    private const string ROOT_STYLE_FIELDSET = 'fieldset';

    /**
     * 별도 지정이 없을 때 사용하는 기본 root/section wrapper style 값이다.
     */
    private const string ROOT_STYLE_PANEL = 'panel';

    /**
     * UIObject 레지스트리에서 Form 구현체를 식별하는 공개 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@form';

    /**
     * 렌더링 중 수집한 섹션별 필드 HTML 조각을 보관한다.
     *
     * @var array<string, array{
     *     name: string|null,
     *     class: string,
     *     fields: array<int, string>
     * }>
     */
    protected array $sections = [];

    /**
     * field name 기준으로 생성한 하위 Form UIObject 인스턴스를 보관한다.
     *
     * @var array<string, BaseUIObject>
     */
    protected array $fieldUiObjects = [];

    /**
     * 원본 인자를 저장하고, 렌더 전에 필요한 하위 field UIObject 인스턴스를 미리 준비한다.
     *
     * render 시점에는 기존처럼 원본 `value` payload를 그대로 유지하고,
     * 정규화 값은 `toNormalizeValues()`를 명시적으로 호출할 때만 계산해 사용한다.
     *
     * @param array<string, mixed> $args
     *
     * @throws BindingResolutionException
     */
    public function __construct(
        private readonly UIObjectHandler $uiObjectHandler,
        array $args = [],
    ) {
        parent::__construct($args);

        $this->fieldUiObjects = $this->initializeFieldUiObjects($this->resolveFormValues());
    }

    /**
     * 전달된 인자로 Form UIObject 인스턴스를 생성한다.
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

        // 등록된 UIObject id가 Form 구현체가 아닌 클래스로 해석되면 섹션 렌더링 계약을 지킬 수 없다.
        if (! $uiObject instanceof self) {
            throw new UnexpectedUIObjectException(
                expectedClass: self::class,
                uiObjectId: self::$id,
            );
        }

        return $uiObject;
    }

    /**
     * 전달받은 form 인자와 필드 정의를 해석해 최종 HTML 문자열을 반환한다.
     *
     * 개별 필드 렌더링은 하위 Form UIObject에 위임하고,
     * 이 메서드는 최상위 wrapper와 section 배치만 조합한다.
     *
     * @throws Exception
     */
    public function render(): string
    {
        $this->sections = [];
        /** @var array<string, mixed> $args */
        $args = $this->arguments;
        $values = $this->resolveFormValues();

        // action 유무와 style(type)에 따라 최상위 wrapper 형식이 달라진다.
        $rootElement = $this->buildRootElement();

        // Form 인자의 키를 형식별로 분기해 루트 속성/클래스/필드 생성으로 정규화한다.
        // value는 렌더 대상이 아닌 정규화 payload이므로 기본 처리만 건너뛴다.
        foreach ($args as $key => $arg) {
            switch ($key) {
                case 'class':
                    $rootElement = $rootElement->addClass($arg);

                    break;

                case 'inputs':
                case 'fields':
                    $this->collectSectionFields($arg, $values);

                    break;

                case 'value':
                    break;

                default:
                    $rootElement = $rootElement->attribute($key, $arg);

                    break;
            }
        }

        $rootElement = $this->appendCollectedSections(
            rootElement: $rootElement,
            style: $this->resolveRootStyle(),
        );

        $this->template = $this->renderHtmlElement(
            $rootElement,
        );

        return parent::render();
    }

    /**
     * Form 인자에서 현재 value payload를 읽고, 값이 없으면 빈 배열을 기본값으로 사용한다.
     *
     * @return array<string, mixed>
     */
    /**
     * 생성된 하위 Form UIObject가 정규화 계약을 제공하면 value payload에 반영한다.
     *
     * 인자를 생략하면 현재 Form 인자에 들어 있는 기본 value payload를 기준으로 정규화한다.
     *
     * @param array<string, mixed>|null $values
     *
     * @return array<string, mixed>
     */
    public function toNormalizeValues(?array $values = null): array
    {
        $fields = $values === null ? $this->fieldUiObjects : $this->initializeFieldUiObjects($values);
        $normalizedValues = $values ?? $this->resolveFormValues();

        foreach ($fields as $fieldName => $fieldUiObject) {
            if (! $fieldUiObject instanceof NormalizesValue) {
                continue;
            }

            $normalizedValue = $fieldUiObject->toNormalizeValue();

            Arr::set(
                array: $normalizedValues,
                key: $this->resolveFieldValueKey($fieldName),
                value: $normalizedValue,
            );
        }

        return $normalizedValues;
    }

    /**
     * Form 인자에서 현재 value payload를 읽고, 값이 없으면 빈 배열을 기본값으로 사용한다.
     *
     * @return array<string, mixed>
     */
    private function resolveFormValues(): array
    {
        return Arr::get($this->arguments, key: 'value', default: []) ?? [];
    }

    /**
     * 렌더 전에 field schema를 순회하며 하위 field UIObject 인스턴스를 미리 생성한다.
     *
     * @throws BindingResolutionException
     */
    private function initializeFieldUiObjects(array $values): array
    {
        $fields = [];

        // 하위 스키마가 두 키(inputs/fields) 중 하나로 넘어와도 동일 처리 경로를 보장해
        // 필드 UIObject 수집 로직을 중복 없이 통합한다.
        foreach ([
            'inputs',
            'fields',
        ] as $fieldDefinitionKey) {
            $fieldDefinitions = Arr::get($this->arguments, $fieldDefinitionKey);

            if (! is_array($fieldDefinitions)) {
                continue;
            }

            $this->collectFieldUiObjects($fieldDefinitions, $values, $fields);
        }

        return $fields;
    }

    /**
     * 입력 정의를 순회하며 하위 field UIObject 인스턴스를 생성해 캐시에 보관한다.
     *
     * @param array<int, array<string, mixed>>|array<string, array<string, mixed>> $inputs
     * @param array<string, mixed> $values
     *
     * @throws BindingResolutionException
     */
    private function collectFieldUiObjects(array $inputs, array $values, array &$fields): void
    {
        foreach ($inputs as $name => $arg) {
            if (isset($arg['fields']) && ! isset($arg[self::FIELD_TYPE_KEY])) {
                if (is_array($arg['fields'])) {
                    $this->collectFieldUiObjects($arg['fields'], $values, $fields);
                }

                continue;
            }

            if (! is_string($name)) {
                $name = Arr::get($arg, 'name', $name);
            }

            if (! is_string($name)) {
                continue;
            }

            ['type' => $type, 'arg' => $preparedArg] = $this->prepareFieldUiObjectArguments(
                $name,
                $arg,
                $values,
            );

            $fields[$name] = $this->makeFieldUiObject($type, $preparedArg);
        }
    }

    /**
     * fields/inputs 정의를 순회하며 섹션별 필드 HTML 조각을 수집한다.
     *
     * @param array<int, array<string, mixed>>|array<string, array<string, mixed>> $inputs 입력 필드 정의
     * @param array<string, mixed> $values 현재 입력값 목록
     * @param array<string, mixed> $globals 상위 section 등 전역 인자
     *
     * @throws Exception
     */
    private function collectSectionFields(array $inputs, array $values, array $globals = []): void
    {
        // 순차 배열이거나 section 묶음처럼 보이는 구조면 section 내부 fields를 재귀 탐색한다.
        if ($this->isSectionGroupDefinition($inputs)) {
            $this->collectFieldsFromSectionGroups($inputs, $values, $globals);

            return;
        }

        foreach ($inputs as $name => $arg) {
            if (isset($arg['fields']) && ! isset($arg[self::FIELD_TYPE_KEY])) {
                if (! is_array($arg['fields'])) {
                    continue;
                }

                $sectionGlobals = $globals;
                $sectionGlobals[self::FIELD_SECTION_KEY] = Arr::get($arg, 'section');
                $this->collectSectionFields($arg['fields'], $values, $sectionGlobals);

                continue;
            }

            if (! is_string($name)) {
                $name = Arr::get($arg, 'name', $name);
            }

            if (! is_string($name)) {
                continue;
            }

            $this->collectField(
                $name,
                $arg,
                $values,
                $globals,
            );
        }
    }

    /**
     * 순차 배열 형태의 section 묶음을 순회하며 내부 필드 정의를 다시 수집한다.
     *
     * @param array<int, array<string, mixed>> $sectionItems
     * @param array<string, mixed> $values
     * @param array<string, mixed> $globals
     *
     * @throws Exception
     */
    private function collectFieldsFromSectionGroups(array $sectionItems, array $values, array $globals): void
    {
        foreach ($sectionItems as $sectionItem) {
            $globals[self::FIELD_SECTION_KEY] = Arr::get($sectionItem, 'section');
            $fields = Arr::get($sectionItem, 'fields', []);

            if (! is_array($fields)) {
                continue;
            }

            $this->collectSectionFields(
                $fields,
                $values,
                $globals,
            );
        }
    }

    /**
     * 단일 field 정의를 실제 Form UIObject 입력 HTML 조각으로 변환해 섹션에 추가한다.
     *
     * @param array<string, mixed> $arg
     * @param array<string, mixed> $values
     * @param array<string, mixed> $globals
     *
     * @throws Exception
     */
    private function collectField(
        string $name,
        array $arg,
        array $values,
        array $globals,
    ): void {
        // field 정의를 하위 Form UIObject 생성에 필요한 name/type/arg 형태로 정규화한다.
        ['name' => $resolvedName, 'type' => $type, 'arg' => $preparedArg] = $this->prepareFieldUiObjectArguments(
            $name,
            $arg,
            $values,
        );

        if ($type === '') {
            throw new UnexpectedValueException(
                message: 'Field schema "_type" must be a non-empty string.',
            );
        }

        $fieldUiObject = $this->fieldUiObjects[$name] ?? $this->makeFieldUiObject(
            $type,
            $preparedArg,
        );

        $this->fieldUiObjects[$name] = $fieldUiObject;

        $fieldInputHtml = $fieldUiObject->toHtml();

        $field = $this->wrapFieldInput(
            $resolvedName,
            $fieldInputHtml,
        );

        // field 자체 section 정의가 있으면 우선하고, 없으면 상위 section 문맥을 이어받는다.
        $sectionClassName = $this->resolveSectionClassName(
            Arr::get(
                array: $arg,
                key: self::FIELD_SECTION_KEY,
                default: Arr::get($globals, self::FIELD_SECTION_KEY),
            ),
        );

        $this->sections[$sectionClassName]['fields'][] = $field;
    }

    /**
     * 개별 입력 UIObject 결과를 grid column wrapper HTML로 감싼다.
     *
     * field name 기반 class를 부여해 설정 화면에서 항목별 스타일 조정 지점을 남긴다.
     *
     * @param string $name 입력 필드 이름
     * @param mixed $input 렌더링된 입력 UIObject 결과
     */
    private function wrapFieldInput(string $name, mixed $input): string
    {
        $classname = 'form-col-'.str_replace([
            ' ',
            '.',
        ], '-', $name);

        $fieldWrapperElement = $this->htmlElement(
            tag: 'div',
            attributes: ['class' => [
                'col-md-12',
                $classname,
            ]],
            children: [(string) $input],
        );

        return $this->renderHtmlElement(
            $fieldWrapperElement,
        );
    }

    /**
     * field 정의에서 하위 UIObject 생성에 필요한 이름, 타입, 정규화된 인자를 준비한다.
     *
     * @param array<string, mixed> $arg
     * @param array<string, mixed> $values
     *
     * @return array{
     *     name: string,
     *     type: string,
     *     arg: array<string, mixed>
     * }
     */
    private function prepareFieldUiObjectArguments(string $name, array $arg, array $values): array
    {
        // field 정의의 name 바인딩 규칙을 적용해 resolved name/value를 먼저 정규화한다.
        ['name' => $resolvedName, 'value' => $resolvedValue] = $this->resolveFieldBinding(
            $name,
            $arg,
            $values,
        );

        $preparedArg = $arg;
        $preparedArg['name'] = $resolvedName;

        $type = Arr::get($preparedArg, key: self::FIELD_TYPE_KEY, default: 'text');
        unset($preparedArg[self::FIELD_TYPE_KEY]);

        // `_type` 없이는 하위 Form UIObject alias를 해석할 수 없다.
        if (! is_string($type) || $type === '') {
            throw new UnexpectedValueException(
                message: 'Field schema "_type" must be a non-empty string.',
            );
        }

        Arr::set($preparedArg, 'value', $resolvedValue);

        return [
            'name' => $resolvedName,
            'type' => $type,
            'arg' => $preparedArg,
        ];
    }

    /**
     * 배열형 field name과 기본값 규칙을 반영해 실제 입력 name과 value를 정규화한다.
     *
     * @param array<string, mixed> $arg
     * @param array<string, mixed> $values
     *
     * @return array{
     *     name: string,
     *     value: mixed
     * }
     */
    private function resolveFieldBinding(string $name, array $arg, array $values): array
    {
        $resolvedValue = $this->resolveBoundValue($name, $values);
        $resolvedName = $this->normalizeFieldName($name);

        // 외부 value가 없을 때만 field 정의의 기본값을 적용한다.
        if (! isset($resolvedValue) && isset($arg['value'])) {
            $resolvedValue = $arg['value'];
        }

        return [
            'name' => $resolvedName,
            'value' => $resolvedValue,
        ];
    }

    /**
     * 배열형 field name 규칙을 반영해 values에서 실제 입력값을 조회한다.
     *
     * @param array<string, mixed> $values
     */
    private function resolveBoundValue(string $name, array $values): mixed
    {
        return Arr::get($values, $this->resolveFieldValueKey($name));
    }

    /**
     * 배열형 field name이면 인덱스를 제거한 실제 입력 name으로 정규화한다.
     */
    private function normalizeFieldName(string $name): string
    {
        // `field[0]` 같은 배열형 field name에서 base name과 인덱스 구간을 분리한다.
        preg_match('/^([^[]+)\[(\d+)]$/', $name, $matches);

        if (blank($matches)) {
            return $name;
        }

        return $matches[1].'[]';
    }

    /**
     * 배열형 field name을 values payload에서 조회/저장 가능한 dot key로 변환한다.
     */
    private function resolveFieldValueKey(string $name): string
    {
        return trim(str_replace([
            '[',
            ']',
        ], [
            '.',
            '',
        ], $name), '.');
    }

    /**
     * field schema의 `_type`과 인자를 사용해 실제 하위 Form UIObject 인스턴스를 생성한다.
     *
     * @param array<string, mixed> $arg
     *
     * @throws BindingResolutionException
     */
    private function makeFieldUiObject(string $type, array $arg): BaseUIObject
    {
        return $this->uiObjectHandler->create(
            $this->resolveFieldUiObjectAlias($type),
            $arg,
        );
    }

    /**
     * field schema의 `_type` 값을 Form UIObject alias 규칙으로 변환한다.
     */
    private function resolveFieldUiObjectAlias(string $type): string
    {
        return 'form'.ucfirst($type);
    }

    /**
     * 입력 정의가 section 목록인지, field name 기반 map인지 구분한다.
     *
     * 예:
     * - `[['section' => ..., 'fields' => [...]], ...]` 형태면 section 목록으로 본다.
     * - `['title' => [...], 'content' => [...]]` 형태면 개별 field 정의 map으로 처리한다.
     *
     * 즉, key가 `0, 1, 2...`처럼 연속된 정수이면 section 그룹으로 해석하고,
     * 그 외의 경우에는 field name을 key로 갖는 입력 정의로 처리한다.
     */
    private function isSectionGroupDefinitionList(array $inputs): bool
    {
        return filled($inputs) && array_is_list($inputs);
    }

    /**
     * section 묶음 여부를 유연하게 판별한다.
     *
     * - 기본적으로는 연속 정수 key 형태(`isSectionGroupDefinitionList`)를 우선한다.
     * - 섹션 정의가 완전한 형식이 아닌 경우에도 각 항목에 `fields`/`section` 정보가
     *   존재하면 section 묶음으로 간주한다.
     * - 필드명 map(`['title' => [...]]`)는 section 배열이 아니므로 false.
     */
    private function isSectionGroupDefinition(array $inputs): bool
    {
        if ($inputs === []) {
            return false;
        }

        $isList = $this->isSectionGroupDefinitionList($inputs);

        foreach ($inputs as $item) {
            if (! is_array($item) || isset($item[self::FIELD_TYPE_KEY]) || ($isList && isset($item['name']))) {
                return false;
            }

            if ($item === []) {
                continue;
            }

            if (! array_key_exists('fields', $item) && ! array_key_exists('section', $item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 섹션 정보를 정규화하고 같은 섹션에 필드가 누적되도록 내부 상태를 준비한다.
     *
     * @param array<string, mixed>|string|null $sectionInfo section 속성 또는 축약 문자열
     */
    private function resolveSectionClassName(array|string|null $sectionInfo): string
    {
        $sectionName = null;
        $classname = 'default';

        // 문자열 section은 제목과 class suffix를 동시에 의미하는 축약 형식으로 본다.
        if (is_string($sectionInfo)) {
            $sectionName = $sectionInfo;
            $classname = 'form-section-'.str_replace([
                ' ',
                '.',
            ], '-', $sectionName);
        } elseif (is_array($sectionInfo)) {
            $sectionName = Arr::get($sectionInfo, key: 'title');
            $classname = Arr::get($sectionInfo, key: 'class');

            if (! is_string($classname) && is_string($sectionName)) {
                $classname = 'form-section-'.str_replace([
                    ' ',
                    '.',
                ], '-', $sectionName);
            }
        }

        // 같은 section class로 들어온 필드는 하나의 wrapper 아래에 누적한다.
        if (! isset($this->sections[$classname])) {
            $this->sections[$classname] = [
                'name' => $sectionName,
                'class' => $classname,
                'fields' => [],
            ];
        }

        return $classname;
    }

    /**
     * action/type 인자에 맞는 최상위 form wrapper element를 생성한다.
     *
     * action이 없으면 설정 화면처럼 wrapper div만 만들고,
     * action이 있으면 실제 제출 가능한 form 태그를 만든다.
     */
    private function buildRootElement(): HtmlElement
    {
        // style(type) 값은 section wrapper와 최상위 wrapper 모양을 함께 결정한다.
        $resolvedRootStyle = $this->resolveRootStyle();

        if (Arr::get($this->arguments, key: 'action') !== null) {
            return $this->htmlElement(tag: 'form', attributes: [
                'method' => 'POST',
                'enctype' => 'multipart/form-data',
            ]);
        }

        if ($resolvedRootStyle === self::ROOT_STYLE_FIELDSET) {
            return $this->htmlElement('div');
        }

        return $this->htmlElement('div', [
            'class' => 'panel-group',
        ]);
    }

    /**
     * form wrapper와 section wrapper가 공통으로 참조하는 style(type) 값을 해석한다.
     */
    private function resolveRootStyle(): string
    {
        return (string) Arr::get(
            $this->arguments,
            key: 'type',
            default: self::ROOT_STYLE_PANEL,
        );
    }

    /**
     * 수집된 섹션 HTML을 immutable form element에 순서대로 추가한다.
     */
    private function appendCollectedSections(HtmlElement $rootElement, string $style): HtmlElement
    {
        foreach ($this->sections as $section) {
            $rootElement = $rootElement->addChild(
                $this->buildSectionWrapper($section, $style),
            );
        }

        return $rootElement;
    }

    /**
     * panel/fieldset 스타일에 맞는 섹션 wrapper element를 만든다.
     *
     * 같은 section 데이터라도 style에 따라 제목 위치와 wrapper 태그가 달라진다.
     */
    private function buildSectionWrapper(array $sectionInfo, string $style): HtmlElement
    {
        $sectionName = $sectionInfo['name'];
        $classname = $sectionInfo['class'];

        $section = $this->htmlElement(
            tag: 'div',
            attributes: ['class' => 'row'],
            children: $sectionInfo['fields'],
        );

        if ($style === self::ROOT_STYLE_FIELDSET) {
            return $this->buildFieldsetSectionWrapper(
                section: $section,
                sectionName: $sectionName,
                classname: $classname,
            );
        }

        return $this->buildPanelSectionWrapper(
            section: $section,
            sectionName: $sectionName,
            classname: $classname,
        );
    }

    /**
     * fieldset 스타일에 맞는 섹션 wrapper element를 만든다.
     */
    private function buildFieldsetSectionWrapper(
        HtmlElement $section,
        ?string $sectionName,
        string $classname,
    ): HtmlElement {
        $children = [$section];

        if ($sectionName) {
            // fieldset 스타일에서는 section 제목을 legend로 올려 의미 구조를 유지한다.
            array_unshift(
                $children,
                $this->htmlElement('legend', [], [$sectionName]),
            );
        }

        return $this->htmlElement(
            tag: 'fieldset',
            attributes: ['class' => $classname],
            children: $children,
        );
    }

    /**
     * panel 스타일에 맞는 섹션 wrapper element를 만든다.
     */
    private function buildPanelSectionWrapper(
        HtmlElement $section,
        ?string $sectionName,
        string $classname,
    ): HtmlElement {
        $children = [
            $this->htmlElement(
                tag: 'div',
                attributes: ['class' => 'panel-body'],
                children: [$section],
            ),
        ];

        if ($sectionName) {
            // panel 스타일에서는 section 제목을 heading 영역으로 분리해 wrapper 구조를 유지한다.
            array_unshift(
                $children,
                $this->htmlElement('div', ['class' => 'panel-heading'], [
                    $this->htmlElement('div', ['class' => 'pull-left'], [
                        $this->htmlElement('h3', [], [$sectionName]),
                    ]),
                ]),
            );
        }

        return $this->htmlElement(
            tag: 'div',
            attributes: ['class' => [
                'panel',
                $classname,
            ]],
            children: $children,
        );
    }
}
