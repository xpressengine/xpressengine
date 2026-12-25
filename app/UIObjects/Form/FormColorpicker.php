<?php

/**
 * Class FormColorpicker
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
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Facades\View;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class FormColorpicker
 *
 * colorpicker 입력과 전용 자산 로딩을 담당하는 Form UIObject다.
 *
 * - bootstrap-colorpicker 자산을 로드한다.
 * - name 기반 selector를 생성해 뷰에 전달한다.
 * - 색상값 검증이나 저장 처리는 담당하지 않는다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormColorpicker extends AbstractUIObject
{
    /**
     * 입력 name.
     */
    private ?string $name = null;

    /**
     * 뷰에서 사용할 selector.
     */
    private string $selector = '';

    /**
     * UIObject 레지스트리에서 FormColorpicker 구현체를 식별하는 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@formColorpicker';

    /**
     * 렌더링에 사용할 view name이다.
     */
    protected string $view = 'uiobjects.form.formColorpicker';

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
     * 전달된 인자로 FormColorpicker UIObject 인스턴스를 생성한다.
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
     * color-picker 자산을 로드하고 selector를 뷰에 전달해 렌더링 문자열을 반환한다.
     *
     * - 렌더 전에 color-picker 번들 자산을 등록한다.
     * - name과 seq를 조합해 고유 selector를 생성한다.
     * - 색상값 검증이나 저장 처리는 담당하지 않는다.
     */
    public function render(): string
    {
        $this->loadAssets();

        $viewData = [
            'args' => $this->arguments,
            'selector' => $this->selector,
        ];

        $this->template = View::make($this->view, $viewData)->render();

        return parent::render();
    }

    /**
     * colorpicker UI가 동작하는 데 필요한 JS/CSS 자산을 로드한다.
     */
    protected function loadAssets(): void
    {
        XeFrontend::js('assets/vendor/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js')->load();
        XeFrontend::css('assets/vendor/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css')->load();
    }

    /**
     * 원본 인자에서 렌더링에 필요한 상태를 초기화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $name = array_get($args, key: 'name');

        $this->name = is_string($name) ? $name : null;
        $this->selector = $this->resolveSelector();
    }

    /**
     * name과 seq를 조합해 고유 selector를 만든다.
     */
    private function resolveSelector(): string
    {
        return ($this->name ?? '').$this->seq();
    }
}
