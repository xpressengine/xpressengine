<?php
/**
 * WidgetBoxTest.php
 *
 * PHP version 7
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace Xpressengine\Tests\Widget;

use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Tests\Database\ModelTestCase;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Models\WidgetBoxHistory;
use Xpressengine\Widget\Presenters\ContainerPresenter;
use Xpressengine\Widget\Presenters\XEUIPresenter;

require_once __DIR__.'/../Database/ModelTestCase.php';

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class WidgetBoxTest extends ModelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new WidgetboxMigration())->install();
    }

    public function testSameIdHasIndependentContentAndHistoryPerSite()
    {
        $attributes = [
            'id' => 'shared',
            'title' => 'Layout',
            'content' => [],
            'options' => ['presenter' => XEUIPresenter::class],
        ];
        $first = WidgetBox::create(['site_key' => 'default'] + $attributes);
        $second = WidgetBox::create(['site_key' => 'second'] + $attributes);
        $second->update(['content' => [['cols' => [2]]]]);
        $first->update(['content' => [['cols' => [1]]]]);

        $migration = new WidgetboxMigration();
        $migration->install();
        $migration->update();

        $this->assertTrue($migration->checkUpdated());
        $this->assertSame([['cols' => [1]]], $first->refresh()->content);
        $this->assertSame([['cols' => [2]]], $second->fresh()->content);
        $this->assertSame(1, WidgetBoxHistory::whereWidgetbox($first)->count());
        $this->assertSame(1, WidgetBoxHistory::whereWidgetbox($second)->count());

        $first->delete();

        $this->assertNull(WidgetBox::where('site_key', 'default')->find('shared'));
        $this->assertSame('second', $second->refresh()->site_key);
        $this->assertSame(0, WidgetBoxHistory::whereWidgetbox($first)->count());
        $this->assertSame(1, WidgetBoxHistory::whereWidgetbox($second)->count());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('layouts')]
    public function testPresenterChangePreservesRowsAndHistory($from, $to, $original, $expected)
    {
        $options = ['presenter' => $from, 'supportContainer' => $from::SUPPORT_CONTAINER];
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

    public static function layouts()
    {
        $row = XEUIPresenter::class;
        $container = ContainerPresenter::class;
        $rows = [['cols' => [1]], ['cols' => [2]]];
        $containers = [['rows' => [$rows[0]]], ['rows' => [$rows[1]]]];

        return [
            'enable' => [$row, $container, $rows, [['rows' => $rows, 'options' => []]]],
            'disable' => [$container, $row, $containers, $rows],
            'keep rows' => [$row, $row, $rows, $rows],
            'keep containers' => [$container, $container, $containers, $containers],
            'empty enable' => [$row, $container, [], []],
            'empty disable' => [$container, $row, [], []],
            'empty rows' => [$row, $row, [], []],
            'empty containers' => [$container, $container, [], []],
        ];
    }
}
