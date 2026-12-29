<?php

/**
 * Class MenuHandler
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Menu;

use Xpressengine\Config\ConfigManager;
use Xpressengine\Menu\Exceptions\CanNotDeleteMenuEntityHaveChildException;
use Xpressengine\Menu\Exceptions\CanNotDeleteMenuItemHaveChildException;
use Xpressengine\Menu\Exceptions\InvalidArgumentException;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Menu\Repositories\MenuItemRepository;
use Xpressengine\Menu\Repositories\MenuRepository;
use Xpressengine\Permission\Grant;
use Xpressengine\Routing\RouteRepository;
use Xpressengine\Support\Tree\NodePositionTrait;
use Xpressengine\User\Rating;

/**
 * Class MenuHandler
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MenuHandler
{
    use NodePositionTrait;

    public const int DUPLICATE_RETRY_CNT = 2;

    public const string ACCESS = 'access';

    public const string VISIBLE = 'visible';

    protected $menus;

    protected $items;

    protected $configs;

    protected $modules;

    protected $routes;

    protected $menuKeyword = 'menu';

    public function __construct(
        MenuRepository $menus,
        MenuItemRepository $items,
        ConfigManager $configs,
        ModuleHandler $modules,
        RouteRepository $routes,
    ) {
        $this->menus = $menus;
        $this->items = $items;
        $this->configs = $configs;
        $this->modules = $modules;
        $this->routes = $routes;
    }

    public function createMenu(array $attributes)
    {
        return $this->menus->create($attributes);
    }

    public function updateMenu(Menu $menu, array $attributes = [])
    {
        return $this->menus->update($menu, $attributes);
    }

    public function deleteMenu(Menu $menu)
    {
        if ($menu->items->count() > 0) {
            throw new CanNotDeleteMenuEntityHaveChildException;
        }

        $this->deleteMenuTheme($menu);

        return $this->menus->delete($menu);
    }

    public function createItem(Menu $menu, array $attributes, array $menuTypeInput = [])
    {
        $model = $this->items->createModel();
        $item = $this->items->create(array_merge(
            $attributes,
            [$model->getAggregatorKeyName() => $menu->getKey()],
        ));
        $this->setHierarchy($item);
        $this->setOrder($item);
        $this->storeMenuType($item, $menuTypeInput);

        return $item;
    }

    public function updateItem(MenuItem $item, array $attributes, array $menuTypeInput = [])
    {
        $parentIdName = $item->getParentIdName();
        $item = $this->items->update(
            $item,
            array_merge(
                $attributes,
                [$parentIdName => $item->getOriginal($parentIdName)],
            ),
        );
        $this->updateMenuType($item, $menuTypeInput);

        return $item;
    }

    public function deleteItem(MenuItem $item)
    {
        if ($item->getDescendantCount() > 0) {
            throw new CanNotDeleteMenuItemHaveChildException;
        }

        $this->deleteMenuType($item);

        return $this->items->delete($item);
    }

    public function moveItem(Menu $menu, MenuItem $item, ?MenuItem $parent = null)
    {
        if ($parent && $menu->getKey() != $parent->menu->getKey()) {
            throw new InvalidArgumentException(['name' => 'parent object']);
        }

        if ($item->{$item->getParentIdName()}) {
            $oldParent = $this->items->find($item->{$item->getParentIdName()});
            $this->unlinkHierarchy($item, $oldParent);
            $item->{$item->getParentIdName()} = null;
        }

        if ($parent) {
            $this->linkHierarchy($item, $parent);
            $item->{$item->getParentIdName()} = $parent->getKey();
        }
        $item = $this->items->update($item, [$item->getAggregatorKeyName() => $menu->getKey()]);

        foreach ($item->descendants as $desc) {
            $this->items->update($desc, [$desc->getAggregatorKeyName() => $menu->getKey()]);
        }

        return $this->items->find($item->getKey());
    }

    public function setMenuTheme(Menu $menu, $desktopTheme, $mobileTheme)
    {
        $this->configs->add(
            $this->menuKeyString($menu->getKey()),
            [
                'desktopTheme' => $desktopTheme,
                'mobileTheme' => $mobileTheme,
            ],
        );
    }

    public function getMenuTheme(Menu $menu)
    {
        return $this->configs->get($this->menuKeyString($menu->getKey()));
    }

    public function updateMenuTheme(Menu $menu, $desktopTheme, $mobileTheme)
    {
        $keyString = $this->menuKeyString($menu->getKey());
        $config = $this->configs->get($keyString);
        $config->set('desktopTheme', $desktopTheme);
        $config->set('mobileTheme', $mobileTheme);
        $this->configs->modify($config);
    }

    public function deleteMenuTheme(Menu $menu)
    {
        $this->configs->removeByName($this->menuKeyString($menu->getKey()));
    }

    public function setMenuItemTheme(MenuItem $item, $desktopTheme, $mobileTheme)
    {
        $this->configs->add(
            $this->menuKeyString($item),
            [
                'desktopTheme' => $desktopTheme,
                'mobileTheme' => $mobileTheme,
            ],
        );
    }

    public function getMenuItemTheme(MenuItem $item)
    {
        $configKeyString = $this->menuKeyString($item);

        return $this->configs->get($configKeyString);
    }

    public function updateMenuItemTheme(MenuItem $item, $desktopTheme, $mobileTheme)
    {
        $configKeyString = $this->menuKeyString($item);
        $config = $this->configs->get($configKeyString);
        $config->set('desktopTheme', $desktopTheme);
        $config->set('mobileTheme', $mobileTheme);
        $this->configs->modify($config);
    }

    public function deleteMenuItemTheme(MenuItem $item)
    {
        $this->configs->removeByName($this->menuKeyString($item));
    }

    public function moveItemConfig(MenuItem $beforeItem, MenuItem $movedItem)
    {
        $configEntity = $this->configs->get($this->menuKeyString($beforeItem));
        $to = $this->menuKeyString($movedItem);
        $this->configs->move($configEntity, substr($to, 0, strrpos($to, '.')));
    }

    public function getDefaultGrant()
    {
        $grant = new Grant;
        $grant->add(static::ACCESS, 'rating', Rating::GUEST);
        $grant->add(static::ACCESS, 'group', []);
        $grant->add(static::ACCESS, 'user', []);
        $grant->add(static::ACCESS, 'except', []);
        $grant->add(static::VISIBLE, 'rating', Rating::GUEST);
        $grant->add(static::VISIBLE, 'group', []);
        $grant->add(static::VISIBLE, 'user', []);
        $grant->add(static::VISIBLE, 'except', []);

        return $grant;
    }

    public function permKeyString(MenuItem $item)
    {
        $menuId = $item->{$item->getAggregatorKeyName()} ?? $item->menu?->getKey();

        return $menuId.'.'.implode('.', $item->getBreadcrumbs()->map->getKey()->all());
    }

    public function getInstanceSettingURI(MenuItem $item)
    {
        $menuType = $this->modules->getModuleObject($item->type);

        return $menuType::getInstanceSettingURI($item->getKey());
    }

    public function getInstanceSettingURIByItemId($itemId)
    {
        if (! $item = $this->items->find($itemId)) {
            return null;
        }

        return $this->getInstanceSettingURI($item);
    }

    public function getModuleHandler()
    {
        return $this->modules;
    }

    public function menus()
    {
        return $this->menus;
    }

    public function items()
    {
        return $this->items;
    }

    protected function setHierarchy(MenuItem $item)
    {
        if ($item->{$item->getParentIdName()}) {
            $parent = $this->items->find($item->{$item->getParentIdName()});
            $this->linkHierarchy($item, $parent);
        }
    }

    protected function storeMenuType(MenuItem $item, array $menuTypeInput)
    {
        $menuTypeObj = $this->modules->getModuleObject($item->type);
        $menuTypeObj->storeMenu($item->getKey(), $menuTypeInput, $item->getAttributes());

        if ($menuTypeObj::isRouteAble()) {
            $this->routes->create([
                'url' => $item->url,
                'module' => $menuTypeObj::getId(),
                'instance_id' => $item->getKey(),
                'menu_id' => $item->{$item->getAggregatorKeyName()},
                'site_key' => $item->menu->site_key,
            ]);
        }
    }

    protected function updateMenuType(MenuItem $item, array $menuTypeInput)
    {
        $menuTypeObj = $this->modules->getModuleObject($item->type);
        $menuTypeObj->updateMenu($item->getKey(), $menuTypeInput, $item->getAttributes());

        if ($menuTypeObj::isRouteAble()) {
            $instanceRoute = $this->routes->findByInstanceId($item->getKey());
            $instanceRoute->url = $item->url;
            $this->routes->put($instanceRoute);
        }
    }

    protected function deleteMenuType(MenuItem $item)
    {
        $menuTypeObj = $this->modules->getModuleObject($item->type);
        $menuTypeObj->deleteMenu($item->getKey());

        if ($menuTypeObj::isRouteAble()) {
            $instanceRoute = $this->routes->findByInstanceId($item->getKey());
            $this->routes->delete($instanceRoute);
        }
    }

    protected function menuKeyString($value)
    {
        return $this->menuKeyword.'.'.($value instanceof MenuItem ? $this->permKeyString($value) : $value);
    }
}
