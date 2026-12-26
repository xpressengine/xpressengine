<?php

/**
 * Class WidgetXmlSerializer
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget;

use Xpressengine\Widget\Consts\WidgetXml;

/**
 * Class WidgetXmlSerializer
 *
 * Widget 설정 배열을 `<xe-widget>` XML 저장 형식으로 직렬화한다.
 *
 * 기존 콘텐츠 호환을 위해 `@` prefix attribute 규칙을 유지하고, scalar 이외 값은 JSON 문자열로 보관한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetXmlSerializer
{
    /**
     * `@key`는 attribute로, 나머지는 child element로 치환해 XML을 구성한다.
     *
     * @param array<string, mixed> $inputs
     */
    public function serialize(string $element, array $inputs): string
    {
        $normalizedElement = WidgetXml::normalizeNodeName(
            $element,
        );

        [$xmlAttributes, $childNodes] = $this->normalizeNodes($inputs);

        // Root XML element에 attribute text와 child nodes를 결합한다.
        return sprintf(
            '<%s%s>%s</%s>',
            $normalizedElement,
            WidgetXml::attributesToText($xmlAttributes),
            implode('', $childNodes),
            $normalizedElement,
        );
    }

    /**
     * 입력 payload를 attribute 그룹과 child node 그룹으로 분리한다.
     *
     * `@` 접두사가 있는 키는 attribute로 처리하고, 나머지 키는 child node로 직렬화한다.
     *
     * @param array<string, mixed> $inputs
     *
     * @return array{
     *     0: array<string, string>,
     *     1: list<string>
     * }
     */
    private function normalizeNodes(array $inputs): array
    {
        $xmlAttributes = [];
        $childNodes = [];

        foreach ($inputs as $inputKey => $inputValue) {
            if (WidgetXml::isAttributeKey($inputKey)) {
                $attributeName = WidgetXml::attributeName($inputKey);
                $xmlAttributes[$attributeName] = $this->serializeAttributeValue($inputValue);

                continue;
            }

            $childNodes[] = $this->serializeInputAsChildNode(
                $inputKey,
                $inputValue,
            );
        }

        return [$xmlAttributes, $childNodes];
    }

    /**
     * attribute 값은 XML attribute context에 맞춰 escaped string으로 축소한다.
     */
    private function serializeAttributeValue(mixed $inputValue): string
    {
        return htmlspecialchars(
            WidgetXml::normalizeScalarOrJson($inputValue),
            flags: ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1,
            encoding: 'UTF-8',
        );
    }

    /**
     * payload key/value 쌍을 child XML node 문자열로 변환한다.
     */
    private function serializeInputAsChildNode(string|int $inputKey, mixed $inputValue): string
    {
        $nodeName = WidgetXml::normalizeNodeName($inputKey);

        return $this->serializeChildNode(
            $nodeName,
            $inputValue,
        );
    }

    /**
     * 배열 값은 재귀 XML node로, scalar/null 값은 escaped text node로 직렬화한다.
     */
    private function serializeChildNode(string $nodeName, mixed $nodeValue): string
    {
        if (is_array($nodeValue)) {
            return $this->serialize($nodeName, $nodeValue);
        }

        $escapedNodeValue = $this->serializeTextNodeValue(
            $nodeValue,
        );

        // Escaped text value를 감싸는 child XML element를 만든다.
        return sprintf(
            '<%s>%s</%s>',
            $nodeName,
            $escapedNodeValue,
            $nodeName,
        );
    }

    /**
     * text node 값은 XML element body context에 맞춰 escaped string으로 축소한다.
     */
    private function serializeTextNodeValue(mixed $nodeValue): string
    {
        $normalizedNodeValue = WidgetXml::normalizeScalarOrJson(
            $nodeValue,
        );

        return htmlspecialchars(
            $normalizedNodeValue,
            flags: ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1,
            encoding: 'UTF-8',
        );
    }
}
