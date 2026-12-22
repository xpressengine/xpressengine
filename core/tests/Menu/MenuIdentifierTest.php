<?php

/**
 * Class MenuIdentifierTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace Xpressengine\Tests\Menu;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Migrations\MenuMigration;
use Xpressengine\Migrations\RoutingMigration;
use Xpressengine\Tests\Database\ModelTestCase;

require_once __DIR__.'/../Database/ModelTestCase.php';

/**
 * Class MenuIdentifierTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class MenuIdentifierTest extends ModelTestCase
{
    public function test_eager_loading_preserves_menu_and_item_identifiers(): void
    {
        $ids = [
            '6e97ab97' => '8e123456',
            '00519625' => '00001234',
        ];

        foreach ($ids as $menuId => $itemId) {
            DB::table('menu')->insert([
                'id' => $menuId,
                'title' => 'Menu',
                'site_key' => 'default',
            ]);
            DB::table('menu_item')->insert([
                'id' => $itemId,
                'menu_id' => $menuId,
                'title' => 'Board',
                'url' => 'board-'.$itemId,
                'type' => 'board@board',
                'target' => '',
            ]);
            DB::table('instance_route')->insert([
                'instance_id' => $itemId,
                'menu_id' => $menuId,
                'site_key' => 'default',
                'url' => 'board-'.$itemId,
                'module' => 'board@board',
            ]);
        }

        $menus = Menu::with('items.route')
            ->findMany(array_keys($ids))
            ->keyBy('id');

        foreach ($ids as $menuId => $itemId) {
            $this->assertArrayHasKey($menuId, $menus->all());

            $items = $menus[$menuId]->items;

            $this->assertCount(1, $items);

            $item = $items->first();

            $this->assertSame($itemId, $item->getKey());
            $this->assertNotNull($item->route);
            $this->assertSame('board-'.$itemId, $item->route->url);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        (new MenuMigration)->install();
        (new RoutingMigration)->install();
    }
}
