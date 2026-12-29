<?php

/**
 * Class EditorToolAttribute
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Values;

/**
 * Class EditorToolAttribute
 *
 * Tool payload 속성 match 배열을 이름/값 쌍으로 정규화한다.
 *
 * - 속성 문자열 파싱 패턴과 named capture 해석 계약을 값 객체 안에 둔다.
 * - 쌍따옴표, 홑따옴표, 무따옴표 속성 값을 같은 name/value 형태로 노출한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorToolAttribute
{
    /**
     * Tool payload 속성 문자열에서 속성명과 값 형태를 구분해 추출하는 패턴이다.
     *
     * 기존 저장 콘텐츠와 브라우저별 HTML 직렬화 결과가 섞여 있어 속성 값은 쌍따옴표, 홑따옴표,
     * 무따옴표 형태를 모두 허용한다. name/double/single/bare 캡처 이름은 숫자 인덱스 의존을 피하고
     * 어떤 quoting 형태에서 값이 왔는지 명확히 드러내기 위한 내부 파싱 계약이다.
     */
    private const string ATTRIBUTE_PATTERN = <<<'REGEX'
    ~
        (?P<name>[a-z0-9_-]+)
        \s*=\s*
        (?:
            "(?P<double>[^"]*)"
            | '(?P<single>[^']*)'
            | (?P<bare>[^ ]+)
        )
    ~ix
    REGEX;

    private function __construct(
        public string $name,
        public string $value,
    ) {
    }

    /**
     * 속성 문자열에서 모든 Tool 속성을 값 객체 목록으로 변환한다.
     *
     * @return list<self>
     */
    public static function collectFromAttributeSource(string $attributeSource): array
    {
        // 속성 하나당 독립 match 배열을 유지해 quoting 형태와 무관하게
        // 후속 단계가 같은 name/value 해석 흐름을 사용하게 한다.
        preg_match_all(
            pattern: self::ATTRIBUTE_PATTERN,
            subject: $attributeSource,
            matches: $matches,
            flags: PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL,
        );

        return array_map(
            self::fromMatch(...),
            $matches,
        );
    }

    /**
     * 속성 정규식 match 배열을 값 객체로 변환한다.
     *
     * @param array<int|string, string|null> $match
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    private static function fromMatch(array $match): self
    {
        return new self(
            name: (string) ($match['name'] ?? ''),
            value: (string) (
                $match['double']
                ?? $match['single']
                ?? $match['bare']
                ?? ''
            ),
        );
    }
}
