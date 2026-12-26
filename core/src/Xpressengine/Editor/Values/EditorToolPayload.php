<?php

/**
 * Class EditorToolPayload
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
 * Class EditorToolPayload
 *
 * EditorTool 마크업 match 배열을 컴파일 가능한 값으로 정규화한다.
 *
 * - preg_replace_callback이 넘기는 match 배열을 액션 정책 코드 밖에서 의미 있는 값으로 정규화한다.
 * - div payload와 span/img payload의 named capture 차이를 속성 파싱용 문자열로 정규화한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorToolPayload
{
    /**
     * 저장 콘텐츠에 남아 있는 EditorTool 마크업을 찾는 패턴 템플릿이다.
     *
     * div payload는 닫는 태그까지 하나의 Tool 마크업으로 캡처하고, span/img payload는 단일 태그만 캡처한다.
     * named capture는 이 값 객체가 해석하는 match 배열의 내부 계약이므로 패턴과 해석 로직을 함께 둔다.
     */
    private const string MARKUP_PATTERN_TEMPLATE = <<<'REGEX'
    !
        <div (?P<divAttributes> [^>]* ) %1$s = (?P<divSelectorValue> [^>]* )>
            (?P<divPayload> .*? )
        </div>
        |
        <(?P<tagName> span|img ) (?P<tagAttributes> [^>]* ) %1$s = (?P<tagSelectorValue> [^>]* )>
    !isx
    REGEX;

    /**
     * @param string $markup Tool 컴파일 대상으로 전달할 전체 원본 마크업
     * @param string $attributeSource Tool selector 속성을 포함하도록 정규화한 속성 파싱 입력
     */
    private function __construct(
        public string $markup,
        public string $attributeSource,
    ) {
    }

    /**
     * Tool payload가 남긴 div/span/img 마크업을 식별하는 정규식을 만든다.
     *
     * selector 속성명이 정규식 delimiter나 메타문자를 포함해도 literal attribute name으로 처리한다.
     */
    public static function buildPattern(string $selectorAttribute): string
    {
        $escapedSelectorAttribute = preg_quote(
            str: $selectorAttribute,
            delimiter: '!',
        );

        return sprintf(
            self::MARKUP_PATTERN_TEMPLATE,
            $escapedSelectorAttribute,
        );
    }

    /**
     * Tool payload 정규식 match 배열을 값 객체로 변환한다.
     *
     * @param array<int|string, string|null> $match
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public static function fromPregMatch(array $match, string $selectorAttribute): self
    {
        $markup = (string) ($match[0] ?? '');

        // div 래퍼에서 selector 속성이 별도 capture로 잡힌
        // 경우에도 이후 단계는 같은 속성 문자열 계약만 보게 다시 합친다.
        if (self::hasDivSelectorValue($match)) {
            return new self(
                markup: $markup,
                attributeSource: self::buildAttributeSource(
                    (string) ($match['divAttributes'] ?? ''),
                    (string) ($match['divSelectorValue'] ?? ''),
                    $selectorAttribute,
                ),
            );
        }

        return new self(
            markup: $markup,
            attributeSource: self::buildAttributeSource(
                (string) ($match['tagAttributes'] ?? ''),
                (string) ($match['tagSelectorValue'] ?? ''),
                $selectorAttribute,
            ),
        );
    }

    /**
     * div 분기 match인지 판별한다.
     *
     * @param array<int|string, string|null> $match
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    private static function hasDivSelectorValue(array $match): bool
    {
        return (string) ($match['divSelectorValue'] ?? '') !== '';
    }

    /**
     * 기존 속성 문자열과 selector 값을 하나의 속성 파싱 입력으로 합친다.
     *
     * 예) $attributes='class="editor"', $selectorAttribute='selector', $selectorValue='tool-1'
     *   => ' class="editor" selector=tool-1'
     */
    private static function buildAttributeSource(
        string $attributes,
        string $selectorValue,
        string $selectorAttribute,
    ): string {
        return ' '.$attributes.' '.$selectorAttribute.'='.$selectorValue;
    }
}
