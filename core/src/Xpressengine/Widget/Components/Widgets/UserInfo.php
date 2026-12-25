<?php

/**
 * Class UserInfo
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Components\Widgets;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class UserInfo
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserInfo extends AbstractWidget
{
    private const string COMPONENT_ID = 'widget/xpressengine@userInfo';

    private const string TITLE = '최근 가입 유저 위젯';

    public static array $ratingWhiteList = [
        Rating::SUPER,
        Rating::MANAGER,
    ];

    protected static string $id = self::COMPONENT_ID;

    public static function getTitle(): string
    {
        return self::TITLE;
    }

    public function render(): string
    {
        $user = auth()->guard()->user();

        if (! $user instanceof UserInterface || ! $user->isAdmin()) {
            throw new AccessDeniedHttpException();
        }

        return $this->renderSkin(['viewData' => $this->buildViewData()]);
    }

    private function buildViewData(): array
    {
        $now = Carbon::now();
        $dates = $this->buildDates($now);
        $startDate = $this->buildStartDate($now);
        $counts = $this->buildInitialCounts($dates);
        $users = $this->fetchRecentUsers($startDate, $now);
        $counts = $this->applyUserCounts($counts, $users);
        $chartData = $this->buildChartData($dates, $counts);

        return [
            'dates' => $dates,
            'chartData' => $chartData,
            'totalNewUsers' => array_sum($chartData),
            'latestUsers' => $users->take(10),
        ];
    }

    private function buildDates(Carbon $now): array
    {
        $dates = [];
        $today = $now->copy()->startOfDay();

        for ($i = 29; $i >= 0; --$i) {
            $dates[] = $today->copy()->subDays($i)->format('Y-m-d');
        }

        return $dates;
    }

    private function buildStartDate(Carbon $now): Carbon
    {
        return $now->copy()->subDays(29)->startOfDay();
    }

    private function buildInitialCounts(array $dates): array
    {
        return array_fill_keys($dates, 0);
    }

    private function applyUserCounts(array $counts, Collection $users): array
    {
        foreach ($users as $user) {
            $createdAt = $user->getAttribute('created_at');

            if (! $createdAt instanceof CarbonInterface) {
                continue;
            }

            $dateStr = $createdAt->format('Y-m-d');

            if (isset($counts[$dateStr])) {
                $counts[$dateStr]++;
            }
        }

        return $counts;
    }

    private function buildChartData(array $dates, array $counts): array
    {
        $chartData = [];

        foreach ($dates as $date) {
            $chartData[] = $counts[$date];
        }

        return $chartData;
    }

    private function fetchRecentUsers(Carbon $startDate, Carbon $now): Collection
    {
        return $this->siteUsers()->whereBetween('created_at', [
            $startDate,
            $now,
        ])
            ->orderByDesc('created_at')->get();
    }

    private function siteUsers(): Builder
    {
        return User::query()->whereHas('groups');
    }
}
