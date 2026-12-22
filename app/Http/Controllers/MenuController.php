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
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Http\Request;
use Xpressengine\Menu\Exceptions\NotFoundModuleException;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\MenuType\DirectLink;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Permission\PermissionSupport;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Rules\StorageFileUploadRule;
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
     * 메뉴 아이템 이미지 입력 이름 목록이다.
     */
    private const array ITEM_IMAGE_NAMES = [
        'menuImage',
        'basicImage',
        'hoverImage',
        'selectedImage',
        'mBasicImage',
        'mHoverImage',
        'mSelectedImage',
    ];

    /**
     * 아직 메뉴 아이템에 연결되지 않은 임시 업로드 이미지 id를 보관하는 세션 key다.
     */
    private const string PENDING_ITEM_IMAGES_SESSION_KEY = 'settings.menu.pendingItemImages';

    /**
     * 세션에 보관할 임시 업로드 이미지 id의 최대 개수다. 오래된 id부터 버린다.
     *
     * 버려진 id의 파일은 어디에도 연결되지 않으므로(use_count = 0) `storage:optimize`가 정리한다.
     */
    private const int PENDING_ITEM_IMAGES_LIMIT = 50;

    /**
     * 메뉴 아이템 이미지 최대 크기(KB)다. formImage UIObject의 기본 maxSize(5,000,000 byte)와 맞춘다.
     */
    private const int ITEM_IMAGE_MAX_KILOBYTES = 4_882;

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
     * @param Request $request request
     * @return RedirectResponse
     */
    public function store(Request $request)
    {
        $desktopTheme = $request->input('theme_desktop');
        $mobileTheme = $request->input('theme_mobile');

        $rules = [
            'menuTitle' => 'required',
            'theme_desktop' => 'required',
            'theme_mobile' => 'required',
        ];

        $this->validate($request, $rules);

        XeDB::beginTransaction();

        try {
            $menu = XeMenu::createMenu([
                'title' => $request->input('menuTitle'),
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
     * @param Request $request request
     * @param string $menuId menu id
     * @return RedirectResponse
     */
    public function update(Request $request, $menuId)
    {
        $menu = XeMenu::menus()->find($menuId);

        $desktopTheme = $request->input('theme_desktop');
        $mobileTheme = $request->input('theme_mobile');

        $rules = [
            'menuTitle' => 'required',
            'theme_desktop' => 'required',
            'theme_mobile' => 'required',
        ];

        $this->validate($request, $rules);

        XeDB::beginTransaction();

        try {
            XeMenu::updateMenu($menu, [
                'title' => $request->input('menuTitle'),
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
     * @param Request $request request
     * @param string $menuId menu id
     * @return Presentable
     */
    public function createItem(Request $request, $menuId)
    {
        $this->validate($request, ['selectType' => 'required']);

        $menu = XeMenu::menus()->find($menuId);
        $menuConfig = XeMenu::getMenuTheme($menu);

        $parent = $request->query('parent');
        $selectedMenuType = $request->query('selectType');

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
     * @param Request $request request
     * @param string $menuId where to store
     * @return RedirectResponse
     */
    public function storeItem(Request $request, $menuId)
    {
        $this->keepUploadedItemImages($request);

        $this->validate($request, [
            'itemUrl' => 'required',
            'itemTitle' => 'langRequired',
        ], $this->getItemValidationMessages());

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
        $url = $this->urlAvailable(trim($itemInput['itemUrl'], " \t\n\r\0\x0B/"));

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
                'title' => $itemInput['itemTitle'],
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
        $this->forgetPendingItemImages($request);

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
     * @param Request $request request
     * @param string $menuId menu id
     * @param string $itemId item id
     * @return RedirectResponse
     */
    public function updateItem(Request $request, $menuId, $itemId)
    {
        $this->keepUploadedItemImages($request);

        $this->validate($request, [
            'itemUrl' => 'required',
            'itemTitle' => 'langRequired',
        ], $this->getItemValidationMessages());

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
        $url = $this->urlAvailable(trim($itemInput['itemUrl'], " \t\n\r\0\x0B/"));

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
                'title' => $itemInput['itemTitle'],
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
        $this->forgetPendingItemImages($request);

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
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     */
    public function moveItem(Request $request)
    {
        $ordering = $request->input('ordering');
        $itemId = $request->input('itemId');
        $parentId = $request->input('parent');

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
     * @param Request $request request
     * @return Presentable
     */
    public function setHome(Request $request)
    {
        $this->validate($request, ['itemId' => 'required']);

        $itemId = $request->input('itemId');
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
     * @param Request $request request
     * @param MenuItem $item menu item
     * @param string $name image field name
     * @return string|null
     */
    protected function registerItemImage(Request $request, MenuItem $item, $name)
    {
        $columnKeyName = $this->getItemImageKeyName($name);

        // 업로드는 keepUploadedItemImages()에서 미리 해 두었으므로 여기서는 임시 이미지를 아이템에 연결한다.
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
     * 메뉴 아이템 유효성 검사 메시지다. 입력 이름(itemUrl 등) 대신 사용자가 보는 항목 이름으로 안내한다.
     *
     * @return array<string, string>
     */
    protected function getItemValidationMessages()
    {
        return [
            'itemUrl.required' => xe_trans('xe::menuItemUrlRequired'),
            'itemTitle.lang_required' => xe_trans('xe::menuItemTitleRequired'),
        ];
    }

    /**
     * 새로 업로드된 아이템 이미지를 유효성 검사 전에 임시로 저장한다.
     *
     * 유효성 검사에 실패해 폼으로 돌아가면 브라우저는 파일 입력칸을 다시 채울 수 없다.
     * 그래서 업로드된 파일을 먼저 저장하고 입력값을 파일 id로 바꿔 둔다.
     * 이 id는 old input으로 폼에 돌아가 미리보기와 hidden input으로 다시 제출된다.
     * 임의의 파일 id를 연결하지 못하도록, 이 세션에서 업로드한 id만 세션에 기록해 허용한다.
     *
     * @param Request $request request
     * @return void
     */
    protected function keepUploadedItemImages(Request $request)
    {
        $pendingFileIds = $this->getPendingItemImageIds($request);
        $errors = [];

        foreach (self::ITEM_IMAGE_NAMES as $name) {
            $uploadImg = $request->file($name);

            if (! $uploadImg) {
                continue;
            }

            $request->files->remove($name);

            // 검증에 실패한 파일은 저장하지 않는다. 이전 요청에서 올려 둔 임시 id(hidden input)는 그대로 남는다.
            $error = $this->validateItemImage($name, $uploadImg);

            if ($error !== null) {
                $errors[$name] = $error;

                continue;
            }

            try {
                $file = XeStorage::upload($uploadImg, 'public/menu');
            } catch (InvalidFileException $e) {
                $errors[$name] = $e->getMessage();

                continue;
            }

            $fileId = (string) $file->getKey();
            $pendingFileIds[] = $fileId;
            $request->merge([$name => $fileId]);
        }

        $pendingFileIds = array_values(array_unique($pendingFileIds));

        $request->session()->put(
            self::PENDING_ITEM_IMAGES_SESSION_KEY,
            array_slice($pendingFileIds, -self::PENDING_ITEM_IMAGES_LIMIT),
        );

        // 통과한 파일은 임시 id로 바뀐 상태이므로, 실패한 항목만 고쳐서 다시 제출하면 된다.
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * 메뉴 아이템 이미지 업로드 파일을 검증하고, 실패하면 첫 오류 메시지를 돌려준다.
     *
     * 브라우저의 accept/acceptFileTypes 검사와 별개로, 실제 파일 내용 기준 이미지 형식·크기와
     * Storage 업로드 정책을 서버에서 다시 확인한다.
     *
     * @param string $name image field name
     * @param UploadedFile $uploaded uploaded file
     * @return string|null
     */
    protected function validateItemImage($name, UploadedFile $uploaded)
    {
        $validator = Validator::make(
            [$name => $uploaded],
            [$name => [
                'file',
                'image',
                'mimes:gif,jpg,jpeg,png',
                'max:'.self::ITEM_IMAGE_MAX_KILOBYTES,
                StorageFileUploadRule::make(),
            ]],
            [],
            [$name => $this->getItemImageLabel($name)],
        );

        return $validator->fails() ? $validator->errors()->first($name) : null;
    }

    /**
     * 유효성 검사 메시지에 쓸 메뉴 아이템 이미지 항목 이름이다.
     *
     * @param string $name image field name
     * @return string
     */
    protected function getItemImageLabel($name)
    {
        $state = [
            'basicImage' => 'xe::default',
            'hoverImage' => 'xe::hover',
            'selectedImage' => 'xe::selected',
            'mBasicImage' => 'xe::default',
            'mHoverImage' => 'xe::hover',
            'mSelectedImage' => 'xe::selected',
        ];

        if (! isset($state[$name])) {
            return xe_trans('xe::menuImage');
        }

        return (str_starts_with($name, 'm') ? 'Mobile' : 'PC').' - '.xe_trans($state[$name]);
    }

    /**
     * 이 세션에서 업로드했지만 아직 아이템에 연결하지 않은 이미지 id 목록이다.
     *
     * @param Request $request request
     * @return string[]
     */
    protected function getPendingItemImageIds(Request $request)
    {
        $pendingFileIds = $request->session()->get(self::PENDING_ITEM_IMAGES_SESSION_KEY, []);

        if (! is_array($pendingFileIds)) {
            return [];
        }

        return array_values(array_map('strval', array_filter($pendingFileIds, 'is_scalar')));
    }

    /**
     * 폼으로 돌아왔을 때 다시 보여 줄 이미지 id 목록이다.
     *
     * old input은 요청 값 그대로이므로, 이 세션의 임시 업로드 id만 남겨
     * 임의의 파일 id로 다른 파일의 미리보기 URL을 조회하지 못하게 한다.
     *
     * @param Request $request request
     * @return array<string, string>
     */
    protected function resolveOldItemImages(Request $request)
    {
        $pendingFileIds = $this->getPendingItemImageIds($request);
        $oldItemImages = [];

        foreach (self::ITEM_IMAGE_NAMES as $name) {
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
     * @param Request $request request
     * @param string $name image field name
     * @return File|null
     */
    protected function pullPendingItemImage(Request $request, $name)
    {
        $fileId = $request->input($name);

        if (! is_string($fileId) || ! in_array($fileId, $this->getPendingItemImageIds($request), true)) {
            return null;
        }

        // storage:optimize가 먼저 정리했다면 null이 되어 기존 이미지를 유지한다.
        return XeStorage::find($fileId);
    }

    /**
     * 저장이 끝난 뒤 아이템에 연결된 이미지 id를 임시 목록에서 뺀다.
     *
     * 트랜잭션이 롤백되면 같은 id로 다시 제출할 수 있어야 하므로 커밋 후에만 호출한다.
     *
     * @param Request $request request
     * @return void
     */
    protected function forgetPendingItemImages(Request $request)
    {
        $submittedFileIds = array_filter(
            array_map(fn ($name) => $request->input($name), self::ITEM_IMAGE_NAMES),
            'is_string',
        );
        $request->session()->put(
            self::PENDING_ITEM_IMAGES_SESSION_KEY,
            array_values(array_diff($this->getPendingItemImageIds($request), $submittedFileIds)),
        );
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
