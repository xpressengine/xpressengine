<?php

/**
 * Class LangText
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
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Xpressengine\Translation\Translator;
use Xpressengine\UIObject\AbstractUIObject;

/**
 * Class LangText
 *
 * 다국어 키 기반 단일행 언어 입력 위젯을 렌더링한다.
 *
 * - langEditorBox 자산을 로드한다.
 * - langKey/placeholder/required/autocomplete 값을 정규화해 data-* 속성으로 바인딩한다.
 * - 현재 locale 기반 lang 검색 URL을 JS 네임스페이스로 전달한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Lang
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LangText extends AbstractUIObject
{
    use BuildsHtmlElements;

    /**
     * langEditorBox 동작에 필요한 JavaScript 자원을 모아 등록한다.
     */
    private const array EDITOR_JS_FILES = [
        '/assets/vendor/jqueryui/jquery-ui.min.js',
        '/assets/core/lang/langEditorBox.bundle.js',
    ];

    /**
     * langEditorBox 렌더링과 UI 스타일에 필요한 CSS 자원을 모아 등록한다.
     */
    private const array EDITOR_CSS_FILES = [
        '/assets/vendor/jqueryui/jquery-ui.min.css',
        '/assets/core/lang/langEditorBox.css',
        '/assets/core/xe-ui-component/xe-ui-component.css',
    ];

    /**
     * lang 검색 라우트 이름.
     */
    private const string LANG_SEARCH_ROUTE = 'lang.search';

    /**
     * 언어 라인 조회 라우트 이름.
     */
    private const string LANG_LINES_ROUTE = 'lang.lines.key';

    /**
     * 라우트/자산 로딩을 한 번만 수행하기 위한 내부 키.
     */
    private const string ONCE_KEY_ASSETS = 'uiobject.lang_text.assets';

    /**
     * lang 검색 스크립트를 한 번만 등록하기 위한 내부 키.
     */
    private const string ONCE_KEY_SEARCH_SCRIPT = 'uiobject.lang_text.search_script';

    /**
     * UIObject 식별자.
     */
    protected static string $id = 'uiobject/xpressengine@langText';

    /**
     * 요청 단위로 한 번만 실행됐는지 추적한다.
     *
     * @var array<string, bool>
     */
    private static array $onceState = [];

    /**
     * data-name에 바인딩할 입력명.
     */
    private string $name = '';

    /**
     * 언어 키 값.
     */
    private string $langKey = '';

    /**
     * placeholder 텍스트.
     */
    private string $placeholder = '';

    /**
     * required 플래그.
     */
    private string $required = '';

    /**
     * 자동완성 설정.
     */
    private string $autocomplete = '';

    private ?string $directInputs;

    private ?string $lines;

    private ?int $maxlength;

    /**
     * 렌더링에 필요한 상태를 정규화하고 의존성을 주입받는다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(
        array $args,
        private readonly Translator $translator,
    ) {
        parent::__construct($args);
        $this->lines = isset($args['lines']) ? json_encode(
            $args['lines'],
            JSON_THROW_ON_ERROR,
        ) : null;
        $this->directInputs = isset($args['directInputs'])
            ? json_encode($args['directInputs'], JSON_THROW_ON_ERROR)
            : null;
        $this->maxlength = $args['maxlength'] ?? null;

        $this->initializeProperties($args);
    }

    /**
     * 언어 입력 컴포넌트 렌더링 문자열을 반환한다.
     */
    public function render(): string
    {
        $this->loadAssets();
        $this->loadLanguageSearchScript();

        return $this->renderLanguageBox();
    }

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

        $this->placeholder = $this->escapeAttributeValue(
            Arr::get($args, key: 'placeholder'),
        );

        $this->required = $this->escapeAttributeValue(
            Arr::get($args, key: 'required'),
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
        if (! $this->runOnce(self::ONCE_KEY_ASSETS)) {
            return;
        }

        XeFrontend::js(self::EDITOR_JS_FILES)->load();
        XeFrontend::css(self::EDITOR_CSS_FILES)->load();
    }

    /**
     * locale 기준 lang 검색 엔드포인트를 전역 JS 변수로 주입한다.
     */
    private function loadLanguageSearchScript(): void
    {
        // 검색 스크립트는 요청 단위로 한 번만 등록해 중복 주입을 방지한다.
        if (! $this->runOnce(self::ONCE_KEY_SEARCH_SCRIPT)) {
            return;
        }

        $locale = $this->translator->getLocale();

        $langSearchUrl = route(
            self::LANG_SEARCH_ROUTE,
            ['locale' => $locale],
        );

        // locale 기반 lang 검색 URL을 브라우저에서 사용할 전역 JS 변수로 주입한다.
        $inlineScript = $this->htmlElement(
            tag: 'script',
            children: 'var langSearchUrl = '.json_encode(
                $langSearchUrl,
                flags: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ).';',
        );

        XeFrontend::html('lang.set-url')
            ->content($this->renderHtmlElement($inlineScript))
            ->appendTo('head')
            ->load();
    }

    /**
     * Blade의 @once 와 유사하게 요청 단위 1회 실행 여부를 보장한다.
     *
     * Laravel request attribute가 존재하면 요청 범위에서만 상태를 유지하고,
     * CLI/테스트처럼 request 바인딩이 없을 때만 클래스 정적 상태로 폴백한다.
     */
    private function runOnce(string $key): bool
    {
        // request 바인딩이 존재하면 request attribute로 요청 스코프에서 1회성 실행 상태를 관리한다.
        if (app()->has('request')) {
            $request = app('request');

            if ($request instanceof Request) {
                if ($request->attributes->has($key)) {
                    return false;
                }

                $request->attributes->set($key, true);

                return true;
            }
        }

        if (self::$onceState[$key] ?? false) {
            return false;
        }

        self::$onceState[$key] = true;

        return true;
    }

    /**
     * langEditorBox 마크업을 조립해 반환한다.
     */
    private function renderLanguageBox(): string
    {
        $langLineUrl = $this->resolveLangLineUrl($this->langKey);
        $escapedRequestUrl = $this->escapeAttributeValue($langLineUrl);

        return $this->renderHtmlElement(
            $this->htmlElement('div', [
                'class' => 'lang-editor-box',
                'data-name' => $this->name,
                'data-lang-key' => $this->langKey,
                'data-lines' => $this->lines,
                'data-request-url' => $escapedRequestUrl,
                'data-placeholder' => $this->placeholder,
                'data-required' => $this->required,
                'data-autocomplete' => $this->directInputs === null ? $this->autocomplete : null,
                'data-direct-inputs' => $this->directInputs,
                'data-maxlength' => $this->maxlength,
            ]),
        );
    }

    /**
     * lang.lines.key 라우팅 URL을 문자열로 준비한다.
     */
    private function resolveLangLineUrl(string $langKey): string
    {
        return route(self::LANG_LINES_ROUTE, [
            'key' => $langKey,
        ]);
    }

    /**
     * data-* 속성에 안전하게 들어갈 스칼라 값을 문자열로 정규화한다.
     */
    private function escapeAttributeValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        // 스칼라 타입과 null은 data-* 속성용으로 안전하게 문자열 인코딩한다.
        if (is_scalar($value) || $value === null) {
            return (string) $value;
        }

        return '';
    }
}
