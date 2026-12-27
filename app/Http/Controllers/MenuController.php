<?php

/**
 * Class MenuController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeDB;
use App\Facades\XeFrontend;
use App\Facades\XeMedia;
use App\Facades\XeMenu;
use App\Facades\XePresenter;
use App\Facades\XeSite;
use App\Facades\XeStorage;
use App\Http\Requests\Menu\CreateMenuItemRequest;
use App\Http\Requests\Menu\MenuItemFormRequest;
use App\Http\Requests\Menu\MenuPermissionRequest;
use App\Http\Requests\Menu\MoveMenuItemRequest;
use App\Http\Requests\Menu\SaveMenuItemRequest;
use App\Http\Requests\Menu\SaveMenuRequest;
use App\Http\Requests\Menu\SelectMenuTypeRequest;
use App\Http\Requests\Menu\SetHomeRequest;
use Exception;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Xpressengine\Menu\Exceptions\NotFoundModuleException;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\MenuType\DirectLink;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Permission\PermissionSupport;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Storage\Models\File;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;

/**
 * Class MenuController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuController extends Controller
{
    use PermissionSupport;

    /**
     * Show menu
     *
     * @return Presentable
     */
    public function index()
    {
        $siteKey = XeSite::getCurrentSiteKey();
        $menus = XeMenu::menus()->fetchBySiteKey($siteKey, 'items')->getDictionary();
        $homeMenuId = XeSite::getHomeInstanceId();
        $menuMaxDepth = config('xe.menu.maxDepth');

        foreach ($menus as $menu) {
            $menu->setVisible([
                'id',
                'title',
                'count',
                'ordering',
            ]);

            foreach ($menu->items as $item) {
                $item->setVisible([
                    'id',
                    'menu_id',
                    'parent_id',
                    'title',
                    'url',
                    'type',
                    'ordering',
                    'activated',
                ]);
            }
        }

        // 메뉴 어드민 트리 뷰에서 필요한 고유 다국어
        XeFrontend::translation([
            'xe::addMenu',
            'xe::addItem',
            'xe::goLink',
            'xe::setHome',
        ]);

        return XePresenter::make(
            'menu.index',
            [
                'siteKey' => $siteKey,
                'menus' => $menus,
                'home' => $homeMenuId,
                'maxDepth' => $menuMaxDepth,
            ],
        );
    }

    /**
     * Show the form for creating a menu.
     *
     * @return Presentable
     */
    public function create()
    {
        $siteKey = XeSite::getCurrentSiteKey();

        return XePresenter::make(
            'menu.create',
            ['siteKey' => $siteKey],
        );
    }

    /**
     * Store new menu.
     *
     * @return RedirectResponse
     *
     * @throws Throwable If starting, rolling back or committing the transaction fails.
     */
    public function store(SaveMenuRequest $request)
    {
        $desktopTheme = $request->desktopTheme();
        $mobileTheme = $request->mobileTheme();

        XeDB::beginTransaction();

        try {
            $menu = XeMenu::createMenu([
                'title' => $request->menuTitle(),
                'description' => $request->description(),
                'site_key' => $request->siteKey(),
            ]);

            XeMenu::setMenuTheme($menu, $desktopTheme, $mobileTheme);

            $this->permissionRegisterGrant($menu->getKey(), XeMenu::getDefaultGrant());

        } catch (Exception $e) {
            XeDB::rollback();
            $request->flash();

            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => $e->getMessage(),
            ]);
        }

        XeDB::commit();

        return redirect()->route('settings.menu.index');
    }

    /**
     * Show the edit form for the menu.
     *
     * @param string $menuId menu id
     *
     * @return Presentable
     */
    public function edit($menuId)
    {
        $menu = XeMenu::menus()->find($menuId);
        $menuConfig = XeMenu::getMenuTheme($menu);

        return XePresenter::make('menu.edit', [
            'menu' => $menu,
            'config' => $menuConfig,
        ]);
    }

    /**
     * Update a menu.
     *
     * @param string $menuId menu id
     *
     * @return RedirectResponse
     *
     * @throws Throwable If starting, rolling back or committing the transaction fails.
     */
    public function update(SaveMenuRequest $request, $menuId)
    {
        $menu = XeMenu::menus()->find($menuId);

        $desktopTheme = $request->desktopTheme();
        $mobileTheme = $request->mobileTheme();

        XeDB::beginTransaction();

        try {
            XeMenu::updateMenu($menu, [
                'title' => $request->menuTitle(),
                'description' => $request->description(),
            ]);
            XeMenu::updateMenuTheme($menu, $desktopTheme, $mobileTheme);

        } catch (Exception $e) {
            XeDB::rollback();
            $request->flash();

            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => $e->getMessage(),
            ]);
        }

        XeDB::commit();

        return redirect()->route('settings.menu.index');
    }

    /**
     * Show the permit form for the menu.
     *
     * @param string $menuId menu id
     *
     * @return Presentable
     */
    public function permit($menuId)
    {
        $menu = XeMenu::menus()->find($menuId);

        return XePresenter::make('menu.delete', ['menu' => $menu]);
    }

    /**
     * Delete a menu.
     *
     * @param string $menuId menu id
     *
     * @return RedirectResponse
     *
     * @throws Throwable If starting, rolling back or committing the transaction fails.
     */
    public function destroy($menuId)
    {
        XeDB::beginTransaction();

        try {
            $menu = XeMenu::menus()->find($menuId);

            XeMenu::deleteMenu($menu);
            $this->permissionUnregister($menu->getKey());
        } catch (Exception $e) {
            XeDB::rollback();

            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => $e->getMessage(),
            ]);
        }

        XeDB::commit();

        return redirect()->route('settings.menu.index')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::deleted'),
            ]);

    }

    /**
     * Show the edit form for the menu permission.
     *
     * @param string $menuId menu id
     *
     * @return Presentable
     */
    public function editMenuPermission($menuId)
    {
        $menu = XeMenu::menus()->find($menuId);

        $permArgs = $this->getPermArguments($menu->getKey(), [
            MenuHandler::ACCESS,
            MenuHandler::VISIBLE,
        ]);

        return XePresenter::make('menu.permission', array_merge(['menu' => $menu], $permArgs));
    }

    /**
     * Update menu permission
     *
     * @param string $menuId menu id
     *
     * @return RedirectResponse
     *
     * @throws Throwable If starting, rolling back or committing the transaction fails.
     */
    public function updateMenuPermission(MenuPermissionRequest $request, $menuId)
    {
        XeDB::beginTransaction();

        try {
            $menu = XeMenu::menus()->find($menuId);

            $this->permissionRegisterArray(
                $request->validated(),
                $menu->getKey(),
                MenuPermissionRequest::ABILITIES,
            );
        } catch (Exception $e) {
            XeDB::rollback();
            $request->flash();

            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => $e->getMessage(),
            ]);
        }

        XeDB::commit();

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Show the type select form for the menu item.
     *
     * @param string $menuId menu id
     *
     * @return Presentable
     */
    public function selectType(SelectMenuTypeRequest $request, $menuId)
    {
        $parent = $request->parentId($menuId);

        return XePresenter::make('menu.selectItemType', [
            'menuId' => $menuId,
            'parent' => $parent,
        ]);
    }

    /**
     * Show the form for creating a menu item.
     *
     * @param string $menuId menu id
     *
     * @return Presentable
     *
     * @throws NotFoundModuleException
     * @throws BindingResolutionException
     */
    public function createItem(CreateMenuItemRequest $request, $menuId)
    {
        $menu = XeMenu::menus()->find($menuId);
        $menuConfig = XeMenu::getMenuTheme($menu);

        $parent = $request->parentId();
        $selectedMenuType = $request->selectedType();

        $siteKey = XeSite::getCurrentSiteKey();
        $menuTypeObj = XeMenu::getModuleHandler()->getModuleObject($selectedMenuType);
        $menuMaxDepth = config('xe.menu.maxDepth');

        return XePresenter::make('menu.createItem', [
            'menu' => $menu,
            'menuType' => $menuTypeObj,
            'siteKey' => $siteKey,
            'maxDepth' => $menuMaxDepth,
            'parent' => $parent,
            'selectedType' => $selectedMenuType,
            'menuConfig' => $menuConfig,
            'oldItemImages' => $request->oldItemImages(),
        ]);
    }

    /**
     * Store a new menu item.
     *
     * @param string $menuId where to store
     *
     * @return RedirectResponse
     *
     * @throws HttpException
     * @throws NotFoundModuleException
     * @throws BindingResolutionException
     * @throws Throwable If starting, rolling back or committing the transaction fails.
     */
    public function storeItem(SaveMenuItemRequest $request, $menuId)
    {
        $inputs = $request->except([
            '_token',
            'theme_desktop',
            'theme_mobile',
        ]);

        if (! $request->inheritsParentTheme()) {
            $desktopTheme = $request->desktopTheme();
            $mobileTheme = $request->mobileTheme();
        } else {
            $desktopTheme = null;
            $mobileTheme = null;
        }

        $menu = XeMenu::menus()->find($menuId);

        list($itemInput, $menuTypeInput) = $this->inputClassify($inputs);
        $url = $this->urlAvailable(trim($request->itemUrl(), " \t\n\r\0\x0B/"));

        $menuType = XeMenu::getModuleHandler()->getModuleObject($itemInput['selectedType']);
        $siteKey = XeSite::getCurrentSiteKey();

        $existsMenuQuery = XeMenu::items()->query()->where([
            [
                'url',
                '=',
                $url,
            ],
            [
                'site_key',
                '=',
                $siteKey,
            ],
            [
                'type',
                '!=',
                short_module_id(DirectLink::getId()),
            ],
        ]);

        if ($menuType::isRouteAble() === true && $existsMenuQuery->exists() === true) {
            return back()->withInput()->with(
                'alert',
                [
                    'type' => 'danger',
                    'message' => xe_trans('xe::menuItemUrlAlreadyExists'),
                ],
            );
        }

        XeDB::beginTransaction();

        try {
            $itemInput['parent'] = $itemInput['parent'] === $menu->getKey() ? null : $itemInput['parent'];

            $item = XeMenu::createItem($menu, [
                'title' => $request->itemTitle(),
                'url' => $url,
                'description' => $itemInput['itemDescription'],
                'target' => $itemInput['itemTarget'],
                'type' => $itemInput['selectedType'],
                'ordering' => $itemInput['itemOrdering'],
                'activated' => $itemInput['itemActivated'] ?? 0,
                'parent_id' => $itemInput['parent'],
            ], $menuTypeInput);

            // link image 등록
            XeMenu::updateItem($item, [
                $this->getItemImageKeyName('menuImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'menuImage',
                ),
                $this->getItemImageKeyName('basicImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'basicImage',
                ),
                $this->getItemImageKeyName('hoverImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'hoverImage',
                ),
                $this->getItemImageKeyName('selectedImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'selectedImage',
                ),
                $this->getItemImageKeyName('mBasicImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'mBasicImage',
                ),
                $this->getItemImageKeyName('mHoverImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'mHoverImage',
                ),
                $this->getItemImageKeyName('mSelectedImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'mSelectedImage',
                ),
            ], $menuTypeInput);

            XeMenu::setMenuItemTheme($item, $desktopTheme, $mobileTheme);
            $this->permissionRegisterGrant(XeMenu::permKeyString($item), null, $menu->site_key);
        } catch (Exception $e) {
            XeDB::rollback();
            $request->flash();

            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => $e->getMessage(),
            ]);
        }

        XeDB::commit();
        $request->forgetPendingItemImages();

        return redirect()->route('settings.menu.index')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::saved'),
            ]);
    }

    /**
     * Show the edit form for the menu item.
     *
     * @param string $menuId menu id
     * @param string $itemId item id
     *
     * @return Presentable
     *
     * @throws InvalidArgumentHttpException
     * @throws BindingResolutionException
     */
    public function editItem(MenuItemFormRequest $request, $menuId, $itemId)
    {
        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(statusCode: 400);
        }

        try {
            $menuType = XeMenu::getModuleHandler()->getModuleObject($item->type);
        } catch (NotFoundModuleException) {
            $menuType = null;
        }

        $homeId = XeSite::getHomeInstanceId();

        $itemConfig = XeMenu::getMenuItemTheme($item);
        $desktopTheme = $itemConfig->getPure('desktopTheme');
        $mobileTheme = $itemConfig->getPure('mobileTheme');

        $parentThemeMode = false;

        if ($desktopTheme === null && $mobileTheme === null) {
            $parentThemeMode = true;
        }
        $parentConfig = $itemConfig->getParent();

        return XePresenter::make('menu.editItem', [
            'menu' => $menu,
            'item' => $item,
            'homeId' => $homeId,
            'menuType' => $menuType,
            'parentThemeMode' => $parentThemeMode,
            'itemConfig' => $itemConfig,
            'parentConfig' => $parentConfig,
            'oldItemImages' => $request->oldItemImages(),
        ]);
    }

    /**
     * Update a menu item.
     *
     * @param string $menuId menu id
     * @param string $itemId item id
     *
     * @return RedirectResponse
     *
     * @throws InvalidArgumentHttpException
     * @throws HttpException
     * @throws NotFoundModuleException
     * @throws BindingResolutionException
     * @throws Throwable If starting, rolling back or committing the transaction fails.
     */
    public function updateItem(SaveMenuItemRequest $request, $menuId, $itemId)
    {
        $inputs = $request->except([
            '_token',
            'theme_desktop',
            'theme_mobile',
        ]);

        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(statusCode: 400);
        }

        if (! $request->inheritsParentTheme()) {
            $desktopTheme = $request->desktopTheme();
            $mobileTheme = $request->mobileTheme();
        } else {
            $desktopTheme = null;
            $mobileTheme = null;
        }

        list($itemInput, $menuTypeInput) = $this->inputClassify($inputs);
        $url = $this->urlAvailable(trim($request->itemUrl(), " \t\n\r\0\x0B/"));

        $menuType = XeMenu::getModuleHandler()->getModuleObject($item->type);
        $siteKey = XeSite::getCurrentSiteKey();

        $existsMenuQuery = XeMenu::items()->query()->where([
            [
                'url',
                '=',
                $url,
            ],
            [
                'site_key',
                '=',
                $siteKey,
            ],
            [
                'type',
                '!=',
                short_module_id(DirectLink::getId()),
            ],
        ]);

        if ($menuType::isRouteAble() === true && $existsMenuQuery->whereKeyNot($item->getKey())->exists() === true) {
            return back()->withInput()->with(
                'alert',
                [
                    'type' => 'danger',
                    'message' => xe_trans('xe::menuItemUrlAlreadyExists'),
                ],
            );
        }

        XeDB::beginTransaction();

        try {

            XeMenu::updateItem($item, [
                'title' => $request->itemTitle(),
                'url' => $url,
                'description' => $itemInput['itemDescription'],
                'target' => $itemInput['itemTarget'],
                'ordering' => $itemInput['itemOrdering'],
                'activated' => array_get($itemInput, 'itemActivated', '0'),
                $this->getItemImageKeyName('menuImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'menuImage',
                ),
                $this->getItemImageKeyName('basicImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'basicImage',
                ),
                $this->getItemImageKeyName('hoverImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'hoverImage',
                ),
                $this->getItemImageKeyName('selectedImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'selectedImage',
                ),
                $this->getItemImageKeyName('mBasicImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'mBasicImage',
                ),
                $this->getItemImageKeyName('mHoverImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'mHoverImage',
                ),
                $this->getItemImageKeyName('mSelectedImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'mSelectedImage',
                ),
            ], $menuTypeInput);

            XeMenu::updateMenuItemTheme($item, $desktopTheme, $mobileTheme);

        } catch (Exception $e) {
            XeDB::rollback();
            $request->flash();

            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => $e->getMessage(),
            ]);
        }

        XeDB::commit();
        $request->forgetPendingItemImages();

        return redirect()->route('settings.menu.index')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::saved'),
            ]);

    }

    /**
     * Show the permit form for the menu item.
     *
     * @param string $menuId menu id
     * @param string $itemId item id
     *
     * @return Presentable
     *
     * @throws InvalidArgumentHttpException
     * @throws NotFoundModuleException
     * @throws BindingResolutionException
     */
    public function permitItem($menuId, $itemId)
    {
        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(statusCode: 400);
        }

        $menuType = XeMenu::getModuleHandler()->getModuleObject($item->type);

        return XePresenter::make(
            'menu.deleteItem',
            [
                'menu' => $menu,
                'item' => $item,
                'menuType' => $menuType,
            ],
        );
    }

    /**
     * Delete a menu item.
     *
     * @param string $menuId menu id
     * @param string $itemId item id
     *
     * @return RedirectResponse
     *
     * @throws InvalidArgumentHttpException
     * @throws HttpException
     * @throws Throwable If starting, rolling back or committing the transaction fails.
     */
    public function destroyItem($menuId, $itemId)
    {
        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(statusCode: 400);
        }

        if ($item->getKey() === XeSite::getHomeInstanceId()) {
            throw new HttpException(422, xe_trans('xe::unableDeleteHomeMenuItem'));
        }

        XeDB::beginTransaction();

        try {
            XeMenu::deleteItem($item);

            foreach (XeStorage::fetchByFileable($item->getKey()) as $file) {
                XeStorage::unBind($item->getKey(), $file, true);
            }

            XeMenu::deleteMenuItemTheme($item);
            $this->permissionUnregister(XeMenu::permKeyString($item));

        } catch (Exception $e) {
            XeDB::rollback();

            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => $e->getMessage(),
            ]);
        }

        XeDB::commit();

        return redirect()->route('settings.menu.index')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::deleted'),
            ]);
    }

    /**
     * Show the edit form for the menu item permission.
     *
     * @param string $menuId menu id
     * @param string $itemId item id
     *
     * @return Presentable
     *
     * @throws InvalidArgumentHttpException
     * @throws BindingResolutionException
     */
    public function editItemPermission($menuId, $itemId)
    {
        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(statusCode: 400);
        }

        try {
            $menuType = XeMenu::getModuleHandler()->getModuleObject($item->type);
        } catch (NotFoundModuleException) {
            $menuType = null;
        }

        $permArgs = $this->getPermArguments(
            XeMenu::permKeyString($item),
            [
                MenuHandler::ACCESS,
                MenuHandler::VISIBLE,
            ],
        );

        return XePresenter::make('menu.itemPermission', array_merge([
            'menu' => $menu,
            'item' => $item,
            'menuType' => $menuType,
        ], $permArgs));
    }

    /**
     * Update a menu item permission
     *
     * @param string $menuId menu id
     * @param string $itemId menu item id
     *
     * @return RedirectResponse
     *
     * @throws Throwable If starting, rolling back or committing the transaction fails.
     */
    public function updateItemPermission(MenuPermissionRequest $request, $menuId, $itemId)
    {
        XeDB::beginTransaction();

        try {
            $item = XeMenu::items()->find($itemId);
            $menu = $item->menu;

            if ($menu->getKey() !== $menuId) {
                throw new InvalidArgumentHttpException(statusCode: 400);
            }

            $this->permissionRegisterArray(
                $request->validated(),
                XeMenu::permKeyString($item),
                MenuPermissionRequest::ABILITIES,
            );

        } catch (Exception $e) {
            XeDB::rollback();
            $request->flash();

            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => $e->getMessage(),
            ]);
        }

        XeDB::commit();

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Move a menu item to another position.
     *
     * @return Presentable
     *
     * @throws Throwable If the transaction fails.
     */
    public function moveItem(MoveMenuItemRequest $request)
    {
        $ordering = $request->ordering();
        $itemId = $request->itemId();
        $parentId = $request->parentId();

        XeDB::beginTransaction();

        try {

            $item = XeMenu::items()->find($itemId);

            if (! $parent = XeMenu::items()->find($parentId)) {
                $menu = XeMenu::menus()->find($parentId);
            } else {
                $menu = $parent->menu;
            }
            $old = clone $item;
            // 이동되기 전 상태의 객체를 구성하기 위해 relation 을 사전에 load
            $old->loadMissing('ancestors');

            $item = XeMenu::moveItem($menu, $item, $parent);
            XeMenu::setOrder($item, $ordering);

            XeMenu::moveItemConfig($old, $item);

            $toKey = XeMenu::permKeyString($item);
            $toKey = substr($toKey, 0, strrpos($toKey, '.'));

            $this->permissionMove(XeMenu::permKeyString($old), $toKey);
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        return XePresenter::makeApi($request->all());
    }

    /**
     * Set given menu item to home.
     *
     * @return Presentable
     *
     * @throws ModelNotFoundException
     */
    public function setHome(SetHomeRequest $request)
    {
        $itemId = $request->itemId();
        $item = XeMenu::items()->query()->where('activated', true)->find($itemId);

        if ($item === null) {
            throw (new ModelNotFoundException)->setModel(MenuItem::class);
        }

        XeSite::setHomeInstanceId($itemId);

        return XePresenter::makeApi([$itemId]);
    }

    /**
     * Determine if the given keyword is available for url
     *
     * @param string $keyword url name
     *
     * @return string
     *
     * @throws HttpException
     */
    protected function urlAvailable($keyword)
    {
        $reserved = array_merge(
            array_values(config('xe.routing')),
            array_values(config('xe.lang.locales')),
        );

        if (in_array($keyword, $reserved)) {
            throw new HttpException(422, xe_trans('xe::unavailableUrl'));
        }

        return $keyword;
    }

    /**
     * Returns key string for the image of menu item.
     *
     * @param string $name image field name
     *
     * @return string
     */
    protected function getItemImageKeyName($name)
    {
        return snake_case($name.'Id');
    }

    /**
     * Register an image for a menu item.
     *
     * @param MenuItem $item menu item
     * @param string $name image field name
     *
     * @return string|null
     */
    protected function registerItemImage(SaveMenuItemRequest $request, MenuItem $item, $name)
    {
        $columnKeyName = $this->getItemImageKeyName($name);

        if ($pendingFile = $this->pullPendingItemImage($request, $name)) {
            $image = XeMedia::make($pendingFile);
            XeStorage::bind($item->getKey(), $image);

            if (! empty($item->{$columnKeyName})) {
                XeStorage::unBind($item->getKey(), $item->{$name}, true);
            }

            return $image->getKey();
        }

        if ($request->itemImageInput($name) === '__delete_file__' && ! empty($item->{$columnKeyName})) {
            XeStorage::unBind($item->getKey(), $item->{$name}, true);

            return null;
        }

        return $item->{$columnKeyName};
    }

    /**
     * 입력값이 이 세션의 임시 업로드 이미지 id면 그 파일을 돌려준다.
     *
     * @param string $name image field name
     *
     * @return File|null
     */
    protected function pullPendingItemImage(SaveMenuItemRequest $request, $name)
    {
        $fileId = $request->itemImageInput($name);

        if (! is_string($fileId) || ! in_array(
            $fileId,
            SaveMenuItemRequest::pendingItemImageIds($request),
            true,
        )) {
            return null;
        }

        // storage:optimize가 먼저 정리했다면 null이 되어 기존 이미지를 유지한다.
        return XeStorage::find($fileId);
    }

    /**
     * Classify given inputs.
     *
     * @return array
     */
    protected function inputClassify(array $inputs)
    {
        $itemInputKeys = [
            'itemId',
            'parent',
            'itemTitle',
            'itemUrl',
            'itemDescription',
            'itemTarget',
            'selectedType',
            'itemOrdering',
            'itemActivated',
            'basicImage',
            'hoverImage',
            'selectedImage',
        ];

        return [
            array_only($inputs, $itemInputKeys),
            array_except($inputs, $itemInputKeys),
        ];
    }
}
