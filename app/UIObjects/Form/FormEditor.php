<?php

/**
 * Class FormEditor
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 *  @noinspection PhpUnused
 */

namespace App\UIObjects\Form;

use App\UIObjects\Concerns\BuildsHtmlElements;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Spatie\Html\Elements\Element;
use Spatie\Html\Exceptions\InvalidHtml;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class FormEditor
 *
 * Form editor 입력을 렌더링한다.
 *
 * - args를 정리해 editor() 헬퍼에 전달할 인자를 구성한다.
 * - label/description과 editor HTML을 동일한 form-group 구조로 조립해 렌더링한다.
 * - 에디터 생성 외부 로직은 작성하지 않는다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormEditor extends AbstractUIObject
{
    use BuildsHtmlElements;

    /**
     * UIObject 레지스트리에서 FormEditor 구현체를 식별하는 공개 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@formEditor';

    /**
     * label 텍스트.
     *
     * @var mixed
     */
    private mixed $label = null;

    /**
     * description 텍스트.
     *
     * @var mixed
     */
    private mixed $description = null;

    /**
     * input/label 공유 id.
     */
    private mixed $inputId = null;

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
     * 전달된 인자로 FormEditor UIObject 인스턴스를 생성한다.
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
     * editor 입력 HTML을 만들고 wrapper를 조립해 렌더링 문자열을 반환한다.
     */
    public function render(): string
    {
        $box = $this->createBox();
        $label = $this->createLabel();
        $editor = $this->createEditor();
        $description = $this->createDescription();

        $this->template = $this->renderHtmlElement(
            $box->children([
                $label,
                $editor,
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
        $this->arguments = $args;
        $this->label = Arr::get($args, key: 'label');
        $this->description = Arr::get($args, key: 'description');
        $this->inputId = Arr::get($args, key: 'id');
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
     * editor 입력 영역을 만든다.
     */
    private function createEditor(): Element
    {
        $slot = $this->makeSlot($this->arguments);

        $editor = $this->htmlElement('div', [
            'class' => 'xe-form-editor',
        ]);

        return $this->setElementContent($editor, $slot);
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
     * editor 헬퍼를 호출해 결과 HTML을 slot 값으로 만든다.
     */
    private function makeSlot(array $arguments): HtmlString
    {
        return new HtmlString(
            $this->makeEditor($arguments),
        );
    }

    /**
     * editor 헬퍼 호출 인자를 정리해 실제 에디터 HTML을 생성한다.
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    private function makeEditor(array $arguments): string
    {
        return (string) editor(
            Arr::get($arguments, key: 'instanceId'),
            $this->onlyEditorArguments($arguments),
            targetId: Arr::get($arguments, 'targetId') ?: null,
            coverId: Arr::get($arguments, 'coverId') ?: null,
        );
    }

    /**
     * editor 헬퍼에 전달할 인자만 정리한다.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function onlyEditorArguments(array $arguments): array
    {
        $editorArguments = Arr::only($arguments, [
            'contentDomName',
            'name',
            'contentDomId',
            'id',
            'content',
            'cover',
            'value',
        ]);

        $contentDomId = Arr::get($arguments, 'contentDomId');
        $content = Arr::get($arguments, 'content');
        $contentDomName = Arr::get($arguments, 'contentDomName');

        $editorArguments['contentDomId'] = $contentDomId ?: Arr::get($arguments, 'id');
        $editorArguments['content'] = $content ?: Arr::get($arguments, 'value');
        $editorArguments['contentDomName'] = $contentDomName ?: Arr::get($arguments, 'name');

        return $editorArguments;
    }

    /**
     * HTML 조각 렌더링이 불가능하면 plain text로 안전하게 폴백한다.
     */
    private function setElementContent(Element $element, string|HtmlString $content): Element
    {
        try {
            return $element->html((string) $content);
        } catch (InvalidHtml) {
            return $element->text((string) $content);
        }
    }
}
