<?php

/**
 * Class MenuSelectionTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Http\Controllers\MenuController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;

/**
 * Class MenuSelectionTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuSelectionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_permission_form_rejects_an_item_from_another_menu(): void
    {
        DB::table('menu')->insert(['id' => '1f32b890', 'title' => 'Item owner']);
        DB::table('menu_item')->insert([
            'id' => '4a88c632',
            'menu_id' => '1f32b890',
            'title' => 'Item',
            'url' => '/other-menu-item',
            'target' => '_self',
            'type' => 'link',
        ]);

        try {
            app(MenuController::class)->editItemPermission('3e25c170', '4a88c632');
            $this->fail('A mismatched menu must not expose the permission form.');
        } catch (InvalidArgumentHttpException $exception) {
            $this->assertSame(400, $exception->getStatusCode());
        }
    }

    public function test_absolute_home_checks_host_query_and_site(): void
    {
        $siteHandler = app(SiteHandler::class);
        $previousSite = $siteHandler->getCurrentSite();
        $siteKey = 'menu-selection';
        $siteHandler->setCurrentSite(new Site(['site_key' => $siteKey]));

        $instance = InstanceConfig::instance();

        $rows = [
            [
                'id' => 'abs-home',
                'url' => 'https://example.test/?extra=1&section=good',
                'site_key' => $siteKey,
            ],
            [
                'id' => 'relative',
                'url' => '/?section=good&extra=1',
                'site_key' => $siteKey,
            ],
            [
                'id' => 'external',
                'url' => 'https://other.test/?section=good&extra=1',
                'site_key' => $siteKey,
            ],
            [
                'id' => 'querybad',
                'url' => '/?section=bad&extra=1',
                'site_key' => $siteKey,
            ],
            [
                'id' => 'othersit',
                'url' => '/?section=good&extra=1',
                'site_key' => 'other-menu-site',
            ],
        ];

        foreach ($rows as $row) {
            DB::table('menu_item')->insert(
                $row + [
                    'menu_id' => 'route-fixture',
                    'title' => 'Menu selection fixture',
                    'target' => '_self',
                    'type' => 'link',
                ],
            );
        }

        try {
            $request = Request::create('http://EXAMPLE.test/?section=good&extra=1');
            $route = new Route(['GET'], '/', static fn () => '');
            app('events')->dispatch(new RouteMatched($route, $request));

            $selected = $instance->getSelectedInstanceIds();
            sort($selected);

            $this->assertSame(
                [
                    'abs-home',
                    'relative',
                ],
                $selected,
            );
        } finally {
            $instance->reset();

            $siteHandler->setCurrentSite($previousSite);
        }
    }
}
