<?php

/**
 * Class FormText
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
 * Class FormText
 *
 * 단일 행 text input과 label/description wrapper를 렌더링한다.
 *
 * - dot notation name을 HTML form 배열 표기법으로 변환한다.
 * - label, id, value, class 같은 공통 form 인자를 input element에 반영한다.
 * - 입력값 저장이나 validation 처리는 담당하지 않는다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormText extends AbstractUIObject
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
     * 렌더링에 사용할 input attribute 원본이다.
     *
     * @var array<string, mixed>
     */
    private array $inputAttributes = [];

    /**
     * UIObject 레지스트리에서 FormText 구현체를 식별하는 공개 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@formText';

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
     * 전달된 인자로 FormText UIObject 인스턴스를 생성한다.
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
     * text input UIObject 인자를 HTML element에 반영해 렌더링 문자열을 반환한다.
     */
    public function render(): string
    {
        $box = $this->createBox();
        $label = $this->createLabel();
        $input = $this->createInput();
        $description = $this->createDescription();

        $this->template = $this->renderHtmlElement(
            $box->children([
                $label,
                $input,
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
    protected function initializeProperties(array $args): void
    {
        $name = Arr::get($args, 'name');

        $this->name = is_string($name) ? $name : null;
        $this->label = Arr::get($args, key: 'label');
        $this->description = Arr::get($args, key: 'description');
        $this->inputId = Arr::get($args, key: 'id');
        $this->inputAttributes = $args;
    }

    /**
     * form-group wrapper를 만든다.
     */
    protected function createBox(): Element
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
    protected function createLabel(): Element|string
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

        $visibleLabel = $this->removeHtmlElementClass(
            $label,
            class: 'hidden',
        );

        return $this->setElementContent(
            $visibleLabel,
            (string) $this->label,
        );
    }

    /**
     * text input element를 만든다.
     */
    protected function createInput(): Element|string
    {
        $input = $this->htmlElement('input', [
            'type' => 'text',
            'class' => 'form-control',
        ]);

        return $this->applyInputAttributes($input);
    }

    /**
     * description element를 만든다.
     */
    protected function createDescription(): Element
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
     * 원본 input attribute를 HTML element에 반영한다.
     */
    private function applyInputAttributes(Element $input): Element
    {
        // 입력 속성의 특수 키는 별도 해석 후 반영하고, 그 외는 그대로 attribute로 전달한다.
        foreach ($this->inputAttributes as $key => $arg) {
            switch ($key) {
                case 'class':
                    $input = $input->addClass($arg);

                    break;

                case 'label':
                case 'description':
                    break;

                case 'name':
                    $resolvedName = $this->resolveInputName($arg);

                    if ($resolvedName !== '') {
                        $input = $input->attribute($key, $resolvedName);
                    }

                    break;

                case 'id':
                default:
                    if ($arg === true) {
                        $arg = '';
                    }

                    $input = $input->attribute($key, $arg);

                    break;
            }
        }

        $inputName = $this->resolveInputName(
            $this->name,
        );

        if ($inputName !== '') {
            $input = $input->attribute('name', $inputName);
        }

        return $input;
    }

    /**
     * dot notation name을 HTML form 배열 표기법으로 변환한다.
     *
     * @noinspection DuplicatedCode
     * @noinspection PhpSingleStatementWithBracesInspection
     */
    private function resolveInputName(mixed $name): string
    {
        if (! is_string($name) || $name === '') {
            return '';
        }

        $nameSegments = explode('.', $name);
        $resolvedName = array_shift($nameSegments);

        if ($resolvedName === '') {
            return '';
        }

        foreach ($nameSegments as $seg) {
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
