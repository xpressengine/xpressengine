<?php

/**
 * Class RecentMembersIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Site\SiteHandler;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Components\Widgets\UserInfo;

/**
 * Class RecentMembersIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RecentMembersIntegrationTest extends ApplicationUserTestCase
{
    public function test_counts_site_memberships_over_30_days(): void
    {
        $this->actingAs($this->user(Rating::SUPER));

        $sites = app(SiteHandler::class);
        $previous = $sites->getCurrentSite();
        $siteKey = 'widget-'.Str::random(8);

        DB::table('site')->insert([
            'site_key' => $siteKey,
            'host' => $siteKey.'.test',
        ]);

        $sites->setCurrentSite($sites->findBy('site_key', $siteKey));

        Carbon::setTestNow(Carbon::parse('2026-12-18 12:00:00'));

        try {
            $groups = [];

            foreach ([
                $siteKey,
                $siteKey,
                'other-site',
            ] as $index => $key) {
                $groups[$index] = (string) Str::uuid();

                DB::table('user_group')->insert([
                    'id' => $groups[$index],
                    'name' => 'Group'.$index,
                    'description' => '',
                    'order' => $index,
                    'site_key' => $key,
                ]);
            }

            $recent = $this->user();
            $boundary = $this->user();
            $otherSite = $this->user();
            $ungrouped = $this->user();
            $old = $this->user();
            $future = $this->user();

            foreach ([
                $recent,
                $otherSite,
                $ungrouped,
            ] as $user) {
                DB::table('user')
                    ->where('id', $user->id)
                    ->update(['created_at' => '2026-12-18 10:00:00']);
            }

            DB::table('user')
                ->where('id', $boundary->id)
                ->update(['created_at' => '2026-11-19 00:00:00']);

            DB::table('user')
                ->where('id', $old->id)
                ->update(['created_at' => '2026-11-18 23:59:59']);

            DB::table('user')
                ->where('id', $future->id)
                ->update(['created_at' => '2026-12-19 00:00:00']);

            foreach ([
                [
                    $recent,
                    0,
                ],
                [
                    $recent,
                    1,
                ],
                [
                    $boundary,
                    0,
                ],
                [
                    $otherSite,
                    2,
                ],
                [
                    $old,
                    0,
                ],
                [
                    $future,
                    0,
                ],
            ] as [$user, $group]) {
                DB::table('user_group_user')->insert([
                    'user_id' => $user->id,
                    'group_id' => $groups[$group],
                ]);
            }

            $viewData = [];
            view()->composer('widget.widgets.userInfo.widget', static function ($view) use (&$viewData): void {
                $viewData = $view->getData()['viewData'];
            });

            $widget = new UserInfo([
                '@attributes' => [
                    'skin-id' => 'widget/xpressengine@userInfo/skin/xpressengine@default',
                ],
            ]);

            $html = $widget->render();

            $this->assertSame(2, $viewData['totalNewUsers']);
            $this->assertSame(2, array_sum($viewData['chartData']));
            $this->assertSame('2026-11-19', $viewData['dates'][0]);
            $this->assertSame(1, $viewData['chartData'][0]);
            $this->assertSame(1, $viewData['chartData'][29]);

            $this->assertSame(
                [
                    $recent->id,
                    $boundary->id,
                ],
                $viewData['latestUsers']->pluck('id')->all(),
            );

            $document = new DOMDocument();
            $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($document);
            $rows = $xpath->query('//table[contains(@class, "xe-userinfo-table")]/tbody/tr');

            $this->assertSame(2, $rows->length);

            foreach ([
                $recent,
                $boundary,
            ] as $index => $user) {
                $link = $xpath->query(
                    './/td[contains(@class, "xe-col-name")]/a',
                    $rows->item($index),
                )
                    ->item(0);

                $this->assertInstanceOf(DOMElement::class, $link);
                $this->assertSame($user->getDisplayName(), trim($link->textContent));
                $this->assertSame(
                    route('settings.user.edit', ['id' => $user->id]),
                    $link->getAttribute('href'),
                );
            }
        } finally {
            Carbon::setTestNow();

            $sites->setCurrentSite($previous);
        }
    }
}
