<?php

/**
 * Class FormScriptEditor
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
use Throwable;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class FormScriptEditor
 *
 * script editor 입력과 전용 자산 로딩을 담당하는 Form UIObject다.
 *
 * - Monaco editor 자산을 로드한다.
 * - 전달받은 args를 뷰에 전달한다.
 * - 스크립트 내용 저장이나 validation 처리는 담당하지 않는다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormScriptEditor extends AbstractUIObject
{
    /**
     * UIObject 레지스트리에서 FormScriptEditor 구현체를 식별하는 component id다.
     */
    protected static string $id = 'uiobject/xpressengine@formScriptEditor';

    /**
     * 렌더링에 사용할 view name이다.
     */
    protected string $view = 'uiobjects.form.formScriptEditor';

    /**
     * 렌더링에 전달할 원본 인자다.
     *
     * @var array<string, mixed>
     */
    private array $viewData = [];

    /**
     * Monaco editor 로딩에 사용하는 JS 파일 목록이다.
     *
     * @var string[]
     */
    private array $jsFiles = [
        'https://cdnjs.cloudflare.com/ajax/libs/require.js/2.3.6/require.min.js',
        'assets/vendor/monaco-editor/min/vs/loader.js',
    ];

    /**
     * Monaco editor 로딩에 사용하는 CSS 파일 목록이다.
     *
     * @var string[]
     */
    private array $cssFiles = [
        'assets/vendor/monaco-editor/min/vs/editor/editor.main.css',
    ];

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
     * 전달된 인자로 FormScriptEditor UIObject 인스턴스를 생성한다.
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
     * script editor 자산을 로드하고 view를 렌더링한다.
     *
     * @throws Throwable
     */
    public function render(): string
    {
        $this->loadAssets();

        $this->template = view($this->view, $this->viewData)->render();

        return parent::render();
    }

    /**
     * 원본 인자에서 렌더링에 필요한 상태를 초기화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $this->viewData = [
            'args' => $args,
        ];
    }

    /**
     * script editor UI가 동작하는 데 필요한 JS/CSS 자산을 로드한다.
     */
    private function loadAssets(): void
    {
        if (request()->ajax()) {
            XeFrontend::js($this->jsFiles)->loadAsync();
            XeFrontend::css($this->cssFiles)->loadAsync();

            return;
        }

        XeFrontend::js($this->jsFiles)->appendTo(location: 'head')->load();
        XeFrontend::css($this->cssFiles)->load();
    }
}
