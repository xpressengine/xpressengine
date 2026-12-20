<?php

/**
 * Class WidgetParserTest
 *
 * @category    Test
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Widget;

use Exception;
use Illuminate\Container\Container as Application;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\HtmlString;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container;
use Xpressengine\User\Models\Guest;
use Xpressengine\Widget\Actions\RenderWidgetAction;
use Xpressengine\Widget\Actions\WidgetErrorResponseAction;
use Xpressengine\Widget\Constructs\AbstractWidget;
use Xpressengine\Widget\Stores\WidgetComponentStore;
use Xpressengine\Widget\Stores\WidgetErrorDisplayRatingStore;
use Xpressengine\Widget\WidgetFactory;
use Xpressengine\Widget\WidgetParser;
use Xpressengine\Widget\WidgetXmlSerializer;

/**
 * Class WidgetParserTest
 *
 * @category    Test
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetParserTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private AbstractWidget&MockInterface $widget;

    private PluginRegister&MockInterface $registry;

    private ExceptionHandler&MockInterface $reporter;

    private Factory&MockInterface $view;

    /**
     * @var WidgetParser
     */
    protected $parser;

    /**
     *
     *
     * @return void
     */
    public function test_parse_xml(): void
    {
        $parser = $this->parser;

        $testString = '';
        $resultString = $parser->parseXml($testString);

        $this->assertEquals($testString, $resultString);
    }

    /**
     *
     *
     * @return void
     */
    public function test_parse_xml_hides_reported_errors_from_guests(): void
    {
        $parser = $this->parser;
        $exception = new Exception;
        $this->widget->shouldReceive('render')
            ->twice()
            ->andThrow($exception);

        $this->reporter->shouldReceive('report')
            ->twice()
            ->with($exception);

        $this->view->shouldNotReceive('make');

        $guest = new Guest;

        $testString = '<xe-widget id="xpressengine@iconBar"></xe-widget>';
        $resultString = $parser->parseXml($testString, $guest);

        $this->assertEquals('', $resultString);

        $testString = '<xe-widget id="xpressengine@iconBar"></xe-widget>';
        $resultString = $parser->parseXml($testString, $guest);

        $this->assertEquals('', $resultString);
    }

    /**
     *
     *
     * @return void
     */
    public function test_parse_xml_handler_replace(): void
    {
        $parser = $this->parser;

        $inputs = [
            '@attributes' => [
                'id' => 'xpressengine@iconBar',
            ],
        ];

        $this->widget->shouldReceive('render')
            ->once()
            ->andReturn('<p>widget</p>');

        $testString = '<xe-widget id="xpressengine@iconBar"></xe-widget>';
        $resultString = $parser->parseXml($testString);

        $this->assertSame('<p>widget</p>', $resultString);
        $this->assertSame($inputs, $this->widget->setting());
    }

    /**
     *
     *
     * @return void
     */
    public function test_parse_xml_passes_widget_parameters(): void
    {
        $parser = $this->parser;

        $inputs = [
            '@attributes' => [
                'id' => 'xpressengine@iconBar',
            ],
            'title' => '최근 가입회원',
        ];

        $this->widget->shouldReceive('render')
            ->once()
            ->andReturn('<p>widget</p>');

        $testString = '<xe-widget id="xpressengine@iconBar"><title>최근 가입회원</title></xe-widget>';
        $resultString = $parser->parseXml($testString);

        $this->assertSame('<p>widget</p>', $resultString);
        $this->assertSame($inputs, $this->widget->setting());
    }

    /**
     *
     *
     * @return void
     */
    public function test_parse_xml_replaces_null_with_empty_string(): void
    {
        $parser = $this->parser;

        $this->widget->shouldReceive('render')->once()->andReturnNull();

        $testString = '<xe-widget id="xpressengine@iconBar"></xe-widget>';
        $resultString = $parser->parseXml($testString);

        $this->assertEquals('', $resultString);
    }

    public function test_rejects_declarations_malformed_xml_and_foreign_roots(): void
    {
        foreach ([
            '<!DOCTYPE xe-widget [<!ENTITY text "injected">]><xe-widget id="demo">&text;</xe-widget>',
            '<xe-widget id="demo">',
            '<foreign id="demo"/>',
        ] as $code) {
            $this->assertSame([], $this->parser->parseCode($code));
        }
    }

    public function test_preserves_zero_and_normalizes_locale_list(): void
    {
        $this->assertSame([
            '@attributes' => [
                'id' => 'demo',
                'locale' => [
                    'en',
                    'ko',
                ],
            ],
            'count' => '0',
        ], $this->parser->parseCode(
            '<xe-widget id="demo" locale="en,ko"><count>0</count></xe-widget>'
        ));
    }

    public function test_supports_htmlable_render_results_and_zero(): void
    {
        $this->widget->shouldReceive('render')->twice()
            ->andReturn(new HtmlString('<strong>widget</strong>'), '0');

        $code = '<xe-widget id="demo"></xe-widget>';

        $this->assertSame('<strong>widget</strong>', $this->parser->parseXml($code));
        $this->assertSame('0', $this->parser->parseXml($code));
    }

    public function test_xml_serializer_round_trips_html_unicode_and_unsafe_names(): void
    {
        $payload = '<p title="한글">Café & tea</p>';
        $code = (new WidgetXmlSerializer)->serialize('xe-widget', [
            '@id' => 'demo',
            'content' => $payload,
            'count' => 0,
            'bad><script' => 'text',
        ]);

        $this->assertStringNotContainsString('<script', $code);
        $this->assertSame([
            '@attributes' => [
                'id' => 'demo',
            ],
            'content' => $payload,
            'count' => '0',
            'item' => 'text',
        ], $this->parser->parseCode($code));
    }

    public function test_replacement_limit_still_allows_large_html_widgets(): void
    {
        $this->widget->shouldReceive('render')->times(100)->andReturn('x');

        $code = '<xe-widget id="demo"></xe-widget>';

        $this->assertSame(
            str_repeat('x', 100),
            $this->parser->parseXml(str_repeat($code, 101))
        );

        $html = str_repeat('한글', 12_000);

        $this->assertSame(
            $html,
            $this->parser->parseCode('<xe-widget id="demo"><content>'.$html.'</content></xe-widget>')['content'],
        );
    }

    public function test_parser_renders_both_self_closing_and_paired_widget_tags(): void
    {
        $this->registry->shouldReceive('get')
            ->twice()
            ->with('widget/test@self')
            ->andReturn($this->widget::class);

        $this->widget->shouldReceive('render')
            ->twice()
            ->andReturn('<b>rendered</b>');

        $this->assertSame('<b>rendered</b><b>rendered</b>', $this->parser->parseXml(
            '<xe-widget id="widget/test@self"/><xe-widget id="widget/test@self"></xe-widget>',
        ));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->widget = m::mock(AbstractWidget::class);
        $this->widget->makePartial();

        $this->registry = m::mock(PluginRegister::class);
        $this->registry->shouldReceive('get')
            ->with('widget/xpressengine@iconBar')
            ->andReturn($this->widget::class);
        $this->registry->shouldReceive('get')
            ->with('widget/demo')
            ->andReturn($this->widget::class);

        $this->reporter = m::mock(ExceptionHandler::class);
        $this->view = m::mock(Factory::class);
        $app = new Application;
        $app->bind($this->widget::class, function ($app, array $parameters) {
            $this->widget->setting($parameters['config']);

            return $this->widget;
        });

        $this->parser = new WidgetParser(
            new RenderWidgetAction(new WidgetFactory(
                new WidgetComponentStore($this->registry),
                $app,
            )),
            new WidgetErrorResponseAction($this->reporter, $this
                ->view, new WidgetErrorDisplayRatingStore(new Container)),
        );
    }
}
