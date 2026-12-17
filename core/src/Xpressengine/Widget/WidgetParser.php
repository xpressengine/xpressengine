<?php
/**
 * WidgetParser
 *
 * PHP version 7
 *
 * @category  Widget
 * @package   Xpressengine\Widget
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Widget;

use SimpleXMLElement;

/**
 * WidgetParser
 * Widget 코드(custom xml)를 html 로 렌더링 하기 위한 파서
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class WidgetParser
{
    private const MAX_CONTENT_BYTES = 1048576;
    private const MAX_WIDGET_BYTES = 524288;
    private const MAX_WIDGET_COUNT = 100;
    private const MAX_XML_DEPTH = 20;
    private const MAX_XML_NODES = 1000;

    /**
     * @var WidgetHandler
     */
    protected $widgetHandler;


    /**
     * WidgetParser constructor.
     *
     * @param WidgetHandler $widgetHandler widget handler
     */
    public function __construct(WidgetHandler $widgetHandler)
    {
        $this->widgetHandler = $widgetHandler;
    }

    /**
     * parseXml
     *
     * @param string $content content html include custom widget xml
     *
     * @return mixed
     */
    public function parseXml($content)
    {
        // @TODO xewidget제거 @see https://github.com/xpressengine/xpressengine/issues/708
        if (strlen($content) > self::MAX_CONTENT_BYTES) {
            return $content;
        }

        $count = 0;
        $content = preg_replace_callback(
            '/<(xe-?widget)\b[^>]*>.*?<\/\1>/s',
            function ($matches) use (&$count) {
                return ++$count <= self::MAX_WIDGET_COUNT ? $this->parseWidget($matches) : '';
            },
            $content
        );

        return $content;
    }

    /**
     * 주어진 하나의 위젯 코드를 분석하고, 위젯을 출력한다.
     *
     * @param array $matches 위젯 코드
     *
     * @return mixed|string
     */
    protected function parseWidget($matches)
    {
        $widgetHandler = $this->widgetHandler;

        try {
            $widgetXmlString = $matches[0];

            $inputs = $this->parseCode($widgetXmlString);

            $widgetId = array_get($inputs, '@attributes.id');
            if (!is_string($widgetId) || $widgetId === '') {
                return '';
            }

            $retString = $widgetHandler->render($widgetId, $inputs);
            if ($retString instanceof \Illuminate\Contracts\Support\Renderable) {
                $retString = $retString->render();
            } elseif ($retString instanceof \Illuminate\Contracts\Support\Htmlable) {
                $retString = $retString->toHtml();
            }

            if (is_scalar($retString) || $retString instanceof \Stringable) {
                return (string) $retString;
            }
        } catch (\Throwable $e) {
            return '';
        }
        return '';
    }

    /**
     * 위젯 코드를 php array로 반환한다.
     *
     * @param string $code 위젯코드 php 배열 데이터로 변환한다.
     *
     * @return array
     */
    public function parseCode($code)
    {
        if (!is_string($code) || $code === '' || strlen($code) > self::MAX_WIDGET_BYTES
            || preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $code)) {
            return [];
        }

        $simpleXmlObj = simplexml_load_string($code, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if (!$simpleXmlObj instanceof SimpleXMLElement
            || !in_array($simpleXmlObj->getName(), ['xe-widget', 'xewidget'], true)) {
            return [];
        }

        return $this->xml2array($simpleXmlObj);
    }

    /**
     * xml 데이터를 배열로 변환한다.
     *
     * @param SimpleXMLElement|SimpleXMLElement[] $xmlObject xml object
     * @param array                               $out       변환한 데이터를 답을 배열
     *
     * @return array
     */
    protected function xml2array($xmlObject, $out = [])
    {
        $nodeCount = 0;

        return $this->convertXmlNodes($xmlObject, $out, 0, $nodeCount);
    }

    private function convertXmlNodes($xmlObject, array $out, int $depth, int &$nodeCount): array
    {
        if ($depth > self::MAX_XML_DEPTH) {
            return [];
        }
        foreach ((array) $xmlObject as $index => $node) {
            if (++$nodeCount > self::MAX_XML_NODES) {
                return [];
            }
            $value = (is_object($node) || is_array($node))
                ? $this->convertXmlNodes($node, [], $depth + 1, $nodeCount)
                : $node;
            if ($index === '@attributes' && filled($locales = $value['locale'] ?? null)) {
                $value['locale'] = explode(',', $locales);
            }

            $out[$index] = $value === null || $value === [] ? '' : $value;
        }

        return $out;
    }
}
