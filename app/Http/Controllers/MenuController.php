<?php

/**
 * Class MenuController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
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
use App\Http\Requests\Menu\MoveMenuItemRequest;
use App\Http\Requests\Menu\SaveMenuItemRequest;
use App\Http\Requests\Menu\SaveMenuRequest;
use App\Http\Requests\Menu\SetHomeRequest;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request as HttpRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Http\Request;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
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

        $transKey = [];

        foreach ($menus as $menu) {
            $menu->setVisible([
                'id',
                'title',
                'count',
                'ordering',
            ]);

            foreach ($menu->items as $item) {
                $transKey[] = $item->title;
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

        // 메뉴 타이틀 user 다국어
        XeFrontend::translation($transKey);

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
     * Show the create form for the menu.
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
     */
    public function store(SaveMenuRequest $request)
    {
        $desktopTheme = $request->validated('theme_desktop');
        $mobileTheme = $request->validated('theme_mobile');

        XeDB::beginTransaction();

        try {
            $menu = XeMenu::createMenu([
                'title' => $request->validated('menuTitle'),
                'description' => $request->input('menuDescription'),
                'site_key' => $request->input('siteKey'),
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
     * @return RedirectResponse
     */
    public function update(SaveMenuRequest $request, $menuId)
    {
        $menu = XeMenu::menus()->find($menuId);

        $desktopTheme = $request->validated('theme_desktop');
        $mobileTheme = $request->validated('theme_mobile');

        XeDB::beginTransaction();

        try {
            XeMenu::updateMenu($menu, [
                'title' => $request->validated('menuTitle'),
                'description' => $request->input('menuDescription'),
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
     * @return RedirectResponse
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
     * @param Request $request request
     * @param string $menuId menu id
     * @return RedirectResponse
     */
    public function updateMenuPermission(Request $request, $menuId)
    {
        XeDB::beginTransaction();

        try {
            $menu = XeMenu::menus()->find($menuId);

            $this->permissionRegister($request, $menu->getKey(), [
                MenuHandler::ACCESS,
                MenuHandler::VISIBLE,
            ]);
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
     * @param Request $request request
     * @param string $menuId menu id
     * @return Presentable
     */
    public function selectType(Request $request, $menuId)
    {
        $parent = $request->query('parent', $menuId);

        return XePresenter::make('menu.selectItemType', [
            'menuId' => $menuId,
            'parent' => $parent,
        ]);
    }

    /**
     * Show the create from for the menu item.
     *
     * @param string $menuId menu id
     * @return Presentable
     */
    public function createItem(CreateMenuItemRequest $request, $menuId)
    {
        $menu = XeMenu::menus()->find($menuId);
        $menuConfig = XeMenu::getMenuTheme($menu);

        $parent = $request->query('parent');
        $selectedMenuType = $request->validated('selectType');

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
            'oldItemImages' => $this->resolveOldItemImages($request),
        ]);
    }

    /**
     * Store a new menu item.
     *
     * @param string $menuId where to store
     * @return RedirectResponse
     */
    public function storeItem(SaveMenuItemRequest $request, $menuId)
    {
        $inputs = $request->except([
            '_token',
            'theme_desktop',
            'theme_mobile',
        ]);
        $parentThemeMode = $request->input('parentTheme', false);

        if ($parentThemeMode === false) {
            $desktopTheme = $request->input('theme_desktop');
            $mobileTheme = $request->input('theme_mobile');
        } else {
            $desktopTheme = null;
            $mobileTheme = null;
        }

        $menu = XeMenu::menus()->find($menuId);

        list($itemInput, $menuTypeInput) = $this->inputClassify($inputs);
        $url = $this->urlAvailable(trim($request->validated('itemUrl'), " \t\n\r\0\x0B/"));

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
                'title' => $request->validated('itemTitle'),
                'url' => $url,
                'description' => $itemInput['itemDescription'],
                'target' => $itemInput['itemTarget'],
                'type' => $itemInput['selectedType'],
                'ordering' => $itemInput['itemOrdering'],
                'activated' => isset($itemInput['itemActivated']) ? $itemInput['itemActivated'] : 0,
                'parent_id' => $itemInput['parent'],
            ], $menuTypeInput);

            // link image 등록
            XeMenu::updateItem($item, [
                $this->getItemImageKeyName('menuImage') => $this->registerItemImage($request, $item, 'menuImage'),
                $this->getItemImageKeyName('basicImage') => $this->registerItemImage($request, $item, 'basicImage'),
                $this->getItemImageKeyName('hoverImage') => $this->registerItemImage($request, $item, 'hoverImage'),
                $this->getItemImageKeyName('selectedImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'selectedImage',
                ),
                $this->getItemImageKeyName('mBasicImage') => $this->registerItemImage($request, $item, 'mBasicImage'),
                $this->getItemImageKeyName('mHoverImage') => $this->registerItemImage($request, $item, 'mHoverImage'),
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
     * @param Request $request request
     * @param string $menuId menu id
     * @param string $itemId item id
     * @return Presentable
     */
    public function editItem(Request $request, $menuId, $itemId)
    {
        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(400);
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
            'oldItemImages' => $this->resolveOldItemImages($request),
        ]);
    }

    /**
     * Update a menu item.
     *
     * @param string $menuId menu id
     * @param string $itemId item id
     * @return RedirectResponse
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
            throw new InvalidArgumentHttpException(400);
        }

        $parentThemeMode = $request->input('parentTheme', false);

        if ($parentThemeMode === false) {
            $desktopTheme = $request->input('theme_desktop');
            $mobileTheme = $request->input('theme_mobile');
        } else {
            $desktopTheme = null;
            $mobileTheme = null;
        }

        list($itemInput, $menuTypeInput) = $this->inputClassify($inputs);
        $url = $this->urlAvailable(trim($request->validated('itemUrl'), " \t\n\r\0\x0B/"));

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
                'title' => $request->validated('itemTitle'),
                'url' => $url,
                'description' => $itemInput['itemDescription'],
                'target' => $itemInput['itemTarget'],
                'ordering' => $itemInput['itemOrdering'],
                'activated' => array_get($itemInput, 'itemActivated', '0'),
                $this->getItemImageKeyName('menuImage') => $this->registerItemImage($request, $item, 'menuImage'),
                $this->getItemImageKeyName('basicImage') => $this->registerItemImage($request, $item, 'basicImage'),
                $this->getItemImageKeyName('hoverImage') => $this->registerItemImage($request, $item, 'hoverImage'),
                $this->getItemImageKeyName('selectedImage') => $this->registerItemImage(
                    $request,
                    $item,
                    'selectedImage',
                ),
                $this->getItemImageKeyName('mBasicImage') => $this->registerItemImage($request, $item, 'mBasicImage'),
                $this->getItemImageKeyName('mHoverImage') => $this->registerItemImage($request, $item, 'mHoverImage'),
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
     * @return Presentable
     */
    public function permitItem($menuId, $itemId)
    {
        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(400);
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
     * @return RedirectResponse
     * @throws Exception
     */
    public function destroyItem($menuId, $itemId)
    {
        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(400);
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
     * @return Presentable
     */
    public function editItemPermission($menuId, $itemId)
    {
        $item = XeMenu::items()->find($itemId);
        $menu = $item->menu;

        if ($menu->getKey() !== $menuId) {
            throw new InvalidArgumentHttpException(400);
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
     * @param Request $request request
     * @param string $menuId menu id
     * @param string $itemId menu item id
     * @return RedirectResponse
     */
    public function updateItemPermission(Request $request, $menuId, $itemId)
    {
        XeDB::beginTransaction();

        try {
            $item = XeMenu::items()->find($itemId);
            $menu = $item->menu;

            if ($menu->getKey() !== $menuId) {
                throw new InvalidArgumentHttpException(400);
            }

            $this->permissionRegister(
                $request,
                XeMenu::permKeyString($item),
                [
                    MenuHandler::ACCESS,
                    MenuHandler::VISIBLE,
                ],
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
     * @throws Exception
     */
    public function moveItem(MoveMenuItemRequest $request)
    {
        $ordering = $request->validated('ordering');
        $itemId = $request->validated('itemId');
        $parentId = $request->validated('parent');

        XeDB::beginTransaction();

        try {

            $item = XeMenu::items()->find($itemId);

            /** @var Menu $menu */
            if (! $parent = XeMenu::items()->find($parentId)) {
                $menu = XeMenu::menus()->find($parentId);
            } else {
                $menu = $parent->menu;
            }
            $old = clone $item;
            // 이동되기 전 상태의 객체를 구성하기 위해 relation 을 사전에 load
            $old->ancestors;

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
     */
    public function setHome(SetHomeRequest $request)
    {
        $itemId = $request->validated('itemId');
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
     * @return string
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
     * @return string
     */
    protected function getItemImageKeyName($name)
    {
        return snake_case($name.'Id');
    }

    /**
     * Register a image of menu item.
     *
     * @param MenuItem $item menu item
     * @param string $name image field name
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

        if ($request->input($name) === '__delete_file__' && ! empty($item->{$columnKeyName})) {
            XeStorage::unBind($item->getKey(), $item->{$name}, true);

            return null;
        }

        return $item->{$columnKeyName};
    }

    /**
     * 폼으로 돌아왔을 때 다시 보여 줄 이미지 id 목록이다.
     *
     * old input은 요청 값 그대로이므로, 이 세션의 임시 업로드 id만 남겨
     * 임의의 파일 id로 다른 파일의 미리보기 URL을 조회하지 못하게 한다.
     *
     * @return array<string, string>
     */
    protected function resolveOldItemImages(HttpRequest $request)
    {
        $pendingFileIds = SaveMenuItemRequest::pendingItemImageIds($request);
        $oldItemImages = [];

        foreach (SaveMenuItemRequest::ITEM_IMAGE_NAMES as $name) {
            $fileId = $request->old($name);

            if (is_string($fileId) && in_array($fileId, $pendingFileIds, true)) {
                $oldItemImages[$name] = $fileId;
            }
        }

        return $oldItemImages;
    }

    /**
     * 입력값이 이 세션의 임시 업로드 이미지 id면 그 파일을 돌려준다.
     *
     * @param string $name image field name
     * @return File|null
     */
    protected function pullPendingItemImage(SaveMenuItemRequest $request, $name)
    {
        $fileId = $request->input($name);

        if (! is_string($fileId) || ! in_array($fileId, SaveMenuItemRequest::pendingItemImageIds($request), true)) {
            return null;
        }

        // storage:optimize가 먼저 정리했다면 null이 되어 기존 이미지를 유지한다.
        return XeStorage::find($fileId);
    }

    /**
     * Classify given inputs.
     *
     * @param array $inputs inputs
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
