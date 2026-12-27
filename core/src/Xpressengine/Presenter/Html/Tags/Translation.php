<?php

/**
 * Class Translation
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags;

use App\Facades\XeLang;
use JsonException;
use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;

/**
 * Class Translation
 *
 * 프론트엔드(JavaScript)에서 사용할 번역 데이터를
 * 요청 단위로 수집하고 JSON 형태로 출력하는 Presenter 레이어 클래스.
 *
 * 주요 책임:
 * - JS 에서 필요한 번역 key 수집
 * - 활성화된 locale 목록 제공
 * - 번역 key → 원문 텍스트 매핑
 * - JSON payload 생성(output)
 *
 * 설계 특징:
 * - 이 클래스는 실제 번역을 수행하지 않는다.
 * - "번역 원문(original line)"만을 제공한다.
 * - JS 단에서 locale 에 따라 번역을 처리하기 위한 기반 데이터를 제공한다.
 *
 * NOTE:
 * - static 상태를 사용하여 요청 생명주기 동안 번역 key 를 누적한다.
 * - 개별 인스턴스는 "번역 key 등록 요청"을 의미한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Translation
{
    use EmptyStringTrait;

    /**
     * JSON 문자열이 `<script>` 컨텍스트를 탈출하지 않도록 문자를 hex escape 한다.
     */
    private const int JSON_FLAGS = JSON_THROW_ON_ERROR
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT;

    /**
     * 요청 단위로 누적되는 번역 key 집합.
     *
     * key   : translation key
     * value : null (중복 제거 및 존재 여부 체크 용도)
     *
     * @var array<string, string|null>
     */
    private static array $keys = [];

    /**
     * Translation 인스턴스를 생성하고
     * 하나 이상의 번역 key 를 수집 대상에 등록한다.
     *
     * @param string|string[] $keys
     */
    public function __construct(array|string $keys)
    {
        is_string($keys)
            ? $this->addKey($keys)
            : $this->addKeys($keys);
    }

    /**
     * static 상태를 초기화한다.
     *
     * NOTE:
     * - 요청 시작 시 호출되는 초기화 훅으로 사용된다.
     */
    public static function init(): void
    {
        self::$keys = [];
    }

    /**
     * 현재까지 수집된 번역 데이터를
     * 프론트엔드에서 사용할 JSON 형태로 출력한다.
     *
     * 반환 구조:
     * [
     *   'locales' => [
     *     ['code' => 'en', 'nativeName' => 'English'],
     *     ...
     *   ],
     *   'terms' => [
     *     'translation.key' => 'Original Text',
     *     ...
     *   ]
     * ]
     *
     * @return string JSON 문자열
     *
     * @throws JsonException
     */
    public static function output(): string
    {
        return json_encode(
            [
                'locales' => self::buildLocales(),
                'fallback' => XeLang::getFacadeRoot()->getFallbackLocale(),
                'terms' => self::buildTerms(),
            ],
            flags: self::JSON_FLAGS,
        );
    }

    /**
     * 수집된 번역 key 와 원문 텍스트 목록을 반환한다.
     *
     * output() 과 달리 JSON 이 아닌 array 형태로 반환된다.
     *
     * @return array<string, string>
     */
    public static function getTransList(): array
    {
        return self::buildTerms();
    }

    /**
     * 활성화된 locale 목록을 프론트엔드 전달용 구조로 변환한다.
     *
     * 책임:
     * - 시스템에 활성화된 locale 코드를 조회한다.
     * - 각 locale 에 대해 JS 단에서 바로 사용할 수 있는
     *   { code, nativeName } 형태의 데이터로 정규화한다.
     *
     * NOTE:
     * - 번역 결과와 무관하며, locale 메타 정보만 제공한다.
     * - 요청 생명주기 동안 변하지 않는 읽기 전용 데이터이므로
     *   static builder 로 구현된다.
     *
     * @return array<int, array{
     *     code: string,
     *     nativeName: string
     * }>
     */
    private static function buildLocales(): array
    {
        $locales = [];

        foreach (XeLang::getLocales() as $code) {
            $locales[] = [
                'code' => $code,
                'nativeName' => XeLang::getLocaleText($code),
            ];
        }

        return $locales;
    }

    /**
     * 수집된 번역 key 들에 대해 "원문(original line)" 목록을 구성한다.
     *
     * 동작 설명:
     * - 요청 중 누적된 translation key 목록(self::$keys)을 순회한다.
     * - 각 key 에 대해 실제 존재하는 원문 텍스트만 조회한다.
     * - 존재하지 않는 key 는 결과 및 내부 상태에서 모두 제거된다.
     *
     * 부가 효과(Side Effect):
     * - self::$keys 는 유효한 key 집합으로 정제된다.
     *   (존재하지 않는 key 제거)
     *
     * 설계 의도:
     * - JS 번역은 원문 기준으로 수행되므로, 이 클래스는
     *   "번역 결과"가 아닌 "번역 입력 데이터"만 제공한다.
     *
     * @return array<string, string> [translationKey => originalText]
     */
    private static function buildTerms(): array
    {
        $terms = [];
        $translator = XeLang::getFacadeRoot();

        foreach (array_keys(self::$keys) as $key) {
            $line = $translator->getOriginalLine($key);

            if (is_string($line)) {
                $terms[$key] = $line;
            }
        }

        // 존재하지 않는 key 제거
        self::$keys = array_fill_keys(
            array_keys($terms),
            value: null,
        );

        return $terms;
    }

    /**
     * 단일 번역 key 를 수집 목록에 추가한다.
     */
    private function addKey(string $key): void
    {
        self::$keys[$key] = null;
    }

    /**
     * 다수의 번역 key 를 수집 목록에 추가한다.
     *
     * @param string[] $keys
     */
    private function addKeys(array $keys): void
    {
        self::$keys = array_merge(
            self::$keys,
            array_fill_keys($keys, value: null),
        );
    }
}
