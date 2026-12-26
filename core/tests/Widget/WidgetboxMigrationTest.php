<?php

/**
 * Class WidgetboxMigrationTest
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

use PHPUnit\Framework\TestCase;
use Xpressengine\Migrations\WidgetboxMigration;

/**
 * Class WidgetboxMigrationTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetboxMigrationTest extends TestCase
{
    public function test_builds_dashboard_payload(): void
    {
        $rows = WidgetboxMigration::getDefaultDashboard();

        self::assertSame(
            [1, 3],
            array_map(static fn (array $row): int => count($row['cols']), $rows),
        );

        $columns = array_merge(...array_column($rows, 'cols'));

        self::assertSame(
            [12, 4, 4, 4],
            array_map(
                static fn (array $column): int => (int) $column['grid']['md'],
                $columns,
            ),
        );

        $widgets = array_merge(...array_column($columns, 'widgets'));
        $attributes = array_column($widgets, '@attributes');

        self::assertSame(
            [
                'widget/xpressengine@welcomeMessage',
                'widget/xpressengine@userInfo',
                'widget/xpressengine@boardTrend',
                'widget/xpressengine@storageSpace',
            ],
            array_column($attributes, 'id'),
        );

        foreach ($attributes as $widget) {
            self::assertSame($widget['id'].'/skin/xpressengine@default', $widget['skin-id']);
        }
    }
}
