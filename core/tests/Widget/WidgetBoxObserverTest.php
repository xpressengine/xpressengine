<?php

/**
 * Class WidgetBoxObserverTest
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
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use stdClass;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Consts\WidgetLayout;
use Xpressengine\Widget\Models\Observers\PresenterContainerPolicyObserver;
use Xpressengine\Widget\Models\Observers\WidgetBoxHistoryObserver;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Presenters\ContainerPresenter;
use Xpressengine\Widget\Presenters\XEUIPresenter;

/**
 * Class WidgetBoxObserverTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxObserverTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_enabling_containers_wraps_content(): void
    {
        $rows = [
            [
                'cols' => [
                    [
                        'grid' => [
                            'md' => 12,
                        ],
                    ],
                ],
                'options' => [],
            ],
        ];

        $widgetBox = new WidgetBox();

        $widgetBox->setRawAttributes([
            WidgetBoxField::ID => 'box',
            WidgetBoxField::SITE_KEY => 'site',
            WidgetBoxField::CONTENT => json_encode(
                $rows,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
            WidgetBoxField::OPTIONS => json_encode(
                [
                    WidgetBoxField::PRESENTER => XEUIPresenter::class,
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
        ], true);

        $widgetBox->setAttribute(WidgetBoxField::CONTENT, $rows);

        $widgetBox->setAttribute(
            WidgetBoxField::OPTIONS,
            [
                WidgetBoxField::PRESENTER => ContainerPresenter::class,
            ],
        );

        (new PresenterContainerPolicyObserver())->saving($widgetBox);

        self::assertSame(
            [
                WidgetBoxField::PRESENTER => ContainerPresenter::class,
                WidgetBoxField::SUPPORT_CONTAINER => true,
            ],
            $widgetBox->getOptions(),
        );

        self::assertSame(
            [
                [
                    'rows' => $rows,
                    'options' => [],
                ],
            ],
            $widgetBox->getAttribute(WidgetBoxField::CONTENT),
        );
    }

    public function test_disabling_containers_unwraps_content(): void
    {
        $rows = [
            [
                'cols' => [
                    [
                        'grid' => [
                            'md' => 12,
                        ],
                    ],
                ],
                'options' => [],
            ],
        ];

        $containers = [
            [
                'rows' => $rows,
                'options' => [],
            ],
        ];

        $widgetBox = new WidgetBox();

        $widgetBox->setRawAttributes([
            WidgetBoxField::ID => 'box',
            WidgetBoxField::SITE_KEY => 'site',
            WidgetBoxField::CONTENT => json_encode(
                $containers,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
            WidgetBoxField::OPTIONS => json_encode(
                [
                    WidgetBoxField::PRESENTER => ContainerPresenter::class,
                    WidgetBoxField::SUPPORT_CONTAINER => true,
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
        ], true);

        $widgetBox->setAttribute(WidgetBoxField::CONTENT, $containers);

        $widgetBox->setAttribute(
            WidgetBoxField::OPTIONS,
            [
                WidgetBoxField::PRESENTER => XEUIPresenter::class,
            ],
        );

        (new PresenterContainerPolicyObserver())->saving($widgetBox);

        self::assertSame(
            [
                WidgetBoxField::PRESENTER => XEUIPresenter::class,
                WidgetBoxField::SUPPORT_CONTAINER => false,
            ],
            $widgetBox->getOptions(),
        );

        self::assertSame($rows, $widgetBox->getAttribute(WidgetBoxField::CONTENT));
    }

    public function test_widget_history_uses_original_json(): void
    {
        $widgetBox = new WidgetBox();

        $widgetBox->setRawAttributes(
            [
                WidgetBoxField::ID => 'box',
                WidgetBoxField::SITE_KEY => 'site',
                WidgetBoxField::CONTENT => '{"rows":[{"cols":[]}]}',
                WidgetBoxField::OPTIONS => '{"presenter":"example"}',
            ],
            true,
        );

        $observer = new WidgetBoxHistoryObserver();
        $reflection = new ReflectionMethod($observer, 'getHistoryStoredData');

        $storedData = $reflection->invoke($observer, $widgetBox);

        self::assertSame(
            [
                WidgetBoxField::SITE_KEY => 'site',
                WidgetBoxField::CONTENT => [
                    'rows' => [
                        [
                            'cols' => [],
                        ],
                    ],
                ],
                WidgetBoxField::OPTIONS => [
                    WidgetBoxField::PRESENTER => 'example',
                ],
                WidgetBoxField::WIDGETBOX_ID => 'box',
            ],
            $storedData,
        );
    }

    public function test_normalizes_legacy_rows_and_containers(): void
    {
        $legacyRows = [
            [
                [
                    WidgetLayout::GRID => [
                        'md' => 12,
                    ],
                    WidgetLayout::WIDGETS => [],
                ],
            ],
        ];

        $widgetBox = new WidgetBox();
        $widgetBox->setAttribute(WidgetBoxField::CONTENT, [$legacyRows]);

        $widgetBox->setAttribute(
            WidgetBoxField::OPTIONS,
            [
                WidgetBoxField::PRESENTER => ContainerPresenter::class,
            ],
        );

        self::assertSame(
            [
                [
                    WidgetLayout::ROWS => [
                        [
                            WidgetLayout::COLS => [
                                [
                                    WidgetLayout::GRID => [
                                        'md' => 12,
                                    ],
                                    WidgetLayout::WIDGETS => [],
                                ],
                            ],
                            WidgetLayout::OPTIONS => [],
                        ],
                    ],
                    WidgetLayout::OPTIONS => [],
                ],
            ],
            $widgetBox->getContent(),
        );
    }

    public function test_non_container_flattens_containers_to_rows(): void
    {
        $widgetBox = new WidgetBox();

        $widgetBox->setAttribute(
            WidgetBoxField::CONTENT,
            [
                [
                    WidgetLayout::ROWS => [
                        [
                            [
                                WidgetLayout::GRID => [
                                    'md' => 12,
                                ],
                                WidgetLayout::WIDGETS => [],
                            ],
                        ],
                    ],
                    WidgetLayout::OPTIONS => [],
                ],
            ],
        );

        $widgetBox->setAttribute(
            WidgetBoxField::OPTIONS,
            [
                WidgetBoxField::PRESENTER => XEUIPresenter::class,
            ],
        );

        self::assertSame(
            [
                [
                    WidgetLayout::COLS => [
                        [
                            WidgetLayout::GRID => [
                                'md' => 12,
                            ],
                            WidgetLayout::WIDGETS => [],
                        ],
                    ],
                    WidgetLayout::OPTIONS => [],
                ],
            ],
            $widgetBox->getContent(),
        );
    }

    public function test_widget_box_returns_normalized_site_key(): void
    {
        $widgetBox = new WidgetBox();
        $widgetBox->setAttribute(WidgetBoxField::SITE_KEY, ' site ');

        self::assertSame('site', $widgetBox->getSiteKey());
    }

    public function test_deletes_matching_widget_history(): void
    {
        $schema = Mockery::mock();
        $schema->shouldReceive('hasTable')
            ->once()
            ->with('widgetbox_history')
            ->andReturn(true);
        Schema::swap($schema);

        /** @var stdClass&MockInterface $query */
        $query = Mockery::mock(stdClass::class);
        $query->shouldReceive('where')
            ->once()
            ->with(WidgetBoxField::WIDGETBOX_ID, 'box')
            ->andReturnSelf();
        $query->shouldReceive('where')
            ->once()
            ->with(WidgetBoxField::SITE_KEY, 'site')
            ->andReturnSelf();
        $query->shouldReceive('delete')
            ->once();

        $database = Mockery::mock();
        $database->shouldReceive('table')
            ->once()
            ->with('widgetbox_history')
            ->andReturn($query);
        DB::swap($database);

        $widgetBox = new WidgetBox();
        $widgetBox->setAttribute(WidgetBoxField::ID, 'box');
        $widgetBox->setAttribute(WidgetBoxField::SITE_KEY, 'site');

        /** @var ConnectionResolverInterface&MockInterface $resolver */
        $resolver = Mockery::mock(\Illuminate\Database\ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($database);

        $database->shouldReceive('getSchemaBuilder')->andReturn($schema);

        $previous = WidgetBox::getConnectionResolver();

        WidgetBox::setConnectionResolver($resolver);

        try {
            (new WidgetBoxHistoryObserver())->deleted($widgetBox);
        } finally {
            if ($previous === null) {
                WidgetBox::unsetConnectionResolver();
            } else {
                WidgetBox::setConnectionResolver($previous);
            }
        }

        self::addToAssertionCount(1);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container();
        $container->instance('app', $container);
        $container->instance('db', Mockery::mock());
        $container->instance('db.schema', Mockery::mock());

        Container::setInstance($container);
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }
}
