<?php

/**
 * Class MenuMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use App\Facades\XeLang;
use App\Facades\XeTheme;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Plugins\Board\Components\Skins\Board\Blog\BlogSkin;
use Xpressengine\Plugins\Board\Components\Skins\Board\Gallery\GallerySkin;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Support\Migration;

/**
 * Class MenuMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuMigration extends Migration
{
    use Concerns\ManagesLookupIndexes;

    private const array LOOKUP_INDEXES = [
        'ancestor_depth_index' => ['ancestor', 'depth'],
        'descendant_depth_index' => ['descendant', 'depth'],
    ];

    private const string MENU_TABLE = 'menu';

    private const string MENU_ITEM_TABLE = 'menu_item';

    private const string MENU_CLOSURE_TABLE = 'menu_closure';

    private const string MENU_IMAGE_ID_COLUMN = 'menu_image_id';

    private const string MENU_ORDERING_COLUMN = 'ordering';

    private const string SITE_KEY_COLUMN = 'site_key';

    private const string DEFAULT_SITE_KEY = 'default';

    private const string DEFAULT_MENU_THEME = 'theme/together@together.0';

    private const string HOME_MENU_THEME = 'theme/together@together.1';

    public function install(): void
    {
        $this->createMenus();
        $this->createMenuItems();
        $this->createMenuClosure();
    }

    public function installed(string $siteKey = self::DEFAULT_SITE_KEY): void
    {
        $this->storeDefaultConfigs($siteKey);

    }

    public function initialized(): void
    {

        $menuHandler = app(MenuHandler::class);

        $siteDefaults = app(ConfigManager::class)->get('site.default');

        if ($siteDefaults !== null && $siteDefaults->get('defaultMenu') !== null) {
            return;
        }

        $mainMenuTitle = '메인 메뉴';

        $mainMenu = $menuHandler->createMenu([
            'title' => $mainMenuTitle,
            'description' => 'Main Menu',
            self::SITE_KEY_COLUMN => self::DEFAULT_SITE_KEY,
        ]);

        $menuHandler->setMenuTheme(
            $mainMenu,
            desktopTheme: self::DEFAULT_MENU_THEME,
            mobileTheme: self::DEFAULT_MENU_THEME,
        );

        app(PermissionHandler::class)->register(
            $mainMenu->getKey(),
            $menuHandler->getDefaultGrant(),
        );

        $this->syncMainMenuThemes($mainMenu->getKey());

        $this->createHomeWidgetMenu($mainMenu);
        $this->createBoardMenus($mainMenu);
    }

    public function checkUpdated(mixed $installedVersion = null): bool
    {
        return $this->hasMenuImageColumn()
            && $this->hasMenuOrderingColumn()
            && Schema::hasColumn(self::MENU_ITEM_TABLE, column: self::SITE_KEY_COLUMN)
            && $this->missingLookupIndexes(self::MENU_CLOSURE_TABLE, self::LOOKUP_INDEXES) === [];
    }

    public function update(mixed $installedVersion = null): void
    {
        $this->ensureLookupIndexes(self::MENU_CLOSURE_TABLE, self::LOOKUP_INDEXES);

        if ($this->hasMenuImageColumn() === false) {
            $this->addMenuImageColumn();
        }

        if ($this->hasMenuOrderingColumn() === false) {
            $this->addMenuOrderingColumn();
        }

        if (! Schema::hasColumn(self::MENU_ITEM_TABLE, column: self::SITE_KEY_COLUMN)) {
            Schema::table(
                table: self::MENU_ITEM_TABLE,
                callback: static function (Blueprint $blueprint): void {
                    $blueprint->string(self::SITE_KEY_COLUMN, 50)
                        ->nullable()
                        ->default(self::DEFAULT_SITE_KEY)
                        ->comment('site key. for multi web site support.');

                    $blueprint->index(self::SITE_KEY_COLUMN);
                },
            );
        }
    }

    private function createMenus(): void
    {
        if (Schema::hasTable(self::MENU_TABLE)) {
            return;
        }

        Schema::create(
            self::MENU_TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 8)
                    ->comment('ID');

                $blueprint->string('title')
                    ->comment('menu title');

                $blueprint->string(self::SITE_KEY_COLUMN)
                    ->default(self::DEFAULT_SITE_KEY)
                    ->comment('site key. for multi web site support.');

                $blueprint->text('description')
                    ->nullable()
                    ->comment('description');

                $blueprint->integer('count')
                    ->default(0)
                    ->comment('number of menu item');

                $blueprint->integer(self::MENU_ORDERING_COLUMN)
                    ->default(0)
                    ->comment('ordering number for menu sort.');

                $blueprint->primary('id');
            }
        );
    }

    private function createMenuItems(): void
    {
        if (Schema::hasTable(self::MENU_ITEM_TABLE)) {
            return;
        }

        Schema::create(
            self::MENU_ITEM_TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 8)
                    ->comment('ID');

                $blueprint->string('menu_id')
                    ->comment('menu ID');

                $blueprint->string('parent_id')
                    ->nullable()
                    ->comment('parent ID. parent menu item ID.');

                $blueprint->string('title')
                    ->comment('menu title. It can be code of translation information.');

                $blueprint->string('url')
                    ->comment('URL');

                $blueprint->text('description')
                    ->nullable()
                    ->comment('menu description. It can be code of translation information.');

                $blueprint->string('target')
                    ->comment('HTML <a> tag target attribute value');

                $blueprint->string('type')
                    ->comment('Module Type. Module ID of registered this menu item.');

                $blueprint->string(self::MENU_IMAGE_ID_COLUMN, 36)
                    ->nullable()
                    ->comment('menu item image');

                $blueprint->string('basic_image_id', 36)
                    ->nullable()
                    ->comment('image menu item setting');

                $blueprint->string('hover_image_id', 36)
                    ->nullable()
                    ->comment('image menu item setting');

                $blueprint->string('selected_image_id', 36)
                    ->nullable()
                    ->comment('image menu item setting');

                $blueprint->string('m_basic_image_id', 36)
                    ->nullable()
                    ->comment('image menu item setting');

                $blueprint->string('m_hover_image_id', 36)
                    ->nullable()
                    ->comment('image menu item setting');

                $blueprint->string('m_selected_image_id', 36)
                    ->nullable()
                    ->comment('image menu item setting');

                $blueprint->integer(self::MENU_ORDERING_COLUMN)
                    ->default(0)
                    ->comment('ordering number for menu item sort.');

                $blueprint->boolean('activated')
                    ->default(true)
                    ->comment('value of menu item activating');

                $blueprint->string('options')
                    ->default('')
                    ->comment('options');

                $blueprint->string(self::SITE_KEY_COLUMN, 50)
                    ->nullable()
                    ->default(self::DEFAULT_SITE_KEY)
                    ->comment('site key. for multi web site support.');

                $blueprint->index(self::SITE_KEY_COLUMN);
                $blueprint->primary('id');
            }
        );
    }

    private function createMenuClosure(): void
    {
        if (Schema::hasTable(self::MENU_CLOSURE_TABLE)) {
            $this->ensureLookupIndexes(self::MENU_CLOSURE_TABLE, self::LOOKUP_INDEXES);

            return;
        }

        Schema::create(
            self::MENU_CLOSURE_TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('ancestor')
                    ->comment('parent menu item ID');

                $blueprint->string('descendant')
                    ->comment('child menu item ID');

                $blueprint->integer('depth')
                    ->comment('depth');
                self::addLookupIndexes($blueprint, self::LOOKUP_INDEXES);
            }
        );
    }

    private function storeDefaultConfigs(string $siteKey): void
    {
        DB::table('config')->insertOrIgnore([
            [
                'name' => 'menu',
                'vars' => '[]',
                self::SITE_KEY_COLUMN => $siteKey,
            ],
            [
                'name' => 'site',
                'vars' => '[]',
                self::SITE_KEY_COLUMN => $siteKey,
            ],
            [
                'name' => 'site.default',
                'vars' => '[]',
                self::SITE_KEY_COLUMN => $siteKey,
            ],
        ]);
    }

    private function storeLocalizedLabel(array $labels): string
    {
        $langKey = XeLang::genUserKey();
        $default = $labels['en'] ?? array_values($labels)[0] ?? '';

        collect(XeLang::getLocales())->each(
            static function (string $locale) use ($langKey, $labels, $default): void {
                $value = $labels[$locale] ?? $default;

                XeLang::save(
                    $langKey,
                    $locale,
                    $value,
                    multiLine: false,
                );
            },
        );

        return $langKey;
    }

    private function hasMenuImageColumn(): bool
    {
        return Schema::hasColumn(
            self::MENU_ITEM_TABLE,
            self::MENU_IMAGE_ID_COLUMN,
        );
    }

    private function addMenuImageColumn(): void
    {
        Schema::table(
            table: self::MENU_ITEM_TABLE,
            callback: static function (Blueprint $blueprint): void {
                $blueprint->string(self::MENU_IMAGE_ID_COLUMN, 36)
                    ->nullable()
                    ->after('type');
            },
        );
    }

    private function hasMenuOrderingColumn(): bool
    {
        return Schema::hasColumn(
            self::MENU_TABLE,
            self::MENU_ORDERING_COLUMN,
        );
    }

    private function addMenuOrderingColumn(): void
    {
        if ($this->hasMenuOrderingColumn() === false) {
            Schema::table(
                table: self::MENU_TABLE,
                callback: static function (Blueprint $blueprint): void {
                    $blueprint->integer(self::MENU_ORDERING_COLUMN)
                        ->default(0)
                        ->comment('ordering number for menu sort.')
                        ->after('count');
                },
            );
        }

        $items = Menu::query()->get();

        foreach ($items as $index => $item) {
            Menu::query()
                ->whereKey($item->getKey())
                ->update([self::MENU_ORDERING_COLUMN => $index + 1]);
        }

    }

    private function applySiteDefaults(Menu $mainMenu, string $homeId): void
    {
        $siteTitle = $this->storeLocalizedLabel([
            'ko' => 'XE3',
            'en' => 'XE3',
        ]);

        $configManager = app(ConfigManager::class);

        $configEntity = $configManager->get(
            'site.default',
        );

        $configEntity->set('defaultMenu', $mainMenu->getKey());
        $configEntity->set('homeInstance', $homeId);
        $configEntity->set('site_title', $siteTitle);

        $configManager->modify($configEntity);
    }

    private function createHomeWidgetMenu(Menu $mainMenu): MenuItem
    {
        $theme = self::HOME_MENU_THEME;

        $menuHandler = app(MenuHandler::class);

        $menuTitle = $this->storeLocalizedLabel([
            'ko' => '홈',
            'en' => 'Home',
        ]);

        $inputs = [
            'menu_id' => $mainMenu->getKey(),
            'parent_id' => null,
            'title' => $menuTitle,
            'url' => 'home',
            'description' => 'home',
            'target' => '',
            'type' => 'widgetpage@widgetpage',
            self::MENU_ORDERING_COLUMN => '1',
            'activated' => '1',
        ];

        $menuTypeInput = [
            'pageTitle' => 'Welcome to XpressEngine3',
            'comment' => false,
            'siteKey' => self::DEFAULT_SITE_KEY,
        ];

        $menuItem = $menuHandler->createItem(
            $mainMenu,
            $inputs,
            $menuTypeInput,
        );

        $menuHandler->setMenuItemTheme(
            $menuItem,
            desktopTheme: $theme,
            mobileTheme: $theme,
        );

        app(PermissionHandler::class)->register(
            $menuHandler->permKeyString($menuItem),
            new Grant(),
        );

        $this->applySiteDefaults(
            $mainMenu,
            $menuItem->getKey(),
        );

        return $menuItem;
    }

    private function createBoardMenus(Menu $mainMenu): void
    {

        $menuHandler = app(MenuHandler::class);

        $skinHandler = app(SkinHandler::class);

        $items = $this->createBoardItems(
            $menuHandler,
            $mainMenu,
        );

        $this->applyBoardThemes(
            $menuHandler,
            $items['notice'],
            $items['blog'],
            $items['board'],
            $items['gallery'],
        );

        $this->registerBoardPermissions(
            $menuHandler,
            $items,
        );

        $this->assignBlogBoardSkin(
            $skinHandler,
            $items['blog'],
        );

        $this->assignGalleryBoardSkin(
            $skinHandler,
            $items['gallery'],
        );
    }

    private function createBoardItems(MenuHandler $menuHandler, Menu $mainMenu): array
    {
        $definitions = $this->boardMenuDefinitions(
            $mainMenu,
        );

        return Arr::mapWithKeys(
            $definitions,
            fn (array $definition, int|string $key): array => [
                (string) $key => $menuHandler->createItem(
                    $mainMenu,
                    $definition['menuInput'],
                    $definition['typeInput'],
                ),
            ],
        );
    }

    private function boardMenuDefinitions(Menu $mainMenu): array
    {
        return [
            'notice' => [
                'menuInput' => [
                    'menu_id' => (string) $mainMenu->getKey(),
                    'parent_id' => null,
                    'title' => $this->storeLocalizedLabel([
                        'ko' => 'Notice',
                        'en' => 'Notice',
                    ]),
                    'url' => 'notice',
                    'description' => 'notice',
                    'target' => '',
                    'type' => 'board@board',
                    self::MENU_ORDERING_COLUMN => '1',
                    'activated' => '1',
                ],
                'typeInput' => [
                    'page_title' => 'XpressEngine3 Board',
                    'board_name' => 'Notice',
                    self::SITE_KEY_COLUMN => self::DEFAULT_SITE_KEY,
                    'revision' => 'true',
                    'division' => 'false',
                ],
            ],

            'blog' => [
                'menuInput' => [
                    'menu_id' => (string) $mainMenu->getKey(),
                    'parent_id' => null,
                    'title' => $this->storeLocalizedLabel([
                        'ko' => 'Blog',
                        'en' => 'Blog',
                    ]),
                    'url' => 'blog',
                    'description' => 'blog',
                    'target' => '',
                    'type' => 'board@board',
                    self::MENU_ORDERING_COLUMN => '2',
                    'activated' => '1',
                ],
                'typeInput' => [
                    'page_title' => 'XpressEngine3 Board',
                    'board_name' => 'Blog',
                    self::SITE_KEY_COLUMN => self::DEFAULT_SITE_KEY,
                    'revision' => 'true',
                    'division' => 'false',
                ],
            ],

            'board' => [
                'menuInput' => [
                    'menu_id' => (string) $mainMenu->getKey(),
                    'parent_id' => null,
                    'title' => $this->storeLocalizedLabel([
                        'ko' => 'Board',
                        'en' => 'Board',
                    ]),
                    'url' => 'board',
                    'description' => 'board',
                    'target' => '',
                    'type' => 'board@board',
                    self::MENU_ORDERING_COLUMN => '3',
                    'activated' => '1',
                ],
                'typeInput' => [
                    'page_title' => 'XpressEngine3 Board',
                    'board_name' => 'Board',
                    self::SITE_KEY_COLUMN => self::DEFAULT_SITE_KEY,
                    'revision' => 'true',
                    'division' => 'false',
                ],
            ],

            'gallery' => [
                'menuInput' => [
                    'menu_id' => (string) $mainMenu->getKey(),
                    'parent_id' => null,
                    'title' => $this->storeLocalizedLabel([
                        'ko' => 'Gallery',
                        'en' => 'Gallery',
                    ]),
                    'url' => 'gallery',
                    'description' => 'gallery',
                    'target' => '',
                    'type' => 'board@board',
                    self::MENU_ORDERING_COLUMN => '4',
                    'activated' => '1',
                ],
                'typeInput' => [
                    'page_title' => 'XpressEngine3 Board',
                    'board_name' => 'Gallery',
                    self::SITE_KEY_COLUMN => self::DEFAULT_SITE_KEY,
                    'revision' => 'true',
                    'division' => 'false',
                ],
            ],
        ];
    }

    private function applyBoardThemes(MenuHandler $menuHandler, MenuItem ...$items): void
    {
        foreach ($items as $item) {
            $menuHandler->setMenuItemTheme($item, '', '');
        }
    }

    private function registerBoardPermissions(MenuHandler $menuHandler, array $items): void
    {
        foreach ($items as $item) {
            app(PermissionHandler::class)->register(
                $menuHandler->permKeyString($item),
                new Grant(),
            );
        }
    }

    private function assignBlogBoardSkin(SkinHandler $skinHandler, MenuItem $menuItem): void
    {
        $blogSkin = $skinHandler->get(
            BlogSkin::getId(),
        );

        $this->assignBoardSkin(
            $skinHandler,
            $menuItem->getKey(),
            $blogSkin,
        );
    }

    private function assignGalleryBoardSkin(SkinHandler $skinHandler, MenuItem $menuItem): void
    {
        $gallerySkin = $skinHandler->get(
            GallerySkin::getId(),
        );

        $this->assignBoardSkin(
            $skinHandler,
            $menuItem->getKey(),
            $gallerySkin,
        );
    }

    private function assignBoardSkin(SkinHandler $skinHandler, string $menuItemId, mixed $skin): void
    {
        $skinHandler->assign(
            'module/board@board:'.$menuItemId,
            $skin,
            DeviceMode::DESKTOP->value,
        );

        $skinHandler->assign(
            'module/board@board:'.$menuItemId,
            $skin,
            DeviceMode::MOBILE->value,
        );
    }

    private function syncMainMenuThemes(string $mainMenu): void
    {
        XeTheme::setThemeInstanceValue(
            self::DEFAULT_MENU_THEME,
            'mainMenu',
            $mainMenu,
        );

        XeTheme::setThemeInstanceValue(
            self::HOME_MENU_THEME,
            'mainMenu',
            $mainMenu,
        );
    }
}
