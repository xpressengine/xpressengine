<?php

/**
 * Class BoardTrend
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

use App\Facades\XeCounter;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Xpressengine\Permission\Instance;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugins\Board\Components\Modules\BoardModule;
use Xpressengine\Plugins\Board\Models\Board;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class BoardTrend
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BoardTrend extends AbstractWidget
{
    private const string COMPONENT_ID = 'widget/xpressengine@boardTrend';

    private const string TITLE = '게시글 트렌드 위젯';

    protected static string $id = self::COMPONENT_ID;

    public static function getTitle(): string
    {
        return self::TITLE;
    }

    public function render(): string
    {
        $user = app('auth')->user();

        if (! $user instanceof UserInterface || ! $user->isAdmin()) {
            throw new AccessDeniedHttpException();
        }

        return $this->renderSkin(['viewData' => $this->buildViewData()]);
    }

    private function buildViewData(): array
    {
        $dates = $this->buildDates();
        $posts = $this->fetchRecentPosts();
        $trends = $this->buildTrends($posts, $dates);

        return [
            'list' => $posts,
            'trends' => $trends,
            'dates' => $dates,
        ];
    }

    private function buildDates(): array
    {
        $today = Carbon::today();
        $dates = [];

        for ($i = 6; $i >= 0; --$i) {
            $dates[] = $today->copy()->subDays($i)->format('Y-m-d');
        }

        return $dates;
    }

    private function fetchRecentPosts(): Collection
    {
        if (
            ! class_exists(Board::class)
            || ! class_exists(BoardModule::class)
            || ! app(PluginHandler::class)->isActivated('board')
        ) {
            return collect();
        }

        $site = (string) app(SiteHandler::class)->getCurrentSiteKey();
        $base = Board::query()->where('site_key', $site)->where('type', BoardModule::getId());
        $instances = (clone $base)->distinct()->pluck('instance_id')->filter(
            static fn ($id): bool => is_string($id) && $id !== '' && Gate::allows(
                'access',
                new Instance($id, $site)
            ),
        )->all();

        return $base->whereIn('instance_id', $instances)->visible()
            ->orderBy(Board::CREATED_AT, 'desc')->limit(5)->get();
    }

    private function buildTrends(Collection $posts, array $dates): array
    {
        if ($posts->isEmpty()) {
            return [];
        }

        $site = (string) app(SiteHandler::class)->getCurrentSiteKey();
        $counter = XeCounter::make(app('request'), 'read');
        $logs = $counter->newModel()->newQuery()->where('site_key', $site)
            ->where('counter_name', $counter->getName())->where('counter_option', '')
            ->whereIn('target_id', $posts->pluck('id')->all())
            ->where('created_at', '>=', Carbon::parse($dates[0])->startOfDay())
            ->where('created_at', '<', Carbon::parse($dates[count($dates) - 1])->addDay()->startOfDay())
            ->get();
        $trends = [];

        foreach ($posts as $post) {
            $postTrends = array_fill_keys($dates, 0);

            foreach ($logs->where('target_id', $post->getKey()) as $log) {
                $date = Carbon::parse($log->created_at)->format('Y-m-d');

                if (array_key_exists($date, $postTrends)) {
                    $postTrends[$date] += $log->point;
                }
            }
            $trends[(string) $post->getKey()] = array_values($postTrends);
        }

        return $trends;
    }
}
