<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\MenuType\DirectLink;
use Xpressengine\User\Rating;

final class MenuItemPermissionTest extends ApplicationUserTestCase
{
    public function test_direct_link_permissions_explain_that_access_is_controlled_at_the_destination(): void
    {
        $this->actingAs($this->user(Rating::SUPER));
        $menus = app(MenuHandler::class);
        $menu = $menus->createMenu(['title' => 'Links']);
        $item = $menus->createItem($menu, [
            'title' => 'External page',
            'url' => 'https://example.test/private',
            'target' => '_self',
            'type' => DirectLink::getId(),
            'ordering' => 1,
        ]);

        $this->get(route('settings.menu.edit.permission.item', [$menu->id, $item->id]))
            ->assertOk()
            ->assertSeeText(xe_trans('xe::menuItemDirectLinkAccessHelp'))
            ->assertSeeText(xe_trans('xe::menuItemVisibilityHelp'))
            ->assertDontSeeText(xe_trans('xe::menuItemAccessHelp'))
            ->assertDontSeeText(xe_trans('xe::menuItemModulePermissionHelp'));
    }

    public function test_missing_module_does_not_claim_to_protect_a_page_or_describe_a_direct_link(): void
    {
        $this->actingAs($this->user(Rating::SUPER));
        $menu = app(MenuHandler::class)->createMenu(['title' => 'Unavailable module']);
        DB::table('menu_item')->insert([
            'id' => 'ab124dc3',
            'menu_id' => $menu->id,
            'title' => 'Unavailable page',
            'url' => 'unavailable',
            'target' => '_self',
            'type' => 'missing@missing',
        ]);

        $this->get(route('settings.menu.edit.permission.item', [$menu->id, 'ab124dc3']))
            ->assertOk()
            ->assertSeeText(xe_trans('xe::menuItemVisibilityHelp'))
            ->assertDontSeeText(xe_trans('xe::menuItemAccessHelp'))
            ->assertDontSeeText(xe_trans('xe::menuItemDirectLinkAccessHelp'))
            ->assertDontSeeText(xe_trans('xe::menuItemModulePermissionHelp'));
    }
}
