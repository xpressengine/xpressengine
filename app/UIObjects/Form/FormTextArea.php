<?php

/**
 * Class FormTextArea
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
 * Class FormTextArea
 *
 * textarea 입력과 label/description wrapper를 렌더링한다.
 *
 * - dot notation name을 HTML form 배열 표기법으로 변환한다.
 * - value 인자는 textarea body content로 배치한다.
 * - 입력값 저장이나 validation 처리는 담당하지 않는다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormTextArea extends AbstractUIObject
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
     * textarea/label이 공유하는 id.
     */
    private mixed $inputId = null;

    /**
     * textarea에 반영할 원본 인자.
     *
     * @var array<string, mixed>
     */
    private array $inputAttributes = [];

    /**
     * textarea body content.
     */
    private mixed $content = null;

    /**
     * The component id
     */
    protected static string $id = 'uiobject/xpressengine@formTextArea';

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
     * 전달된 인자로 FormTextArea UIObject 인스턴스를 생성한다.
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
     * textarea UIObject 인자를 HTML element에 반영해 렌더링 문자열을 반환한다.
     */
    public function render(): string
    {
        $box = $this->createBox();
        $label = $this->createLabel();
        $textarea = $this->createTextarea();
        $description = $this->createDescription();

        $this->template = $this->renderHtmlElement(
            $box->children([
                $label,
                $textarea,
                $description,
            ]),
        );

        return parent::render();
    }

    /**
     * textarea element를 만든다.
     */
    protected function createTextarea(): Element
    {
        $textarea = $this->htmlElement('textarea', [
            'rows' => '3',
            'type' => 'text',
            'class' => 'form-control',
        ]);

        $textarea = $this->applyTextareaAttributes(
            $textarea,
        );

        if ($this->content === null) {
            return $textarea;
        }

        return $this->setElementContent(
            $textarea,
            (string) $this->content,
        );
    }

    /**
     * HTML 조각 렌더링이 불가능하면 plain text로 안전하게 폴백한다.
     */
    protected function setElementContent(Element $element, string $content): Element
    {
        try {
            return $element->html($content);
        } catch (InvalidHtml) {
            return $element->text($content);
        }
    }

    /**
     * 원본 인자에서 렌더링에 필요한 상태를 초기화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $name = Arr::get($args, 'name');

        $this->name = is_string($name) ? $name : null;
        $this->label = Arr::get($args, key: 'label');
        $this->description = Arr::get($args, key: 'description');
        $this->inputId = Arr::get($args, key: 'id');
        $this->content = Arr::get($args, key: 'value');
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
     * 원본 textarea attribute를 HTML element에 반영한다.
     */
    private function applyTextareaAttributes(Element $textarea): Element
    {
        // label/description/value는 출력 속성에서 제외하고, name/id 및 일반 속성만 textarea 태그로 반영한다.
        foreach ($this->inputAttributes as $key => $arg) {
            switch ($key) {
                case 'class':
                    $textarea = $textarea->addClass($arg);

                    break;

                case 'label':
                case 'description':
                case 'value':
                    break;

                case 'name':
                    $resolvedName = $this->resolveInputName(
                        $arg,
                    );

                    if ($resolvedName !== '') {
                        $textarea = $textarea->attribute($key, $resolvedName);
                    }

                    break;

                case 'id':
                default:
                    if ($arg === true) {
                        $arg = '';
                    }

                    $textarea = $textarea->attribute($key, $arg);

                    break;
            }
        }

        $name = $this->resolveInputName(
            $this->name,
        );

        if ($name !== '') {
            $textarea = $textarea->attribute('name', $name);
        }

        return $textarea;
    }

    /**
     * dot notation name을 HTML form 배열 표기법으로 변환한다.
     *
     * @noinspection DuplicatedCode
     */
    private function resolveInputName(mixed $name): string
    {
        if (! is_string($name) || $name === '') {
            return '';
        }

        $nameSegments = explode('.', $name);
        $resolvedName = array_shift($nameSegments);

        foreach ($nameSegments as $seg) {
            $resolvedName .= "[{$seg}]";
        }

        return $resolvedName;
    }
}
