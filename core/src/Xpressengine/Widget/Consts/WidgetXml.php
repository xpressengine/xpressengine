<?php

/**
 * Class WidgetXml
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

/**
 * Class WidgetXml
 *
 * Widget XML 직렬화/역직렬화 경계에서 쓰는 계약을 한 곳에 묶는다.
 *
 * XML 생성기에서 사용하는 고정 키와 텍스트 변환 규칙을 집중 관리한다.
 * 직렬화 시 attribute key, numeric key 매핑, scalar/복합 값 문자열화 규칙을 캡슐화한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetXml
{
    /**
     * 속성 키로 취급할 접두사.
     */
    public const string ATTRIBUTE_PREFIX = '@';

    /**
     * 숫자 키를 XML element로 변환할 때 쓰는 대체 이름.
     */
    public const string NUMERIC_ELEMENT_NAME = 'item';

    /**
     * 중첩 구조를 XML 텍스트 노드에 넣기 위한 JSON 인코딩 플래그.
     */
    public const int JSON_ENCODING_OPTIONS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /**
     * XML element/attribute 이름으로 허용할 최소 안전 문자 집합이다.
     */
    private const string XML_NAME_PATTERN = '/^[A-Za-z_][A-Za-z0-9_.:-]*$/';

    /**
     * 상수 전용 객체이므로 인스턴스 생성을 허용하지 않는다.
     */
    private function __construct()
    {
    }

    /**
     * 숫자 기반 키를 XML 호환 element 이름으로 바꾼다.
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public static function normalizeNodeName(string|int $nodeName): string
    {
        // 배열 index 기반 payload는 XML 이름으로 직접 사용할 수 없으므로 고정 element 이름으로 수렴한다.
        if (
            is_int($nodeName)
            || ($nodeName !== '' && ctype_digit($nodeName))
        ) {
            return self::NUMERIC_ELEMENT_NAME;
        }

        $normalizedNodeName = trim((string) $nodeName);

        return self::isValidXmlName($normalizedNodeName)
            ? $normalizedNodeName
            : self::NUMERIC_ELEMENT_NAME;
    }

    /**
     * attributes 배열을 opening 태그 문자열로 직렬화한다.
     *
     * @param array<array-key, string> $attributes
     *
     * @noinspection PhpUnnecessaryStringCastInspection
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public static function attributesToText(array $attributes): string
    {
        $attributeText = '';

        foreach ($attributes as $key => $value) {
            $normalizedKey = (string) $key;

            if (! self::isValidXmlName($normalizedKey)) {
                continue;
            }

            $attributeText .= sprintf(' %s="%s"', $normalizedKey, (string) $value);
        }

        return $attributeText;
    }

    /**
     * 입력 key가 XML 속성 규약을 따르는지 판정한다.
     */
    public static function isAttributeKey(string|int $key): bool
    {
        return str_starts_with((string) $key, self::ATTRIBUTE_PREFIX);
    }

    /**
     * attribute prefix를 제거한 실제 XML 속성명으로 변환한다.
     */
    public static function attributeName(string|int $key): string
    {
        return self::normalizeNodeName(substr((string) $key, 1));
    }

    /**
     * XML 텍스트 노드에 넣을 값을 문자열로 정규화한다.
     *
     * scalar/null은 그대로 문자열 캐스트하고,
     * 복합 값은 JSON으로 보존한다.
     */
    public static function normalizeScalarOrJson(mixed $value): string
    {
        if (is_scalar($value) || $value === null) {
            return (string) $value;
        }

        return self::encodeJsonValue($value);
    }

    /**
     * XML 텍스트 노드에 보존할 복합 값을 실패 안전한 JSON 문자열로 변환한다.
     */
    private static function encodeJsonValue(mixed $value): string
    {
        return json_encode($value, self::JSON_ENCODING_OPTIONS) ?: '';
    }

    /**
     * XML 이름 문맥을 벗어나는 문자를 차단해 태그/속성명 injection을 막는다.
     */
    private static function isValidXmlName(string $name): bool
    {
        return preg_match(self::XML_NAME_PATTERN, $name) === 1;
    }
}
