<?php

/**
 * Class LangTextArea
 *
 * @category    UIObjects
 * @package     App\UIObjects\Lang
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Lang;

use App\Facades\XeFrontend;
use App\UIObjects\Concerns\BuildsHtmlElements;
use Illuminate\Support\Arr;
use Xpressengine\UIObject\AbstractUIObject;

/**
 * Class LangTextArea
 *
 * 다국어 키 기반 textarea 언어 입력 위젯을 렌더링한다.
 *
 * - langEditorBox 자산을 로드한다.
 * - langKey/autocomplete 값을 정규화해 data-* 속성으로 바인딩한다.
 * - multiline 플래그를 고정 값으로 노출한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Lang
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LangTextArea extends AbstractUIObject
{
    use BuildsHtmlElements;

    /**
     * UIObject 식별자.
     */
    protected static string $id = 'uiobject/xpressengine@langTextArea';

    /**
     * data-name 값.
     */
    private string $name = '';

    /**
     * 언어 키 값.
     */
    private string $langKey = '';

    private ?string $lines;

    /**
     * 자동완성 설정.
     */
    private string $autocomplete = '';

    /**
     * 원본 args를 저장하고 렌더링 전 필요한 상태를 정규화한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        parent::__construct($args);
        $this->lines = isset($args['lines']) ? json_encode(
            $args['lines'],
            JSON_THROW_ON_ERROR,
        ) : null;

        $this->initializeProperties($args);
    }

    /**
     * textarea 언어 입력 컴포넌트 렌더링 문자열을 반환한다.
     */
    public function render(): string
    {
        $this->loadAssets();

        return $this->renderLanguageBox();
    }

    /**
     * 렌더링에 필요한 공통 상태를 정규화한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $this->name = $this->escapeAttributeValue(
            Arr::get($args, key: 'name'),
        );

        $langKey = Arr::get(
            $args,
            key: 'langKey',
            default: Arr::get($args, key: 'value'),
        );

        $this->langKey = $this->escapeAttributeValue(
            $langKey,
        );

        $this->autocomplete = $this->escapeAttributeValue(
            config('xe.lang.autocomplete'),
        );
    }

    /**
     * langEditorBox에서 사용하는 에셋을 등록한다.
     */
    private function loadAssets(): void
    {
        XeFrontend::js('/assets/vendor/jqueryui/jquery-ui.min.js')->appendTo(location: 'head')->load();
        XeFrontend::css('/assets/vendor/jqueryui/jquery-ui.min.css')->load();

        XeFrontend::js('/assets/core/lang/langEditorBox.bundle.js')->appendTo(location: 'head')->load();
        XeFrontend::css('/assets/core/lang/langEditorBox.css')->load();
    }

    /**
     * langEditorBox 마크업을 조립해 반환한다.
     */
    private function renderLanguageBox(): string
    {
        return $this->renderHtmlElement(
            $this->htmlElement(
                tag: 'div',
                attributes: [
                    'class' => 'lang-editor-box',
                    'data-name' => $this->name,
                    'data-lang-key' => $this->langKey,
                    'data-lines' => $this->lines,
                    'data-multiline' => 'true',
                    'data-autocomplete' => $this->autocomplete,
                ],
            ),
        );
    }

    /**
     * data-* 속성에 안전하게 들어갈 스칼라 값을 문자열로 정규화한다.
     */
    private function escapeAttributeValue(mixed $value): string
    {
        if (is_scalar($value) || $value === null) {
            return (string) $value;
        }

        return '';
    }
}
