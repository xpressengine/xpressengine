<?php

/**
 * Class WidgetLayoutSecurityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Widget;

use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Spatie\Html\Elements\Element;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Widget\Events\Presenter\ColumnContentElementCreated;
use Xpressengine\Widget\Events\Presenter\ContainerContentElementCreated;
use Xpressengine\Widget\Events\Presenter\PresenterRendered;
use Xpressengine\Widget\Events\Presenter\PresenterRenderFinished;
use Xpressengine\Widget\Events\Presenter\PresenterRenderStarting;
use Xpressengine\Widget\Events\Presenter\RowContentElementCreated;
use Xpressengine\Widget\Presenters\Concerns\AbstractWidgetLayoutPresenter;
use Xpressengine\Widget\Presenters\ContainerPresenter;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\WidgetParser;
use Xpressengine\Widget\WidgetXmlSerializer;

/**
 * Class WidgetLayoutSecurityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetLayoutSecurityTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_blocks_layout_events_and_executable_styles(): void
    {
        $presenter = new AttributeRenderingPresenter([]);

        $html = $presenter->attributes([
            'onclick' => 'alert(1)',
            'title' => '\" onmouseover=\"alert(2)',
            'style' => [
                'color' => 'red',
                'background' => 'url(javascript:alert(3))',
            ],
            'aria-label' => '한글 & text',
            'data-label' => 'ignored',
        ]);

        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('url(', $html);
        $this->assertStringContainsString('style="color: red;"', $html);
        $this->assertStringContainsString('aria-label="한글 &amp; text"', $html);
        $this->assertStringNotContainsString('data-label=', $html);
        $this->assertStringNotContainsString('" onmouseover="', $html);
    }

    public function test_keeps_valid_columns_beside_bad_siblings(): void
    {
        $presenter = new XEUIPresenter([
            null,
            'invalid row',
            [
                'cols' => [
                    null,
                    'invalid column',
                    [
                        'grid' => [
                            'md' => 12,
                        ],
                        'options' => null,
                        'widgets' => [
                            null,
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertStringContainsString('xe-col-md-12', $presenter->render());
    }

    public function test_bad_grid_and_root_columns_keep_siblings(): void
    {
        $presenter = new XEUIPresenter([
            [
                'grid' => [
                    'md' => '6',
                    'sm' => [],
                    'lg' => 13,
                ],
                'widgets' => [],
                'options' => [
                    'attributes' => 'invalid',
                ],
            ],
            [
                'grid' => [
                    'md' => 12,
                ],
                'widgets' => [],
            ],
        ]);

        $html = $presenter->render();

        $this->assertStringContainsString('xe-col-md-6', $html);
        $this->assertStringContainsString('xe-col-md-12', $html);
        $this->assertStringNotContainsString('xe-col-sm-', $html);
        $this->assertStringNotContainsString('xe-col-lg-', $html);

        $container = new ContainerPresenter([
            [
                'rows' => [],
                'options' => [
                    'fluid' => 'false',
                    'attributes' => 'invalid',
                ],
            ],
        ]);

        $this->assertStringContainsString('class="xe-container"', $container->render());
        $this->assertStringNotContainsString('xe-container-fluid', $container->render());
    }

    public function test_bad_rows_preserve_siblings_and_attributes(): void
    {
        $presenter = new ContainerPresenter([
            [
                'options' => [
                    'attributes' => [],
                    'fluid' => true,
                ],
                'rows' => [
                    [
                        'cols' => false,
                        'options' => [
                            'attributes' => [
                                'id' => 'invalid',
                            ],
                        ],
                    ],
                    [
                        'cols' => [
                            [
                                'grid' => [
                                    'md' => 6,
                                ],
                            ],
                        ],
                        'options' => [
                            'attributes' => [
                                'id' => 'valid',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertSame(
            '<div><div class="xe-row"></div><div class="xe-row" id="valid"><div class="xe-col-md-6"></div></div></div>',
            $presenter->render(),
        );
    }

    public function test_nested_active_leaves_use_raw_settings(): void
    {
        $generator = new ReflectionProperty(XEUIPresenter::class, 'generator');
        $previous = $generator->getValue();

        $widget = [
            '@attributes' => [
                'id' => ' html ',
                'title' => '한글 & Café',
            ],
            'content' => '<b>text</b>',
        ];

        $presenter = new XEUIPresenter([
            [
                'grid' => [
                    'md' => 12,
                ],
                'widgets' => [
                    $widget,
                ],
                'rows' => [
                    [
                        'cols' => [
                            [
                                'grid' => [
                                    'sm' => 6,
                                ],
                                'widgets' => [
                                    [
                                        '@attributes' => [
                                            'id' => 'hidden',
                                            'activate' => 'deactivate',
                                        ],
                                    ],
                                    $widget,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        try {
            XEUIPresenter::setWidgetCodeGenerator(function (string $id, array $inputs): string {
                $this->assertSame('html', $id);
                $this->assertSame(' html ', $inputs['@id']);
                $this->assertSame('한글 &amp; Café', $inputs['@title']);

                return $inputs['content'];
            });

            $this->assertSame(
                '<div class="xe-row"><div class="xe-col-md-12"><div class="xe-row">'
                .'<div class="xe-col-sm-6"><b>text</b></div></div></div></div>',
                $presenter->render(),
            );
        } finally {
            $generator->setValue(null, $previous);
        }
    }

    public function test_lifecycle_exposes_render_order(): void
    {
        $previous = Facade::getFacadeApplication();
        $container = new Container;
        $events = new Dispatcher($container);
        $container->instance('events', $events);

        Facade::clearResolvedInstance('events');
        Facade::setFacadeApplication($container);

        $seen = [];
        $events->listen('*', function ($name, $payload) use (&$seen) {
            $event = $payload[0];
            $seen[] = $event::class;

            if ($event instanceof ColumnContentElementCreated || $event instanceof RowContentElementCreated) {
                $this->assertInstanceOf(Element::class, $event->element);
                $this->assertStringContainsString(
                    'xe-col-md-12',
                    $event->element->render()->toHtml(),
                );
            }
        });

        try {
            $presenter = new ContainerPresenter([
                [
                    'rows' => [
                        [
                            'cols' => [
                                [
                                    'grid' => [
                                        'md' => 12,
                                    ],
                                    'widgets' => [],
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

            $this->assertStringContainsString('xe-col-md-12', $presenter->render());

            $this->assertSame(
                [
                    PresenterRenderStarting::class,
                    ColumnContentElementCreated::class,
                    RowContentElementCreated::class,
                    ContainerContentElementCreated::class,
                    PresenterRendered::class,
                    PresenterRenderFinished::class,
                ],
                $seen,
            );
        } finally {
            Facade::clearResolvedInstance('events');
            Facade::setFacadeApplication($previous);
        }
    }

    public function test_html_round_trip_escapes_xml_once(): void
    {
        $generator = new ReflectionProperty(
            AbstractWidgetLayoutPresenter::class,
            'generator',
        );

        $previous = $generator->getValue();
        $app = new Container;
        $app->instance(ContainerContract::class, $app);
        $app->instance(PluginRegister::class, Mockery::mock(PluginRegister::class));
        $app->instance(ExceptionHandler::class, Mockery::mock(ExceptionHandler::class));
        $app->instance(Factory::class, Mockery::mock(Factory::class));
        $parser = $app->make(WidgetParser::class);
        $serializer = new WidgetXmlSerializer;
        $presenter = new WidgetRenderingPresenter([]);

        try {
            AbstractWidgetLayoutPresenter::setWidgetCodeGenerator(fn ($id, $inputs) => $serializer->serialize(
                'xe-widget',
                $inputs,
            ));

            $payload = [
                '@attributes' => [
                    'id' => 'html',
                    'title' => 'Café 한글',
                ],
                'content' => '<strong>한글 & Café</strong>',
            ];

            $this->assertSame($payload, $parser->parseCode($presenter->widget($payload)));
        } finally {
            $generator->setValue(null, $previous);
        }
    }
}

/**
 * Class AttributeRenderingPresenter
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class AttributeRenderingPresenter extends XEUIPresenter
{
    public function attributes(array $options): string
    {
        return $this->setElementAttributes(Element::withTag('div'), $options)
            ->render()
            ->toHtml();
    }
}

/**
 * Class WidgetRenderingPresenter
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class WidgetRenderingPresenter extends XEUIPresenter
{
    public function widget(array $payload): string
    {
        return $this->renderWidget($payload);
    }
}
