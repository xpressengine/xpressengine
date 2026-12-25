<?php

/**
 * Class WidgetParser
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

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\HtmlString;
use SimpleXMLElement;
use Throwable;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Actions\RenderWidgetAction;
use Xpressengine\Widget\Actions\WidgetErrorResponseAction;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Consts\WidgetTag;

/**
 * Class WidgetParser
 *
 * Widget XML을 파싱해 각 위젯 태그를 렌더러 경계 호출로 변환한다.
 *
 * `<xe-widget>` 태그를 찾아 파싱/치환 파이프라인으로 편성한다.
 * XML 속성/하위 노드를 Widget 렌더 경계가 기대하는 배열 형태로 정규화한다.
 * 생성·권한·노출 정책은 RenderWidgetAction에서 처리하도록 의존성을 경계한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetParser
{
    /**
     * Widget XML 계약 밖의 DTD/entity 선언을 차단하기 위한 파서 전처리 패턴이다.
     */
    private const string UNSAFE_XML_DECLARATION_PATTERN = '/<!\s*(?:DOCTYPE|ENTITY)\b/i';

    /**
     * 단일 widget XML 조각이 이 값을 넘으면 파싱하지 않는다.
     * HTML 위젯은 본문 전체가 escape된 채 XML 하나에 담기므로 본문 상한(MAX_PARSE_CONTENT_BYTES) 안에서 넉넉히 잡는다.
     */
    private const int MAX_WIDGET_XML_BYTES = 524_288;

    /**
     * 하나의 본문에서 치환할 widget XML 최대 개수다.
     */
    private const int MAX_WIDGET_TAGS_PER_CONTENT = 100;

    /**
     * regex scan/parser 증폭을 피하기 위한 본문 크기 상한이다.
     */
    private const int MAX_PARSE_CONTENT_BYTES = 1_048_576;

    /**
     * XML payload를 배열로 바꿀 때 허용하는 최대 깊이다.
     */
    private const int MAX_XML_TREE_DEPTH = 20;

    /**
     * XML payload 하나에서 허용하는 최대 노드 수다.
     */
    private const int MAX_XML_NODE_COUNT = 1_000;

    /**
     * XML 치환 중 실제 widget 생성과 렌더링은 action 경계에 위임한다.
     */
    public function __construct(
        private RenderWidgetAction $renderWidgetAction,
        private WidgetErrorResponseAction $widgetErrorResponseAction,
    ) {
    }

    /**
     * 본문에서 widget 태그를 찾아 parser 콜백으로 치환한다.
     * 실패한 하나라도 치환이 깨져도 전체 본문은 유지된다.
     *
     * @throws Throwable
     */
    public function parseXml(string $content, ?UserInterface $user = null): string
    {
        // 과도하게 큰 본문은 regex scan과 XML 파싱 비용이 증폭될 수 있으므로 치환을 건너뛴다.
        if (strlen($content) > self::MAX_PARSE_CONTENT_BYTES) {
            return $content;
        }

        $renderUser = $user ?? new Guest();

        $parsedWidgetCount = 0;

        // 위젯 태그 수를 제한해 과도한 파싱을 막고, 허용 범위 안에서만 개별 태그 파싱으로 위임한다.
        $replaceWidgetTag = function (array $matches) use ($renderUser, &$parsedWidgetCount): string {
            $parsedWidgetCount++;

            if ($parsedWidgetCount > self::MAX_WIDGET_TAGS_PER_CONTENT) {
                return '';
            }

            return $this->parseWidget(
                matches: $matches,
                user: $renderUser,
            );
        };

        $parsedContent = preg_replace_callback(
            WidgetTag::xmlPattern(),
            $replaceWidgetTag,
            $content,
        );

        return $parsedContent ?? $content;
    }

    /**
     * widget XML 문자열을 파싱해 배열로 변환한다.
     * 파싱 실패 시 빈 배열을 반환해 파이프라인이 중단되지 않게 한다.
     *
     * @return array<string, mixed>
     */
    public function parseCode(?string $code): array
    {
        // 요청 payload에서 widget code가 누락되거나 비어 있으면 파싱 대상이 없는 것으로 처리한다.
        if (blank($code)) {
            return [];
        }

        if (strlen($code) > self::MAX_WIDGET_XML_BYTES) {
            return [];
        }

        // Widget XML은 단일 태그 payload만 허용하므로 DTD/entity 선언은 파서 진입 전에 차단한다.
        if (preg_match(self::UNSAFE_XML_DECLARATION_PATTERN, $code) === 1) {
            return [];
        }

        $xmlElement = @simplexml_load_string(
            $code,
            class_name: SimpleXMLElement::class,
            options: LIBXML_NONET,
        );

        if (! $xmlElement instanceof SimpleXMLElement || $xmlElement->getName() !== WidgetTag::CURRENT) {
            return [];
        }

        $nodeCount = 0;

        return $this->xmlToArray($xmlElement, 0, $nodeCount);
    }

    /**
     * 단일 widget 매칭 문자열을 파싱해 렌더 문자열로 변환한다.
     * 예외가 발생하면 빈 문자열로 수렴해 치환 파이프라인을 안정화한다.
     *
     * @param array<int, string> $matches
     *
     * @throws Throwable
     */
    private function parseWidget(array $matches, UserInterface $user): string
    {
        try {
            // preg_replace_callback matches[0]에는 정규식이 매칭한 전체 widget XML 문자열이 들어온다.
            $matchedWidgetXml = $matches[0] ?? '';

            $attributes = $this->parseCode(
                $matchedWidgetXml,
            );

            $widgetId = $this->normalizeWidgetId(
                WidgetAttribute::getId($attributes),
            );

            if ($widgetId === null) {
                return '';
            }

            $renderResult = $this->renderWidgetAction->render(
                widgetId: $widgetId,
                args: $attributes,
                user: $user,
            );

            return $this->normalizeRenderResult(
                $renderResult,
            );

        } catch (Throwable $throwable) {

            return $this->widgetErrorResponseAction->toResponse(
                throwable: $throwable,
                user: $user,
            );
        }
    }

    /**
     * XML 노드 트리를 정규화된 배열로 변환한다.
     * 중첩 객체/배열은 재귀 처리한다.
     */
    private function xmlToArray(array|object $xmlObject, int $depth, int &$nodeCount): array
    {
        if ($depth > self::MAX_XML_TREE_DEPTH || $nodeCount > self::MAX_XML_NODE_COUNT) {
            return [];
        }

        $normalizedNode = [];

        foreach ((array) $xmlObject as $nodeName => $nodeValue) {
            $nodeCount++;

            if ($nodeCount > self::MAX_XML_NODE_COUNT) {
                return [];
            }

            // 현재 자식 노드를 같은 규칙으로 정규화해 부모 노드 배열에 누적한다.
            $normalizedNode[$nodeName] = $this->normalizeXmlNode(
                $nodeName,
                $nodeValue,
                $depth,
                $nodeCount,
            );
        }

        return $normalizedNode;
    }

    /**
     * 노드 값 정규화 후 위젯 속성 루트에는 추가 보정을 적용한다.
     */
    private function normalizeXmlNode(string|int $nodeName, mixed $nodeValue, int $depth, int &$nodeCount): mixed
    {
        $value = $nodeValue;

        // 중첩 노드만 배열 구조로 재귀 변환하고, leaf 값은 원형을 유지한다.
        if (is_array($nodeValue) || is_object($nodeValue)) {
            $value = $this->xmlToArray($nodeValue, $depth + 1, $nodeCount);
        }

        if (WidgetAttribute::isAttributeRoot($nodeName, $value)) {
            $value = WidgetAttribute::normalizeLocales($value);
        }

        if ($value === null || $value === []) {
            return '';
        }

        return $value;
    }

    /**
     * XML 속성에서 읽은 widget id 후보를 non-empty 문자열로 정규화한다.
     */
    private function normalizeWidgetId(mixed $widgetId): ?string
    {
        if (! is_string($widgetId) && ! is_int($widgetId)) {
            return null;
        }

        $normalized = trim((string) $widgetId);

        return $normalized !== '' ? $normalized : null;
    }

    /**
     * renderer 반환값을 본문 치환에 안전한 문자열로 축소한다.
     */
    private function normalizeRenderResult(mixed $renderResult): string
    {
        if ($renderResult instanceof HtmlString) {
            return $this->normalizeRenderResult(
                $renderResult->toHtml(),
            );
        }

        if ($renderResult instanceof Renderable) {
            return $this->normalizeRenderResult(
                $renderResult->render(),
            );
        }

        if (! is_scalar($renderResult)) {
            return '';
        }

        $normalized = (string) $renderResult;

        return blank($normalized) ? '' : $normalized;
    }
}
