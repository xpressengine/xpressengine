<?php

/**
 * Class PresenterLifecycleTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Widget;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Events\Presenter\ColumnContentElementCreated;
use Xpressengine\Widget\Events\Presenter\ContainerContentElementCreated;
use Xpressengine\Widget\Events\Presenter\PresenterRendered;
use Xpressengine\Widget\Events\Presenter\PresenterRenderFinished;
use Xpressengine\Widget\Events\Presenter\PresenterRenderStarting;
use Xpressengine\Widget\Events\Presenter\RowContentElementCreated;
use Xpressengine\Widget\Presenters\BootstrapPresenter;
use Xpressengine\Widget\Presenters\Concerns\AbstractWidgetLayoutPresenter;
use Xpressengine\Widget\Presenters\ContainerPresenter;

/**
 * Class PresenterLifecycleTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PresenterLifecycleTest extends TestCase
{
    /**
     * @var array<int, string>
     */
    private array $events = [];

    public function test_bootstrap_fires_events_for_active_widgets(): void
    {
        $presenter = new BootstrapPresenter([
            [
                'cols' => [
                    [
                        'grid' => [
                            'md' => 6,
                        ],
                        'widgets' => [
                            [
                                '@attributes' => [
                                    'id' => 'widget.one',
                                    'title' => '<strong>title</strong>',
                                ],
                                'body' => '<em>body</em>',
                            ],
                            [
                                '@attributes' => [
                                    'id' => 'widget.two',
                                    'activate' => 'hidden',
                                ],
                                'body' => 'ignored',
                            ],
                        ],
                    ],
                ],
                'options' => [
                    'attributes' => [
                        'class' => 'custom-row',
                    ],
                ],
            ],
        ]);

        $html = $presenter->render();

        self::assertStringContainsString('class="custom-row row"', $html);
        self::assertStringContainsString('class="col-md-6"', $html);
        self::assertStringContainsString('data-id="widget.one"', $html);
        self::assertStringContainsString(
            'data-title="&lt;strong&gt;title&lt;/strong&gt;"',
            $html,
        );
        self::assertStringContainsString('data-body="<em>body</em>"', $html);
        self::assertStringNotContainsString('widget.two', $html);

        self::assertSame(
            [
                PresenterRenderStarting::class,
                ColumnContentElementCreated::class,
                RowContentElementCreated::class,
                PresenterRendered::class,
                PresenterRenderFinished::class,
            ],
            $this->events,
        );
    }

    public function test_container_renders_rows_and_fires_event(): void
    {
        $presenter = new ContainerPresenter([
            [
                'options' => [
                    'fluid' => true,
                ],
                'rows' => [
                    [
                        'cols' => [
                            [
                                'grid' => [
                                    'md' => 12,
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
                                                            'id' => 'widget.nested',
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $html = $presenter->render();

        self::assertStringContainsString('xe-container-fluid', $html);
        self::assertStringContainsString('xe-row', $html);
        self::assertStringContainsString('xe-col-md-12', $html);
        self::assertStringContainsString('xe-col-sm-6', $html);
        self::assertStringContainsString('data-id="widget.nested"', $html);
        self::assertContains(ContainerContentElementCreated::class, $this->events);
    }

    public function test_skips_unsafe_layout_wrapper_attributes(): void
    {
        $presenter = new BootstrapPresenter([
            [
                'cols' => [],
                'options' => [
                    'attributes' => [
                        'aria-label' => 'kept',
                        'data-toggle' => 'xe-page',
                        'data-target' => '#content',
                        'data-url' => '/other',
                        'data-html' => 'true',
                        'data-template' => 'custom',
                        'data-widgetbox-editor' => 'true',
                        'data-edit-url' => '/other',
                        'onclick' => 'alert(1)',
                        'style' => [
                            'color' => 'red',
                            'background-image' => 'url(javascript:alert(1))',
                        ],
                    ],
                ],
            ],
        ]);

        $html = $presenter->render();

        self::assertStringContainsString('aria-label="kept"', $html);

        foreach (['toggle', 'target', 'url', 'html', 'template', 'widgetbox-editor', 'edit-url'] as $attribute) {
            self::assertStringNotContainsString("data-{$attribute}=", $html);
        }
        self::assertStringContainsString('style="color: red;"', $html);
        self::assertStringNotContainsString('onclick', $html);
        self::assertStringNotContainsString('background-image', $html);
        self::assertStringNotContainsString('javascript:', $html);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container;
        $events = new Dispatcher($container);

        $container->instance('app', $container);
        $container->instance('events', $events);

        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        foreach ([
            PresenterRenderStarting::class,
            ColumnContentElementCreated::class,
            RowContentElementCreated::class,
            ContainerContentElementCreated::class,
            PresenterRendered::class,
            PresenterRenderFinished::class,
        ] as $eventClass) {
            $events->listen($eventClass, function (object $event): void {
                $this->events[] = $event::class;
            });
        }

        AbstractWidgetLayoutPresenter::setWidgetCodeGenerator(
            static function (string $widgetId, array $inputs): string {
                return sprintf(
                    '<widget data-id="%s" data-title="%s" data-body="%s"></widget>',
                    $widgetId,
                    $inputs['@'.WidgetAttribute::TITLE] ?? '',
                    $inputs['body'] ?? '',
                );
            },
        );
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }
}
