<?php

/**
 * Class UserInfoTest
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

use Carbon\Carbon;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Widget\Components\Widgets\UserInfo;

/**
 * Class UserInfoTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserInfoTest extends TestCase
{
    public function test_build_dates_returns_thirty_day_window(): void
    {
        $widget = new UserInfo();
        $method = new ReflectionMethod($widget, 'buildDates');

        /** @var array<int, string> $dates */
        $dates = $method->invoke($widget, Carbon::parse('2025-03-01'));

        self::assertCount(30, $dates);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $dates[0]);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $dates[29]);
    }

    public function test_empty_days_start_at_zero(): void
    {
        $widget = new UserInfo();

        $datesMethod = new ReflectionMethod($widget, 'buildDates');

        /** @var array<int, string> $dates */
        $dates = $datesMethod->invoke($widget, Carbon::now());

        $countsMethod = new ReflectionMethod($widget, 'buildInitialCounts');

        /** @var array<string, int> $counts */
        $counts = $countsMethod->invoke($widget, $dates);

        self::assertCount(30, $counts);
        self::assertArrayHasKey($dates[0], $counts);
        self::assertSame(array_fill_keys($dates, 0), $counts);
    }

    public function test_apply_user_counts_increments_matching_day(): void
    {
        $widget = new UserInfo();

        $datesMethod = new ReflectionMethod($widget, 'buildDates');

        /** @var array<int, string> $dates */
        $dates = $datesMethod->invoke($widget, Carbon::now());

        $countsMethod = new ReflectionMethod($widget, 'buildInitialCounts');

        /** @var array<string, int> $counts */
        $counts = $countsMethod->invoke($widget, $dates);

        $targetDate = $dates[0];
        $user = new class (Carbon::createFromFormat('Y-m-d H:i:s', $targetDate.' 10:00:00')) {
            public function __construct(private Carbon $createdAt)
            {
            }

            public function getAttribute(string $key): mixed
            {
                return $key === 'created_at' ? $this->createdAt : null;
            }
        };

        $users = new Collection([$user]);

        $applyMethod = new ReflectionMethod($widget, 'applyUserCounts');

        /** @var array<string, int> $updatedCounts */
        $updatedCounts = $applyMethod->invoke($widget, $counts, $users);

        self::assertSame($counts[$targetDate] + 1, $updatedCounts[$targetDate]);
    }

    public function test_build_chart_data_preserves_date_order(): void
    {
        $widget = new UserInfo();

        $dates = [
            '2026-06-01',
            '2026-06-02',
            '2026-06-03',
        ];

        $counts = [
            '2026-06-01' => 2,
            '2026-06-02' => 4,
            '2026-06-03' => 6,
        ];

        $method = new ReflectionMethod($widget, 'buildChartData');

        /** @var array<int, int> $chartData */
        $chartData = $method->invoke($widget, $dates, $counts);

        self::assertSame([2, 4, 6], $chartData);
    }
}
