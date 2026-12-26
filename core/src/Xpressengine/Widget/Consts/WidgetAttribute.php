<?php

/**
 * Class WidgetAttribute
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Consts;

use Illuminate\Support\Arr;

/**
 * Class WidgetAttribute
 *
 * 위젯 계층 전반에서 사용하는 배열 키와 경로 문자열을 단일 소스에서 관리한다.
 *
 * 파서/렌더러/에디터 보강기에서 동일한 속성 계약을 공유한다.
 * 중첩 배열 접근 경로(`@attributes.id` 등)를 상수화해 오타와 문자열 중복을 줄인다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetAttribute
{
    /**
     * 위젯 구성 데이터에서 메타 속성을 담는 고정 루트 키.
     * 파싱/생성 코드 모두 같은 루트를 전제해야 하므로 계약값으로 분리해 관리한다.
     */
    public const string ROOT = '@attributes';

    /**
     * 위젯 식별자 키.
     * 위젯 등록/재조회 시 기본 인덱싱 기준으로 사용된다.
     */
    public const string ID = 'id';

    /**
     * 위젯 스킨 식별자 키.
     * 파서가 skin 파일을 결정할 때 정규화된 단일 키를 사용하도록 강제한다.
     */
    public const string SKIN_ID = 'skin-id';

    /**
     * 위젯 locale 제한 키.
     * 문자열 값은 파서에서 배열로 정규화되어, 조회 단계에서 동일 필드를 기대한다.
     */
    public const string LOCALE = 'locale';

    /**
     * 위젯 제목 키.
     * 렌더러/편집기 화면에서 메타데이터 표시용으로 사용한다.
     */
    public const string TITLE = 'title';

    /**
     * 위젯 활성 상태 키.
     * 기본값/표시/필터 조건에서 동일 키를 공유해야 한다.
     */
    public const string ACTIVATE = 'activate';

    /**
     * Arr::get/Arr::set 경로.
     * `ROOT`와 `ID`를 결합해 속성 루트 접근을 강제한다.
     */
    public const string ID_PATH = self::ROOT.'.'.self::ID;

    /**
     * Arr::get/Arr::set 경로.
     * `ROOT`와 `SKIN_ID`를 결합해 스킨 키 접근을 일원화한다.
     */
    public const string SKIN_ID_PATH = self::ROOT.'.'.self::SKIN_ID;

    /**
     * Arr::get/Arr::set 경로.
     * `ROOT`와 `LOCALE`를 결합해 다국어 제한 값 접근을 일관되게 만든다.
     */
    public const string LOCALE_PATH = self::ROOT.'.'.self::LOCALE;

    /**
     * Arr::get/Arr::set 경로.
     * `ROOT`와 `TITLE`을 결합해 제목 메타데이터 접근을 일원화한다.
     */
    public const string TITLE_PATH = self::ROOT.'.'.self::TITLE;

    /**
     * Arr::get/Arr::set 경로.
     * `ROOT`와 `ACTIVATE`를 결합해 활성 여부 제어를 동일 키로 판단한다.
     */
    public const string ACTIVATE_PATH = self::ROOT.'.'.self::ACTIVATE;

    /**
     * 상수 전용 객체이므로 인스턴스 생성을 허용하지 않는다.
     */
    private function __construct()
    {
    }

    /**
     * XML 정규화 단계에서 위젯 속성 루트인지 판별한다.
     */
    public static function isAttributeRoot(string|int $nodeName, mixed $nodeValue): bool
    {
        return $nodeName === self::ROOT && is_array($nodeValue);
    }

    /**
     * Widget payload에서 widget id를 조회한다.
     *
     * @param array<string, mixed> $widgetPayload
     */
    public static function getId(array $widgetPayload, mixed $default = null): mixed
    {
        return Arr::get($widgetPayload, key: self::ID_PATH, default: $default);
    }

    /**
     * Widget payload에서 skin id를 조회한다.
     *
     * @param array<string, mixed> $widgetPayload
     */
    public static function getSkinId(array $widgetPayload, mixed $default = null): mixed
    {
        return Arr::get($widgetPayload, key: self::SKIN_ID_PATH, default: $default);
    }

    /**
     * Widget payload의 attributes 루트를 안전한 배열로 정규화한다.
     *
     * @param array<string, mixed> $widgetPayload
     *
     * @return array<string, mixed>
     */
    public static function resolveAttributes(array $widgetPayload): array
    {
        $attributes = Arr::get($widgetPayload, self::ROOT, []);

        return is_array($attributes) ? $attributes : [];
    }

    /**
     * Widget payload에서 locale 제한 값을 조회한다.
     *
     * attributes 루트와 평면 키를 모두 확인해
     * 레거시/신규 입력을 같은 규약으로 읽는다.
     *
     * @param array<string, mixed> $widgetPayload
     * @param array<string> $default
     *
     * @return array<string>
     */
    public static function getLocales(array $widgetPayload, array $default = []): array
    {
        $locales = self::parseLocales(
            Arr::get(
                $widgetPayload,
                key: self::LOCALE_PATH,
                default: $default,
            ),
        );

        if (filled($locales)) {
            return $locales;
        }

        $fallbackLocales = self::parseLocales(
            Arr::get($widgetPayload, self::LOCALE, $default),
        );

        return filled($fallbackLocales) ? $fallbackLocales : $default;
    }

    /**
     * Widget payload의 locale 값을 배열 표현으로 정규화해 다시 기록한다.
     *
     * @param array<string, mixed> $widgetPayload
     *
     * @return array<string, mixed>
     */
    public static function normalizeLocales(array $widgetPayload): array
    {
        $locales = self::getLocales($widgetPayload);

        if (filled($locales)) {
            $widgetPayload = self::withLocales($widgetPayload, $locales);
        }

        return $widgetPayload;
    }

    /**
     * Widget payload에 locale 배열 값을 기록한다.
     *
     * @param array<string, mixed> $widgetPayload
     * @param array<string> $locales
     *
     * @return array<string, mixed>
     */
    public static function withLocales(array $widgetPayload, array $locales): array
    {
        $widgetPayload[self::LOCALE] = $locales;

        return $widgetPayload;
    }

    /**
     * widget payload가 렌더 대상 활성 상태인지 판단한다.
     *
     * activate 값이 없으면 기본값을 활성으로 간주해
     * 레거시 payload도 기존 노출 규칙과 동일하게 처리한다.
     *
     * @param array<string, mixed> $widgetPayload
     */
    public static function isActivePayload(array $widgetPayload): bool
    {
        $activate = Arr::get(
            $widgetPayload,
            self::ACTIVATE_PATH,
            self::ACTIVATE,
        );

        return $activate === self::ACTIVATE;
    }

    /**
     * Widget payload에 activate 값이 명시되어 있는지 확인한다.
     *
     * @param array<string, mixed> $widgetPayload
     */
    public static function hasActivateValue(array $widgetPayload): bool
    {
        $activate = Arr::get($widgetPayload, self::ACTIVATE_PATH);

        return match (true) {
            is_string($activate), is_int($activate), is_float($activate), is_bool($activate) => trim((string) $activate) !== '',
            default => false,
        };
    }

    /**
     * Widget payload에 activate 값이 없으면 기본 활성값을 채운다.
     *
     * @param array<string, mixed> $widgetPayload
     *
     * @return array<string, mixed>
     */
    public static function ensureActivateValue(array $widgetPayload): array
    {
        if (! self::hasActivateValue($widgetPayload)) {
            Arr::set($widgetPayload, self::ACTIVATE_PATH, self::ACTIVATE);
        }

        return $widgetPayload;
    }

    /**
     * locale 값을 문자열/배열 입력 모두 지원하는 배열 표현으로 정규화한다.
     *
     * @return array<string>
     */
    private static function parseLocales(mixed $locales): array
    {
        return match (true) {
            is_string($locales) => (($normalizedLocales = trim($locales)) !== '')
                ? self::normalizeLocaleList(explode(',', $normalizedLocales))
                : [],
            is_array($locales) => filled($locales) ? self::normalizeLocaleList($locales) : [],
            default => [],
        };
    }

    /**
     * @param array<array-key, mixed> $locales
     *
     * @return array<string>
     */
    private static function normalizeLocaleList(array $locales): array
    {
        $normalized = [];

        foreach ($locales as $locale) {
            if (! is_string($locale)) {
                continue;
            }

            $trimmedLocale = trim($locale);

            if ($trimmedLocale === '') {
                continue;
            }

            $normalized[] = $trimmedLocale;
        }

        return array_values(array_unique($normalized));
    }
}
