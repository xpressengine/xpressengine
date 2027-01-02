<?php

declare(strict_types=1);

namespace Tests\Local;

use App\Http\Controllers\MenuController;
use App\Http\Requests\Menu\SaveMenuItemRequest;
use Illuminate\Support\Facades\DB;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Http\Request;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\User\Rating;

final class BoardMenuSkinTest extends ApplicationUserTestCase
{
    public function test_board_menu_permissions_explain_direct_url_access_and_separate_module_permissions(): void
    {
        $this->actingAs($this->user(Rating::SUPER));
        $board = DB::table('instance_route')->where('url', 'board')->where('module', 'module/board@board')->sole();

        $this->get(route('settings.menu.edit.permission.item', [$board->menu_id, $board->instance_id]))
            ->assertOk()
            ->assertSeeText(xe_trans('xe::menuItemAccessHelp'))
            ->assertSeeText(xe_trans('xe::menuItemVisibilityHelp'))
            ->assertSeeText(xe_trans('xe::menuItemModulePermissionHelp'))
            ->assertDontSeeText(xe_trans('xe::menuItemDirectLinkAccessHelp'));
    }

    public function test_board_deletion_only_removes_the_deleted_instances_skin_selection(): void
    {
        self::assertSame('testing', app()->environment());
        $this->actingAs($this->user(Rating::SUPER));
        $menus = app(MenuHandler::class);
        $menu = $menus->createMenu(['title' => 'Board skin']);
        $menus->setMenuTheme($menu, 'desktop', 'mobile');
        $module = 'module/board@board';
        $controller = app(MenuController::class);
        $request = Request::create('/', 'POST', [
            'itemTitle' => 'Gallery',
            'itemUrl' => 'menu-board-'.bin2hex(random_bytes(6)),
            'parent' => $menu->id,
            'selectedType' => $module,
            'itemTarget' => '_self',
            'itemDescription' => '',
            'itemOrdering' => 1,
            'parentTheme' => '1',
            'division' => 'false',
            'revision' => 'false',
        ]);
        $request->setLaravelSession(app('session')->driver());
        $this->app->instance('request', $request);
        $controller->storeItem($this->app->make(SaveMenuItemRequest::class), $menu->id);
        self::assertSame('success', session('alert.type'), (string) session('alert.message'));
        $item = MenuItem::query()->where('menu_id', $menu->id)->sole();
        $route = ['instance_id' => $item->id, 'module' => $module];
        $this->assertDatabaseHas('instance_route', $route);
        $sibling = DB::table('instance_route')->where('url', 'board')->where('module', $module)->value('instance_id');
        self::assertNotEmpty($sibling);
        $skins = app(SkinHandler::class);
        $gallery = $skins->get($module.'/skin/board@xe_gallery');
        self::assertNotNull($gallery);
        $target = [$module, $item->id];
        $skins->assign($module, $gallery, 'mobile');
        $skins->assign([$module, $sibling], $gallery, 'mobile');
        $skins->assign($target, $gallery, 'desktop');
        $skins->assign($target, $gallery, 'mobile');
        self::assertSame($gallery->getId(), $skins->getAssigned($target, 'mobile')->getId());
        $selection = ['name' => "skins.selected.{$module}:{$item->id}"];
        $this->assertDatabaseHas('config', $selection);

        $controller->destroyItem($menu->id, $item->id);
        self::assertSame('success', session('alert.type'), (string) session('alert.message'));
        $this->assertModelMissing($item);
        $this->assertDatabaseMissing('instance_route', $route);
        $this->assertDatabaseMissing('config', $selection);
        self::assertSame($gallery->getId(), $skins->getStore()->getSelectedSkin($module, 'mobile'));
        self::assertSame($gallery->getId(), $skins->getStore()->getSelectedSkin($module.':'.$sibling, 'mobile'));
    }
}
