<?php

/**
 * Class WidgetBoxTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Widget;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Tests\Database\ModelTestCase;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Models\WidgetBoxHistory;
use Xpressengine\Widget\Presenters\ContainerPresenter;
use Xpressengine\Widget\Presenters\HTMLPresenter;
use Xpressengine\Widget\Presenters\XEUIPresenter;

require_once __DIR__.'/../Database/ModelTestCase.php';

/**
 * Class WidgetBoxTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class WidgetBoxTest extends ModelTestCase
{
    public function test_same_id_isolates_content_and_history_by_site(): void
    {
        $attributes = [
            'id' => 'shared',
            'title' => 'Layout',
            'content' => [],
            'options' => [
                'presenter' => XEUIPresenter::class,
            ],
        ];

        $first = WidgetBox::create(['site_key' => 'default'] + $attributes);
        $second = WidgetBox::create(['site_key' => 'second'] + $attributes);

        $second->update([
            'content' => [
                [
                    'cols' => [
                        2,
                    ],
                ],
            ],
        ]);

        $first->update([
            'content' => [
                [
                    'cols' => [
                        1,
                    ],
                ],
            ],
        ]);

        $migration = new WidgetboxMigration();
        $migration->install();

        $migration->update();

        $this->assertTrue($migration->checkUpdated());

        $this->assertSame(
            [
                [
                    'cols' => [
                        1,
                    ],
                ],
            ],
            $first->refresh()->content,
        );

        $this->assertSame(
            [
                [
                    'cols' => [
                        2,
                    ],
                ],
            ],
            $second->fresh()->content,
        );

        $this->assertSame(1, WidgetBoxHistory::whereWidgetbox($first)->count());
        $this->assertSame(1, WidgetBoxHistory::whereWidgetbox($second)->count());

        $first->delete();

        $this->assertNull(WidgetBox::where('site_key', 'default')->find('shared'));
        $this->assertSame('second', $second->refresh()->site_key);
        $this->assertSame(0, WidgetBoxHistory::whereWidgetbox($first)->count());
        $this->assertSame(1, WidgetBoxHistory::whereWidgetbox($second)->count());
    }

    public function test_update_and_delete_reject_missing_site_key(): void
    {
        $box = WidgetBox::create([
            'id' => 'shared',
            'site_key' => 'second',
            'title' => 'Original',
            'content' => [],
            'options' => [
                'presenter' => XEUIPresenter::class,
            ],
        ]);

        foreach ([
            'update',
            'delete',
        ] as $operation) {
            $partial = WidgetBox::select('id', 'content', 'options')->findOrFail($box->id);

            try {
                if ($operation === 'update') {
                    $partial->update([
                        'content' => [
                            [
                                'cols' => [
                                    1,
                                ],
                            ],
                        ],
                    ]);
                } else {
                    $partial->delete();
                }

                $this->fail('Missing site key accepted for '.$operation);
            } catch (LogicException $e) {
                $this->assertStringContainsString('site_key', $e->getMessage());
            }
        }

        $this->assertSame([], $box->refresh()->content);

        $this->assertSame(0, WidgetBoxHistory::count());
    }

    public function test_legacy_site_collision_blocks_backfill(): void
    {
        Schema::drop('widgetbox');

        Schema::create('widgetbox', function (Blueprint $table) {
            $table->string('id', 100);
            $table->string('site_key', 50)->nullable();
            $table->string('title');
        });

        $boxes = Schema::getConnection()->table('widgetbox');

        $boxes->insert([
            [
                'id' => 'dashboard',
                'site_key' => null,
                'title' => 'Legacy',
            ],
            [
                'id' => 'dashboard',
                'site_key' => 'default',
                'title' => 'Current',
            ],
        ]);

        $migration = new WidgetboxMigration();

        try {
            $migration->update();

            $this->fail('Conflicting widgets should not be merged.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Duplicate widgetbox', $e->getMessage());
        }

        $this->assertSame('Legacy', (clone $boxes)->whereNull('site_key')->value('title'));

        (clone $boxes)->where('title', 'Current')
            ->update(['site_key' => 'second']);

        $migration->update();
        $migration->update();

        $this->assertTrue($migration->checkUpdated());

        $this->assertSame(
            [
                'default' => 'Legacy',
                'second' => 'Current',
            ],
            $boxes
                ->orderBy('site_key')
                ->pluck('title', 'site_key')
                ->all(),
        );
    }

    #[DataProvider('layouts')]
    public function test_presenter_change_preserves_rows_and_history(
        $from,
        $to,
        $original,
        $expected,
    ): void {
        $options = [
            'presenter' => $from,
            'supportContainer' => $from::SUPPORT_CONTAINER,
        ];

        $box = WidgetBox::create([
            'id' => 'layout-'.bin2hex(random_bytes(8)),
            'site_key' => 'default',
            'title' => 'Layout',
            'content' => $original,
            'options' => $options,
        ]);

        $box->options = array_merge($options, ['presenter' => $to]);
        $box->title = 'Updated';
        $box->save();
        $box->refresh();

        $this->assertSame($expected, $box->content);
        $this->assertSame($to::SUPPORT_CONTAINER, $box->options['supportContainer']);

        $history = WidgetBoxHistory::where('widgetbox_id', $box->id)->get();

        $this->assertCount($from === $to ? 0 : 1, $history);

        if ($from !== $to) {
            $this->assertSame($original, $history->first()->content);
            $this->assertSame($options, $history->first()->options);
        }
    }

    public function test_dashboard_normalization_keeps_widgets(): void
    {
        $expectedRows = WidgetboxMigration::getDefaultDashboard();
        $legacyRows = array_column($expectedRows, 'cols');

        $box = WidgetBox::create([
            'id' => 'default-dashboard',
            'title' => 'Dashboard',
            'site_key' => 'site-a',
            'content' => $legacyRows,
        ]);

        $this->assertSame($expectedRows, $box->fresh()->content);
    }

    public function test_output_presenter_cannot_replace_renderer(): void
    {
        $box = new WidgetBox([
            'content' => [
                [
                    'cols' => [
                        [
                            'grid' => [
                                'md' => 12,
                            ],
                        ],
                    ],
                ],
            ],
            'options' => [
                'presenter' => HTMLPresenter::class,
            ],
        ]);

        $class = $box->getPresenter();
        $presenter = new $class($box->getContent(), $box->getOptions());

        $this->assertStringContainsString('xe-col-md-12', $presenter->render());
    }

    public function test_creation_repairs_old_presenter_and_columns(): void
    {
        $column = [
            'grid' => [
                'md' => 12,
            ],
            'widgets' => [],
        ];

        $box = WidgetBox::create([
            'id' => 'legacy-layout',
            'title' => 'Legacy layout',
            'site_key' => 'site-a',
            'content' => [
                $column,
            ],
            'options' => [
                'presenter' => 'UnavailablePresenter',
                'custom' => 'kept',
            ],
        ]);

        $this->assertSame(
            [
                [
                    'cols' => [
                        $column,
                    ],
                    'options' => [],
                ],
            ],
            $box->fresh()->content,
        );

        $this->assertSame(XEUIPresenter::class, $box->options['presenter']);
        $this->assertSame('kept', $box->options['custom']);
        $this->assertSame('site-a', $box->site_key);
        $this->assertFalse(WidgetBoxHistory::whereWidgetbox($box)->exists());
    }

    public static function layouts()
    {
        $row = XEUIPresenter::class;
        $container = ContainerPresenter::class;

        $rows = [
            [
                'cols' => [
                    1,
                ],
            ],
            [
                'cols' => [
                    2,
                ],
            ],
        ];

        $containers = [
            [
                'rows' => [
                    $rows[0],
                ],
            ],
            [
                'rows' => [
                    $rows[1],
                ],
            ],
        ];

        return [
            'enable' => [
                $row,
                $container,
                $rows,
                [
                    [
                        'rows' => $rows,
                        'options' => [],
                    ],
                ],
            ],
            'disable' => [
                $container,
                $row,
                $containers,
                $rows,
            ],
            'keep rows' => [
                $row,
                $row,
                $rows,
                $rows,
            ],
            'keep containers' => [
                $container,
                $container,
                $containers,
                $containers,
            ],
            'empty enable' => [
                $row,
                $container,
                [],
                [],
            ],
            'empty disable' => [
                $container,
                $row,
                [],
                [],
            ],
            'empty rows' => [
                $row,
                $row,
                [],
                [],
            ],
            'empty containers' => [
                $container,
                $container,
                [],
                [],
            ],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        (new WidgetboxMigration())->install();
    }
}
