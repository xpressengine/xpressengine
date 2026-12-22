<?php

/**
 * WidgetParserTest
 *
 * PHP version 5
 *
 * @category  Test
 * @package   Xpressengine\Tests\Widget
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Widget;

use Exception;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Widget\WidgetParser;

/**
 * Class WidgetParserTest
 *
 * @category Test
 * @package  Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class WidgetParserTest extends TestCase
{
    /**
     * @var MockInterface
     */
    protected $handler;

    /**
     * @var WidgetParser
     */
    protected $parser;

    /**
     * tearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        m::close();
    }

    /**
     * testParseXml
     *
     * @return void
     */
    public function testParseXml()
    {
        $parser = $this->parser;

        $testString = '';
        $resultString = $parser->parseXml($testString);

        $this->assertEquals($testString, $resultString);
    }

    /**
     * testParseXmlHandlerException
     *
     * @return void
     */
    public function testParseXmlHandlerException()
    {
        $handler = $this->handler;
        $parser = $this->parser;

        $handler->shouldReceive('create')->andThrow(new Exception);

        $testString = '<xe-widget id="xpressengine@iconBar"></xe-widget>';
        $resultString = $parser->parseXml($testString);
        $this->assertEquals('', $resultString);

        // @TODO xewidget제거 @see https://github.com/xpressengine/xpressengine/issues/708
        $testString = '<xewidget id="xpressengine@iconBar"></xewidget>';
        $resultString = $parser->parseXml($testString);
        $this->assertEquals('', $resultString);
    }

    /**
     * testParseXmlHandlerReplace
     *
     * @return void
     */
    public function testParseXmlHandlerReplace()
    {
        $handler = $this->handler;
        $parser = $this->parser;

        $inputs = [
            '@attributes' => [
                'id' => 'xpressengine@iconBar',
            ],
        ];

        $handler->shouldReceive('render')->with('xpressengine@iconBar', $inputs)->andReturn('<p>widget</p>');

        $testString = '<xe-widget id="xpressengine@iconBar"></xe-widget>';
        $resultString = $parser->parseXml($testString);

        $this->assertEquals('<p>widget</p>', $resultString);
    }

    /**
     * testParseXmlHandlerReplaceIncludeParam
     *
     * @return void
     */
    public function testParseXmlHandlerReplaceIncludeParam()
    {
        $handler = $this->handler;
        $parser = $this->parser;

        $inputs = [
            '@attributes' => [
                'id' => 'xpressengine@iconBar',
            ],
            'title' => '최근 가입회원',
        ];

        $handler->shouldReceive('render')->with('xpressengine@iconBar', $inputs)->andReturn('<p>widget</p>');

        $testString = '<xe-widget id="xpressengine@iconBar"><title>최근 가입회원</title></xe-widget>';
        $resultString = $parser->parseXml($testString);

        $this->assertEquals('<p>widget</p>', $resultString);
    }

    /**
     * testParseXmlHandlerNullRet
     *
     * @return void
     */
    public function testParseXmlHandlerNullRet()
    {
        $handler = $this->handler;
        $parser = $this->parser;

        $handler->shouldReceive('create')->andReturnNull();

        $testString = '<xe-widget id="xpressengine@iconBar"></xe-widget>';
        $resultString = $parser->parseXml($testString);

        $this->assertEquals('', $resultString);
    }

    public function testRejectsDeclarationsMalformedXmlAndForeignRoots(): void
    {
        foreach ([
            '<!DOCTYPE xe-widget [<!ENTITY text "injected">]><xe-widget id="demo">&text;</xe-widget>',
            '<xe-widget id="demo">',
            '<foreign id="demo"/>',
        ] as $code) {
            $this->assertSame([], $this->parser->parseCode($code));
        }
    }

    public function testPreservesZeroAndNormalizesLocaleList(): void
    {
        $this->assertSame([
            '@attributes' => ['id' => 'demo', 'locale' => ['en', 'ko']],
            'count' => '0',
        ], $this->parser->parseCode('<xe-widget id="demo" locale="en,ko"><count>0</count></xe-widget>'));
    }

    public function testSupportsHtmlableRenderResultsAndZero(): void
    {
        $this->handler->shouldReceive('render')->with('demo', ['@attributes' => ['id' => 'demo']])
            ->andReturn(new \Illuminate\Support\HtmlString('<strong>widget</strong>'), '0');
        $code = '<xe-widget id="demo"></xe-widget>';
        $this->assertSame('<strong>widget</strong>', $this->parser->parseXml($code));
        $this->assertSame('0', $this->parser->parseXml($code));
    }

    public function testXmlSerializerRoundTripsHtmlUnicodeAndUnsafeNames(): void
    {
        $handler = (new \ReflectionClass(\Xpressengine\Widget\WidgetHandler::class))->newInstanceWithoutConstructor();
        $payload = '<p title="한글">Café & tea</p>';
        $code = $handler->generateXml('xe-widget', [
            '@id' => 'demo',
            'content' => $payload,
            'count' => 0,
            'bad><script' => 'text',
        ]);
        $this->assertStringNotContainsString('<script', $code);
        $this->assertSame([
            '@attributes' => ['id' => 'demo'],
            'content' => $payload,
            'count' => '0',
            'item' => 'text',
        ], $this->parser->parseCode($code));
    }

    public function testWidgetReplacementCountIsBoundedAndLargeHtmlWidgetsRemainSupported(): void
    {
        $this->handler->shouldReceive('render')->times(100)->andReturn('x');
        $code = '<xe-widget id="demo"></xe-widget>';
        $this->assertSame(str_repeat('x', 100), $this->parser->parseXml(str_repeat($code, 101)));
        $html = str_repeat('한글', 12000);
        $this->assertSame($html, $this->parser->parseCode('<xe-widget id="demo"><content>'.$html.'</content></xe-widget>')['content']);
    }

    /**
     * setUp
     *
     * @return void
     */
    protected function setUp(): void
    {
        $handler = m::mock('Xpressengine\Widget\WidgetHandler');

        $this->handler = $handler;
        $this->parser = new WidgetParser($handler);
        parent::setUp();
    }
}
