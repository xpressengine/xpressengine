<?php

/**
 * Class MenuHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

/**
 * Class MenuHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Menu;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use stdClass;
use Xpressengine\Menu\Exceptions\CanNotDeleteMenuEntityHaveChildException;
use Xpressengine\Menu\Exceptions\CanNotDeleteMenuItemHaveChildException;
use Xpressengine\Menu\Exceptions\InvalidArgumentException;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Routing\InstanceRoute;

/**
 * Class MenuHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * 하위 항목이 없는 메뉴를 삭제하고 연결된 테마 설정도 제거한다.
     */
    public function test_deletes_menu_and_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['deleteMenuTheme'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        /** @var stdClass&MockInterface $collection */
        $collection = m::mock('stdClass');
        $collection->shouldReceive('count')->andReturn(0);

        $mockMenu = m::mock('Xpressengine\Menu\Models\Menu');
        $mockMenu->shouldReceive('hasMacro')->andReturn(false);
        $mockMenu->shouldReceive('getAttribute')
            ->with('items')
            ->andReturn($collection);

        $instance->expects($this->once())->method('deleteMenuTheme');

        $menus->shouldReceive('delete')
            ->with($mockMenu)
            ->andReturn(true);

        $instance->deleteMenu($mockMenu);
    }

    /**
     * 하위 메뉴 항목이 남은 메뉴 삭제를 거부한다.
     */
    public function test_rejects_menu_deletion_with_items(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['deleteMenuTheme'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $instance->expects(self::never())->method('deleteMenuTheme');

        /** @var stdClass&MockInterface $collection */
        $collection = m::mock('stdClass');
        $collection->shouldReceive('count')->andReturn(1);

        $mockMenu = m::mock('Xpressengine\Menu\Models\Menu');
        $mockMenu->shouldReceive('hasMacro')->andReturn(false);
        $mockMenu->shouldReceive('getAttribute')
            ->with('items')
            ->andReturn($collection);

        $this->expectException(CanNotDeleteMenuEntityHaveChildException::class);

        $instance->deleteMenu($mockMenu);
    }

    /**
     * 메뉴 ID와 메뉴 유형 데이터를 포함해 새 메뉴 항목을 저장한다.
     */
    public function test_creates_menu_item_with_type_data(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['setHierarchy', 'setOrder', 'storeMenuType'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenu = m::mock('Xpressengine\Menu\Models\Menu')->shouldAllowMockingProtectedMethods();
        $mockMenu->shouldReceive('getKey')->andReturn('menuKey');

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');
        $mockMenuItem->shouldReceive('getAggregatorKeyName')
            ->andReturn('menuId');

        $items->shouldReceive('createModel')
            ->with()
            ->andReturn($mockMenuItem);
        $items->shouldReceive('create')
            ->once()
            ->with([
                'parentId' => 'pid',
                'title' => 'test title',
                'url' => 'test_url',
                'ordering' => 1,
                'menuId' => 'menuKey',
            ])
            ->andReturn($mockMenuItem);

        $instance->expects($this->once())
            ->method('setHierarchy')
            ->with($mockMenuItem);

        $instance->expects($this->once())
            ->method('setOrder')
            ->with($mockMenuItem);

        $instance->expects($this->once())
            ->method('storeMenuType')
            ->with($mockMenuItem, ['foo' => 'var']);

        $item = $instance->createItem(
            $mockMenu,
            [
                'parentId' => 'pid',
                'title' => 'test title',
                'url' => 'test_url',
                'ordering' => 1,
            ],
            ['foo' => 'var'],
        );

        self::assertInstanceOf('Xpressengine\Menu\Models\MenuItem', $item);
    }

    /**
     * 기존 메뉴 항목과 메뉴 유형 데이터를 갱신한다.
     */
    public function test_updates_menu_item_with_type_data(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['updateMenuType'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');
        $mockMenuItem->shouldReceive('getParentIdName')
            ->andReturn('parentId');
        $mockMenuItem->shouldReceive('getOriginal')
            ->with('parentId')
            ->andReturn('parent_id');

        $items->shouldReceive('update')
            ->once()
            ->with(
                $mockMenuItem,
                [
                    'title' => 'test title',
                    'parentId' => 'parent_id',
                ],
            )
            ->andReturn($mockMenuItem);

        $instance->expects($this->once())
            ->method('updateMenuType')
            ->with($mockMenuItem, ['foo' => 'var']);

        $instance->updateItem(
            $mockMenuItem,
            ['title' => 'test title'],
            ['foo' => 'var'],
        );
    }

    /**
     * 자식이 없는 메뉴 항목과 유형 데이터를 삭제한다.
     */
    public function test_deletes_menu_item_with_type_data(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['deleteMenuType'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');
        $mockMenuItem->shouldReceive('getDescendantCount')->andReturn(0);

        $items->shouldReceive('delete')
            ->once()
            ->with($mockMenuItem)
            ->andReturn(true);

        $instance->expects($this->once())
            ->method('deleteMenuType')
            ->with($mockMenuItem);

        $instance->deleteItem($mockMenuItem);
    }

    /**
     * 자식 항목이 있는 메뉴 항목의 삭제를 거부한다.
     */
    public function test_rejects_menu_item_deletion_with_children(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = new MenuHandler($menus, $items, $configs, $modules, $routes);

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');
        $mockMenuItem->shouldReceive('getDescendantCount')->andReturn(1);

        $this->expectException(CanNotDeleteMenuItemHaveChildException::class);

        $instance->deleteItem($mockMenuItem);
    }

    /**
     * 형제 항목을 지정 위치에 배치하고 모든 ordering 값을 저장한다.
     */
    public function test_persists_sibling_ordering(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = new MenuHandler($menus, $items, $configs, $modules, $routes);

        $parent = new MenuHandlerTestMenuItem('parent');
        $first = new MenuHandlerTestMenuItem('first');
        $target = new MenuHandlerTestMenuItem('target');
        $last = new MenuHandlerTestMenuItem('last');
        $parent->setChildren([$target, $first, $last]);
        $target->setParent($parent);
        $instance->setOrder($target, 1);

        self::assertSame(0, $first->ordering);
        self::assertSame(1, $target->ordering);
        self::assertSame(2, $last->ordering);
    }

    /**
     * 다른 메뉴의 부모로 이동하려는 요청은 계층을 변경하지 않고 거부한다.
     */
    public function test_rejects_cross_menu_parent(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['unlinkHierarchy', 'linkHierarchy'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $menu = m::mock('Xpressengine\Menu\Models\Menu');
        $menu->shouldReceive('getKey')
            ->once()
            ->andReturn('menu-one');

        $parentMenu = m::mock('Xpressengine\Menu\Models\Menu');
        $parentMenu->shouldReceive('getKey')
            ->once()
            ->andReturn('menu-two');

        $parent = m::mock('Xpressengine\Menu\Models\MenuItem');
        $parent->shouldReceive('getAttribute')
            ->once()
            ->with('menu')
            ->andReturn($parentMenu);
        $parent->shouldReceive('hasMacro')->andReturn(false);

        $instance->expects($this->never())->method('unlinkHierarchy');
        $instance->expects($this->never())->method('linkHierarchy');

        $this->expectException(InvalidArgumentException::class);

        $instance->moveItem(
            $menu,
            m::mock('Xpressengine\Menu\Models\MenuItem'),
            $parent,
        );
    }

    /**
     * route 사용 모듈 저장 시 모듈 데이터와 instance route를 함께 만든다.
     */
    public function test_creates_route_for_routeable_type(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['setHierarchy', 'setOrder'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $instance->expects(self::once())->method('setHierarchy');
        $instance->expects(self::once())->method('setOrder');

        $menu = m::mock('Xpressengine\Menu\Models\Menu');
        $menu->shouldReceive('hasMacro')->andReturn(false);
        $menu->shouldReceive('getKey')
            ->once()
            ->andReturn('menu-key');
        $menu->shouldReceive('getAttribute')
            ->once()
            ->with('site_key')
            ->andReturn('site-key');

        $item = m::mock('Xpressengine\Menu\Models\MenuItem');
        $item->shouldReceive('hasMacro')->andReturn(false);
        $item->shouldReceive('getAggregatorKeyName')->andReturn('menu_id');
        $item->shouldReceive('getKey')
            ->twice()
            ->andReturn('item-key');
        $item->shouldReceive('getAttribute')
            ->once()
            ->with('type')
            ->andReturn('routeable');
        $item->shouldReceive('getAttribute')
            ->once()
            ->with('url')
            ->andReturn('/item');
        $item->shouldReceive('getAttribute')
            ->once()
            ->with('menu_id')
            ->andReturn('menu-key');
        $item->shouldReceive('getAttribute')
            ->once()
            ->with('menu')
            ->andReturn($menu);
        $item->shouldReceive('getAttributes')
            ->once()
            ->andReturn(['type' => 'routeable']);

        $module = new MenuHandlerTestRouteableModule();
        $modules->shouldReceive('getModuleObject')
            ->once()
            ->with('routeable')
            ->andReturn($module);

        $items->shouldReceive('createModel')
            ->once()
            ->andReturn($item);
        $items->shouldReceive('create')
            ->once()
            ->with([
                'type' => 'routeable',
                'url' => '/item',
                'menu_id' => 'menu-key',
            ])
            ->andReturn($item);

        $routes->shouldReceive('create')
            ->once()
            ->with([
                'url' => '/item',
                'module' => 'module/test-routeable',
                'instance_id' => 'item-key',
                'menu_id' => 'menu-key',
                'site_key' => 'site-key',
            ]);

        $instance->createItem(
            $menu,
            [
                'type' => 'routeable',
                'url' => '/item',
            ],
            ['title' => 'item'],
        );

        self::assertSame(
            [
                'item-key',
                [
                    'title' => 'item',
                ],
                [
                    'type' => 'routeable',
                ],
            ],
            $module->storedMenu,
        );
    }

    /**
     * route를 사용하지 않는 모듈 저장 시 instance route를 만들지 않는다.
     */
    public function test_skips_route_for_non_routeable_type(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['setHierarchy', 'setOrder'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $instance->expects(self::once())->method('setHierarchy');
        $instance->expects(self::once())->method('setOrder');

        $menu = m::mock('Xpressengine\Menu\Models\Menu');
        $menu->shouldReceive('getKey')
            ->once()
            ->andReturn('menu-key');

        $item = m::mock('Xpressengine\Menu\Models\MenuItem');
        $item->shouldReceive('hasMacro')->andReturn(false);
        $item->shouldReceive('getAggregatorKeyName')
            ->once()
            ->andReturn('menu_id');
        $item->shouldReceive('getKey')
            ->once()
            ->andReturn('item-key');
        $item->shouldReceive('getAttribute')
            ->once()
            ->with('type')
            ->andReturn('non-routeable');
        $item->shouldReceive('getAttributes')
            ->once()
            ->andReturn(['type' => 'non-routeable']);

        $module = new MenuHandlerTestNonRouteableModule();
        $modules->shouldReceive('getModuleObject')
            ->once()
            ->with('non-routeable')
            ->andReturn($module);

        $items->shouldReceive('createModel')
            ->once()
            ->andReturn($item);
        $items->shouldReceive('create')
            ->once()
            ->with([
                'type' => 'non-routeable',
                'menu_id' => 'menu-key',
            ])
            ->andReturn($item);

        $routes->shouldReceive('create')->never();

        $instance->createItem(
            $menu,
            ['type' => 'non-routeable'],
            ['title' => 'item'],
        );

        self::assertSame(
            [
                'item-key',
                [
                    'title' => 'item',
                ],
                [
                    'type' => 'non-routeable',
                ],
            ],
            $module->storedMenu,
        );
    }

    /**
     * route 사용 모듈 갱신 시 instance route URL을 새 메뉴 URL로 변경한다.
     */
    public function test_updates_route_for_routeable_type(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = new MenuHandler($menus, $items, $configs, $modules, $routes);

        $item = m::mock('Xpressengine\Menu\Models\MenuItem');
        $item->shouldReceive('hasMacro')->andReturn(false);
        $item->shouldReceive('getParentIdName')
            ->once()
            ->andReturn('parent_id');
        $item->shouldReceive('getOriginal')
            ->once()
            ->with('parent_id')
            ->andReturn(null);
        $item->shouldReceive('getAttribute')
            ->once()
            ->with('type')
            ->andReturn('routeable');
        $item->shouldReceive('getAttribute')
            ->once()
            ->with('url')
            ->andReturn('/updated');
        $item->shouldReceive('getKey')
            ->twice()
            ->andReturn('item-key');

        $item->shouldReceive('getAttributes')
            ->once()
            ->andReturn([
                'type' => 'routeable',
                'url' => '/updated',
            ]);

        $module = new MenuHandlerTestRouteableModule();
        $route = new InstanceRoute();
        $route->url = '/old';

        $modules->shouldReceive('getModuleObject')
            ->once()
            ->with('routeable')
            ->andReturn($module);

        $items->shouldReceive('update')
            ->once()
            ->with(
                $item,
                [
                    'url' => '/updated',
                    'parent_id' => null,
                ],
            )
            ->andReturn($item);

        $routes->shouldReceive('findByInstanceId')
            ->once()
            ->with('item-key')
            ->andReturn($route);
        $routes->shouldReceive('put')
            ->once()
            ->with($route);

        $instance->updateItem($item, ['url' => '/updated']);

        self::assertSame('/updated', $route->url);

        self::assertSame(
            [
                'item-key',
                [],
                [
                    'type' => 'routeable',
                    'url' => '/updated',
                ],
            ],
            $module->updatedMenu,
        );
    }

    /**
     * route를 사용하지 않는 모듈 갱신 시 instance route를 건드리지 않는다.
     */
    public function test_does_not_update_route_for_non_routeable_type(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = new MenuHandler($menus, $items, $configs, $modules, $routes);

        $item = m::mock('Xpressengine\Menu\Models\MenuItem');
        $item->shouldReceive('hasMacro')->andReturn(false);
        $item->shouldReceive('getParentIdName')
            ->once()
            ->andReturn('parent_id');
        $item->shouldReceive('getOriginal')
            ->once()
            ->with('parent_id')
            ->andReturn(null);
        $item->shouldReceive('getAttribute')
            ->once()
            ->with('type')
            ->andReturn('non-routeable');
        $item->shouldReceive('getKey')
            ->once()
            ->andReturn('item-key');
        $item->shouldReceive('getAttributes')
            ->once()
            ->andReturn(['type' => 'non-routeable']);

        $module = new MenuHandlerTestNonRouteableModule();
        $modules->shouldReceive('getModuleObject')
            ->once()
            ->with('non-routeable')
            ->andReturn($module);

        $items->shouldReceive('update')
            ->once()
            ->with(
                $item,
                [
                    'title' => 'updated',
                    'parent_id' => null,
                ],
            )
            ->andReturn($item);

        $routes->shouldReceive('findByInstanceId')->never();
        $routes->shouldReceive('put')->never();

        $instance->updateItem($item, ['title' => 'updated']);

        self::assertSame(
            [
                'item-key',
                [],
                [
                    'type' => 'non-routeable',
                ],
            ],
            $module->updatedMenu,
        );
    }

    /**
     * 메뉴 항목을 새 부모 아래로 이동한다.
     */
    public function test_moves_menu_item_to_new_parent(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['unlinkHierarchy', 'linkHierarchy'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenu = m::mock('Xpressengine\Menu\Models\Menu');
        $mockMenu->shouldReceive('getKey')->andReturn('menuKey');

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');
        $mockMenuItem->shouldReceive('getParentIdName')
            ->andReturn('parentId');
        $mockMenuItem->shouldReceive('hasMacro')->andReturn(false);
        $mockMenuItem->shouldReceive('getAttribute')
            ->with('parentId')
            ->andReturn('pid');
        $mockMenuItem->shouldReceive('getKey')->andReturn('itemKey');
        $mockMenuItem->shouldReceive('getAttribute')
            ->with('menu')
            ->andReturn($mockMenu);
        $mockMenuItem->shouldReceive('getAggregatorKeyName')
            ->andReturn('menuId');
        $mockMenuItem->shouldReceive('setRelation')
            ->with('menu', $mockMenu);

        $mockMenuItemNewParent = m::mock('Xpressengine\Menu\Models\MenuItem');
        $mockMenuItemNewParent->shouldReceive('hasMacro')
            ->andReturn(false);
        $mockMenuItemNewParent->shouldReceive('getAttribute')
            ->with('menu')
            ->andReturn($mockMenu);
        $mockMenuItemNewParent->shouldReceive('getKey')->andReturn('pnid');

        $mockMenuItem->shouldReceive('setAttribute')
            ->with('parentId', 'pnid');

        $mockMenuItemOldParent = m::mock('Xpressengine\Menu\Models\MenuItem');

        $items->shouldReceive('find')
            ->once()
            ->with('pid')
            ->andReturn($mockMenuItemOldParent);

        $instance->expects($this->once())
            ->method('unlinkHierarchy')
            ->with($mockMenuItem, $mockMenuItemOldParent);

        $mockMenuItem->shouldReceive('setAttribute')
            ->with('parentId', null);

        $instance->expects($this->once())
            ->method('linkHierarchy')
            ->with($mockMenuItem, $mockMenuItemNewParent);

        $items->shouldReceive('update')
            ->once()
            ->with($mockMenuItem, ['menuId' => 'menuKey'])
            ->andReturn($mockMenuItem);

        $mockMenuItem->shouldReceive('hasMacro')->andReturn(false);
        $mockMenuItem->shouldReceive('getAttribute')
            ->with('descendants')
            ->andReturn([]);

        $items->shouldReceive('find')
            ->once()
            ->with('itemKey')
            ->andReturn($mockMenuItem);

        $instance->moveItem($mockMenu, $mockMenuItem, $mockMenuItemNewParent);
    }

    /**
     * 메뉴의 데스크톱·모바일 테마를 저장한다.
     */
    public function test_sets_menu_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenu = m::mock('Xpressengine\Menu\Models\Menu');
        $mockMenu->shouldReceive('getKey')->andReturn('menuKey');

        $instance->expects($this->once())
            ->method('menuKeyString')
            ->with('menuKey')
            ->willReturn('configMenuKey');

        $configs->shouldReceive('add')
            ->once()
            ->with(
                'configMenuKey',
                [
                    'desktopTheme' => 'theme1',
                    'mobileTheme' => 'theme2',
                ],
            );

        $instance->setMenuTheme($mockMenu, 'theme1', 'theme2');
    }

    /**
     * 메뉴에 연결된 테마 설정을 반환한다.
     */
    public function test_returns_menu_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenu = m::mock('Xpressengine\Menu\Models\Menu');
        $mockMenu->shouldReceive('getKey')->andReturn('menuKey');

        $instance->expects($this->once())
            ->method('menuKeyString')
            ->with('menuKey')
            ->willReturn('configMenuKey');

        $configs->shouldReceive('get')
            ->once()
            ->with('configMenuKey')
            ->andReturn('config');

        $config = $instance->getMenuTheme($mockMenu);

        self::assertSame('config', $config);
    }

    /**
     * 메뉴의 데스크톱·모바일 테마를 갱신한다.
     */
    public function test_updates_menu_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenu = m::mock('Xpressengine\Menu\Models\Menu');
        $mockMenu->shouldReceive('getKey')->andReturn('menuKey');

        $instance->expects($this->once())
            ->method('menuKeyString')
            ->with('menuKey')
            ->willReturn('configMenuKey');

        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('desktopTheme', 'theme1');
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('mobileTheme', 'theme2');

        $configs->shouldReceive('get')
            ->once()
            ->with('configMenuKey')
            ->andReturn($mockConfig);

        $configs->shouldReceive('modify')
            ->once()
            ->with($mockConfig);

        $instance->updateMenuTheme($mockMenu, 'theme1', 'theme2');
    }

    /**
     * 메뉴에 연결된 테마 설정을 삭제한다.
     */
    public function test_deletes_menu_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenu = m::mock('Xpressengine\Menu\Models\Menu');
        $mockMenu->shouldReceive('getKey')->andReturn('menuKey');

        $instance->expects($this->once())
            ->method('menuKeyString')
            ->with('menuKey')
            ->willReturn('configMenuKey');

        $configs->shouldReceive('removeByName')
            ->once()
            ->with('configMenuKey');

        $instance->deleteMenuTheme($mockMenu);
    }

    /**
     * 메뉴 항목의 데스크톱·모바일 테마를 저장한다.
     */
    public function test_sets_menu_item_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');

        $instance->expects($this->once())
            ->method('menuKeyString')
            ->with($mockMenuItem)
            ->willReturn('configMenuItemKey');

        $configs->shouldReceive('add')
            ->once()
            ->with(
                'configMenuItemKey',
                [
                    'desktopTheme' => 'theme1',
                    'mobileTheme' => 'theme2',
                ],
            );

        $instance->setMenuItemTheme($mockMenuItem, 'theme1', 'theme2');
    }

    /**
     * 메뉴 항목에 연결된 테마 설정을 반환한다.
     */
    public function test_returns_menu_item_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');

        $instance->expects($this->once())
            ->method('menuKeyString')
            ->with($mockMenuItem)
            ->willReturn('configMenuItemKey');

        $configs->shouldReceive('get')
            ->once()
            ->with('configMenuItemKey')
            ->andReturn('config');

        $config = $instance->getMenuItemTheme($mockMenuItem);

        self::assertSame('config', $config);
    }

    /**
     * 메뉴 항목의 데스크톱·모바일 테마를 갱신한다.
     */
    public function test_updates_menu_item_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');

        $instance->expects($this->once())
            ->method('menuKeyString')
            ->with($mockMenuItem)
            ->willReturn('configMenuItemKey');

        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('desktopTheme', 'theme1');
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('mobileTheme', 'theme2');

        $configs->shouldReceive('get')
            ->once()
            ->with('configMenuItemKey')
            ->andReturn($mockConfig);

        $configs->shouldReceive('modify')
            ->once()
            ->with($mockConfig);

        $instance->updateMenuItemTheme($mockMenuItem, 'theme1', 'theme2');
    }

    /**
     * 메뉴 항목에 연결된 테마 설정을 삭제한다.
     */
    public function test_deletes_menu_item_theme(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockMenuItem = m::mock('Xpressengine\Menu\Models\MenuItem');

        $instance->expects($this->once())
            ->method('menuKeyString')
            ->with($mockMenuItem)
            ->willReturn('configMenuItemKey');

        $configs->shouldReceive('removeByName')
            ->once()
            ->with('configMenuItemKey');

        $instance->deleteMenuItemTheme($mockMenuItem);
    }

    /**
     * 대상 메뉴 항목 다음 위치로 메뉴 항목 설정을 이동한다.
     */
    public function test_moves_menu_item_config_after_target(): void
    {
        [$menus, $items, $configs, $modules, $routes] = $this->getMocks();

        $instance = $this->getMockBuilder(MenuHandler::class)
            ->onlyMethods(['menuKeyString'])
            ->setConstructorArgs([
                $menus,
                $items,
                $configs,
                $modules,
                $routes,
            ])
            ->getMock();

        $mockBefore = m::mock('Xpressengine\Menu\Models\MenuItem');
        $mockAfter = m::mock('Xpressengine\Menu\Models\MenuItem');

        $map = [
            [
                $mockBefore,
                'configBeforeKey',
            ],
            [
                $mockAfter,
                'configAfter.Key',
            ],
        ];

        $instance->expects(self::exactly(2))
            ->method('menuKeyString')
            ->willReturnMap($map);

        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');

        $configs->shouldReceive('get')
            ->once()
            ->with('configBeforeKey')
            ->andReturn($mockConfig);
        $configs->shouldReceive('move')
            ->once()
            ->with($mockConfig, 'configAfter');

        $instance->moveItemConfig($mockBefore, $mockAfter);
    }

    private function getMocks(): array
    {
        return [
            m::mock('Xpressengine\Menu\Repositories\MenuRepository'),
            m::mock('Xpressengine\Menu\Repositories\MenuItemRepository'),
            m::mock('Xpressengine\Config\ConfigManager'),
            m::mock('Xpressengine\Menu\ModuleHandler'),
            m::mock('Xpressengine\Routing\RouteRepository'),
        ];
    }
}

/**
 * Class MenuHandlerTestMenuItem
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuHandlerTestMenuItem extends MenuItem
{
    public int $ordering = 0;

    private string $testId = '';

    public function __construct(?string $id = null)
    {
        parent::__construct();

        $this->testId = $id ?? '';
    }

    public function getKey(): string
    {
        return $this->testId;
    }

    public function save(array $options = []): bool
    {
        return true;
    }
}

/**
 * Class MenuHandlerTestRouteableModule
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuHandlerTestRouteableModule
{
    public array $storedMenu = [];

    public array $updatedMenu = [];

    public static function isRouteAble(): bool
    {
        return true;
    }

    public static function getId(): string
    {
        return 'module/test-routeable';
    }

    public function storeMenu($instanceId, $menuTypeParams, $itemParams): void
    {
        $this->storedMenu = [
            $instanceId,
            $menuTypeParams,
            $itemParams,
        ];
    }

    public function updateMenu($instanceId, $menuTypeParams, $itemParams): void
    {
        $this->updatedMenu = [
            $instanceId,
            $menuTypeParams,
            $itemParams,
        ];
    }
}

/**
 * Class MenuHandlerTestNonRouteableModule
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuHandlerTestNonRouteableModule
{
    public array $storedMenu = [];

    public array $updatedMenu = [];

    public static function isRouteAble(): bool
    {
        return false;
    }

    public function storeMenu($instanceId, $menuTypeParams, $itemParams): void
    {
        $this->storedMenu = [
            $instanceId,
            $menuTypeParams,
            $itemParams,
        ];
    }

    public function updateMenu($instanceId, $menuTypeParams, $itemParams): void
    {
        $this->updatedMenu = [
            $instanceId,
            $menuTypeParams,
            $itemParams,
        ];
    }
}
