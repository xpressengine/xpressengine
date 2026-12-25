<?php

/**
 * Class BoardTrendTest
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

use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Widget\Components\Widgets\BoardTrend;

/**
 * Class BoardTrendTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BoardTrendTest extends TestCase
{
    public function test_build_dates_returns_seven_day_window(): void
    {
        $widget = new BoardTrend();
        $method = new ReflectionMethod($widget, 'buildDates');

        /** @var array<int, string> $dates */
        $dates = $method->invoke($widget);

        self::assertCount(7, $dates);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $dates[0]);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $dates[6]);
    }

    public function test_no_posts_yield_empty_trends(): void
    {
        $widget = new BoardTrend();

        $datesMethod = new ReflectionMethod($widget, 'buildDates');

        /** @var array<int, string> $dates */
        $dates = $datesMethod->invoke($widget);

        $trendsMethod = new ReflectionMethod($widget, 'buildTrends');

        /** @var array<int, array<int, int|float>> $trends */
        $trends = $trendsMethod->invoke($widget, new Collection(), $dates);

        self::assertSame([], $trends);
    }
}
