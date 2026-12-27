<?php

/**
 * This file defines web.php.
 *
 * @category    Routes
 * @package     Routes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

use App\Http\Controllers;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CaptchaSettingsController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CategoryItemController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\DynamicFieldController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\FieldTypeController;
use App\Http\Controllers\LangController;
use App\Http\Controllers\LanguagePackController;
use App\Http\Controllers\LanguageSettingsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\MediaLibrary\MediaLibraryController;
use App\Http\Controllers\MediaLibrary\Settings\MediaLibrarySettingsController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\Plugin\ExtensionSettingsController;
use App\Http\Controllers\Plugin\PluginManageController;
use App\Http\Controllers\Plugin\ThemeSettingsController;
use App\Http\Controllers\PluginController;
use App\Http\Controllers\PluginInstallController;
use App\Http\Controllers\RegisterSettingsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SkinController;
use App\Http\Controllers\SpotlightController;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\ToggleMenuController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\Settings\GroupController;
use App\Http\Controllers\User\Settings\SettingController;
use App\Http\Controllers\User\Settings\TermsController as SettingsTermsController;
use App\Http\Controllers\User\Settings\UserController as SettingsUserController;
use App\Http\Controllers\User\TermsController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\WidgetBoxController;
use App\Http\Controllers\WidgetBoxHistoryController;
use App\Http\Controllers\WidgetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

/**
 * Path: /api/category-items
 * Alias: category_items.*
 */
Route::group(['prefix' => '/api/category-items'], static function () {
    /**
     * Path: /api/category-items/{id}
     */
    Route::group([
        'prefix' => '/{id}',
        'where' => ['id' => '[0-9]+'],
    ], static function () {
        /**
         * Path: /api/category-items/{id}/children
         * Alias: category_items.children
         * Method: GET
         */
        Route::get('/children', [
            'as' => 'category_items.children',
            'uses' => CategoryItemController::class.'@getChildren',
        ]);
    });
});

Route::settings(
    '/',
    function () {
        Route::get('/', [
            'as' => 'settings',
            'uses' => DashboardController::class.'@redirect',
        ]);
    },
);

Route::settings(
    'dashboard',
    function () {
        Route::get(
            '/',
            [
                'as' => 'settings.dashboard',
                'uses' => DashboardController::class.'@index',
                'settings_menu' => ['dashboard.home'],
            ],
        );
    },
);

Route::settings('captcha', function () {
    Route::get('/', [
        'as' => 'settings.captcha.edit',
        'uses' => CaptchaSettingsController::class.'@edit',
        'settings_menu' => ['setting.captcha'],
    ]);
    Route::post('/', [
        'as' => 'settings.captcha.update',
        'uses' => CaptchaSettingsController::class.'@update',
    ]);
});

Route::settings('lang', function () {
    Route::get('config', [LanguageSettingsController::class, 'edit'])->name('settings.lang.config');
    Route::put('config', [LanguageSettingsController::class, 'update'])->name('settings.lang.update');
    Route::delete('config', [LanguageSettingsController::class, 'reset'])->name('settings.lang.reset');
    Route::post('packs', [LanguagePackController::class, 'store'])->name('settings.lang.packs.store');
    Route::delete('packs/{locale}', [LanguagePackController::class, 'destroy'])->name('settings.lang.packs.destroy');

    Route::put('save', [
        'as' => 'settings.lang.save',
        'uses' => LangController::class.'@save',
    ]);
    Route::get('/', [
        'as' => 'settings.lang.index',
        'uses' => LangController::class.'@index',
        'settings_menu' => ['setting.lang'],
    ]);

    Route::get('import', [
        'as' => 'settings.lang.import',
        'uses' => LangController::class.'@getImport',
    ]);
    Route::post(
        'import',
        [
            'as' => 'settings.lang.import.store',
            'uses' => LangController::class.'@import',
        ],
    );
});

Route::group(
    ['prefix' => 'lang'],
    function () {
        Route::match(
            [
                'GET',
                'POST',
            ],
            'lines/many',
            [
                'as' => 'lang.lines.many',
                'uses' => LangController::class.'@getLinesMany',
            ],
        );
        Route::get(
            'lines/{key?}',
            [
                'as' => 'lang.lines.key',
                'uses' => LangController::class.'@getLinesWithKey',
            ],
        );
        Route::get(
            'search/{locale}',
            [
                'as' => 'lang.search',
                'uses' => LangController::class.'@searchKeyword',
            ],
        );
    },
);

/* user */

/*
 * user/auth
 * */
Route::group(
    ['prefix' => 'auth', 'middleware' => \App\Http\Middleware\AccountOrigin::class],
    function () {
        // login
        Route::get('login', [
            'as' => 'login',
            'uses' => AuthController::class.'@getLogin',
        ]);
        Route::post('login', [
            'as' => 'login.store',
            'uses' => AuthController::class.'@postLogin',
        ]);

        // register
        Route::get(
            'register',
            [
                'as' => 'auth.register',
                'uses' => RegisterController::class.'@getRegister',
            ],
        ); // for select method to confirm user
        Route::post(
            'term_agree',
            [
                'as' => 'auth.register.term_agree',
                'uses' => RegisterController::class.'@postTermAgree',
            ],
        );

        // Route::get('register/create', ['as' => 'auth.register.create', 'uses' => Controllers\Auth\RegisterController::class . '@getRegisterForm']); // for create form
        Route::post(
            'register',
            [
                'as' => 'auth.register.store',
                'uses' => RegisterController::class.'@postRegister',
            ],
        ); // for store

        // pending_email approve
        Route::post(
            'send_approve_email',
            [
                'as' => 'auth.send_approve_email',
                'uses' => RegisterController::class.'@getSendApproveEmail',
            ],
        );
        Route::get(
            'approve_email',
            [
                'as' => 'auth.approve_email',
                'uses' => RegisterController::class.'@postApproveEmail',
            ],
        );

        Route::get(
            'register/add',
            [
                'as' => 'auth.register.add',
                'uses' => RegisterController::class.'@getRegisterAddInfo',
            ],
        );
        Route::post(
            'register/add',
            [
                'as' => 'auth.register.add.store',
                'uses' => RegisterController::class.'@postRegisterAddInfo',
            ],
        );

        Route::post(
            'register/check/email',
            [
                'as' => 'auth.register.check.email',
                'uses' => RegisterController::class.'@validateEmail',
            ],
        );
        Route::post(
            'register/check/name',
            [
                'as' => 'auth.register.check.name',
                'uses' => RegisterController::class.'@validateDisplayName',
            ],
        );
        Route::post(
            'register/check/login_id',
            [
                'as' => 'auth.register.check.login_id',
                'uses' => RegisterController::class.'@validateLoginId',
            ],
        );

        // email confirm
        Route::get(
            'confirm',
            [
                'as' => 'auth.confirm',
                'uses' => AuthController::class.'@getConfirm',
            ],
        ); // confirm email

        // logout
        Route::get('logout', [
            'as' => 'logout',
            'uses' => AuthController::class.'@getLogout',
        ]);

        // password reset request
        Route::get('reset', [
            'as' => 'auth.reset',
            'uses' => PasswordController::class.'@getReset',
        ]);
        Route::post(
            'reset',
            [
                'as' => 'auth.reset.store',
                'uses' => PasswordController::class.'@postReset',
            ],
        );

        // password reset
        Route::get(
            'password',
            [
                'as' => 'auth.password',
                'uses' => PasswordController::class.'@getPassword',
            ],
        );
        Route::post(
            'password',
            [
                'as' => 'auth.password.update',
                'uses' => PasswordController::class.'@postPassword',
            ],
        );

        // terms
        Route::get('terms/{id}', [
            'as' => 'auth.terms',
            'uses' => AuthController::class.'@terms',
        ]);

        // admin auth
        Route::get('admin', [
            'as' => 'auth.admin',
            'uses' => AuthController::class.'@getAdminAuth',
        ]);
        Route::post(
            'admin',
            [
                'as' => 'auth.admin.store',
                'uses' => AuthController::class.'@postAdminAuth',
            ],
        );

        // pending user
        Route::get(
            '/pending_admin',
            [
                'as' => 'auth.pending_admin',
                'uses' => AuthController::class.'@pendingAdmin',
            ],
        );
        Route::get(
            '/pending_email',
            [
                'as' => 'auth.pending_email',
                'uses' => AuthController::class.'@pendingEmail',
            ],
        );
    },
);

/*
 * user/profile
 * */
Route::group(
    ['prefix' => '@{user}'],
    function () {
        // profile
        Route::get('/', [
            'as' => 'user.profile',
            'uses' => ProfileController::class.'@index',
        ]);
        Route::post(
            '/',
            [
                'as' => 'user.profile.update',
                'uses' => ProfileController::class.'@update',
                'middleware' => 'auth',
            ],
        );
    },
);

/*
 * user settings
 * */
Route::group(
    ['prefix' => 'user', 'middleware' => \App\Http\Middleware\AccountOrigin::class],
    function () {
        Route::get('/{section?}', [
            'as' => 'user.settings',
            'uses' => UserController::class.'@show',
        ]);

        // Settings section
        Route::group(
            ['prefix' => 'settings'],
            function () {
                Route::group(
                    ['prefix' => 'name'],
                    function () {
                        Route::post(
                            '/',
                            [
                                'as' => 'user.settings.name.update',
                                'uses' => UserController::class.'@updateDisplayName',
                            ],
                        );

                        // check name exists
                        Route::post(
                            'check',
                            [
                                'as' => 'user.settings.name.check',
                                'uses' => UserController::class.'@validateDisplayName',
                            ],
                        );
                    },
                );

                Route::group(
                    ['prefix' => 'password'],
                    function () {
                        Route::post(
                            '/',
                            [
                                'as' => 'user.settings.password.update',
                                'uses' => UserController::class.'@updatePassword',
                            ],
                        );
                        // check password is valid
                        Route::post(
                            'check',
                            [
                                'as' => 'user.settings.password.check',
                                'uses' => UserController::class.'@validatePassword',
                            ],
                        );
                    },
                );

                // mail action at edit
                Route::group(
                    ['prefix' => 'mail'],
                    function () {
                        Route::get(
                            'list',
                            [
                                'as' => 'user.settings.mail.list',
                                'uses' => UserController::class.'@getMailList',
                            ],
                        );
                        Route::post(
                            'add',
                            [
                                'as' => 'user.settings.mail.add',
                                'uses' => UserController::class.'@addMail',
                            ],
                        );
                        Route::post(
                            'update',
                            [
                                'as' => 'user.settings.mail.update',
                                'uses' => UserController::class.'@updateMainMail',
                            ],
                        );
                        Route::post(
                            'confirm',
                            [
                                'as' => 'user.settings.mail.confirm',
                                'uses' => UserController::class.'@confirmMail',
                            ],
                        );
                        Route::post(
                            'delete',
                            [
                                'as' => 'user.settings.mail.delete',
                                'uses' => UserController::class.'@deleteMail',
                            ],
                        );
                    },
                );

                Route::group(
                    ['prefix' => 'pending_mail'],
                    function () {
                        Route::post(
                            'delete',
                            [
                                'as' => 'user.settings.pending_mail.delete',
                                'uses' => UserController::class.'@deletePendingMail',
                            ],
                        );
                        Route::post(
                            'resend',
                            [
                                'as' => 'user.settings.pending_mail.resend',
                                'uses' => UserController::class.'@resendPendingMail',
                            ],
                        );
                    },
                );

                // addition info action at edit
                Route::group(
                    ['prefix' => 'additions/{field}'],
                    function () {
                        Route::get(
                            '/',
                            [
                                'as' => 'user.settings.additions.show',
                                'uses' => UserController::class.'@showAdditionField',
                            ],
                        );
                        Route::get(
                            '/edit',
                            [
                                'as' => 'user.settings.additions.edit',
                                'uses' => UserController::class.'@editAdditionField',
                            ],
                        );
                        Route::put(
                            '/',
                            [
                                'as' => 'user.settings.additions.update',
                                'uses' => UserController::class.'@updateAdditionField',
                            ],
                        );
                    },
                );

                Route::group(
                    ['prefix' => 'leave'],
                    function () {
                        Route::post(
                            '/',
                            [
                                'as' => 'user.settings.leave',
                                'uses' => UserController::class.'@leave',
                            ],
                        );
                    },
                );
            },
        );
    },
);

/*
 * terms
 * */
Route::get('terms/{id}', [
    'as' => 'terms',
    'uses' => TermsController::class.'@index',
]);

/*
 * settings/user
 * */
Route::settings(
    'user',
    function () {
        Route::group(
            ['middleware' => ['admin']],
            function () {
                // index
                Route::get(
                    '/',
                    [
                        'as' => 'settings.user.index',
                        'uses' => SettingsUserController::class.'@index',
                        'settings_menu' => 'user.list',
                        'permission' => 'user.list',
                    ],
                );

                // create
                Route::get(
                    'create',
                    [
                        'as' => 'settings.user.create',
                        'uses' => SettingsUserController::class.'@create',
                        'settings_menu' => 'user.create',
                    ],
                );

                Route::post(
                    '/',
                    [
                        'as' => 'settings.user.store',
                        'uses' => SettingsUserController::class.'@store',
                    ],
                );

                // mail action at edit
                Route::get(
                    'mail/list',
                    [
                        'as' => 'settings.user.mail.list',
                        'uses' => SettingsUserController::class.'@getMailList',
                    ],
                );
                Route::post(
                    'mail/add',
                    [
                        'as' => 'settings.user.mail.add',
                        'uses' => SettingsUserController::class.'@postAddMail',
                    ],
                );
                Route::post(
                    'mail/delete',
                    [
                        'as' => 'settings.user.mail.delete',
                        'uses' => SettingsUserController::class.'@postDeleteMail',
                    ],
                );
                Route::post(
                    'mail/confirm',
                    [
                        'as' => 'settings.user.mail.confirm',
                        'uses' => SettingsUserController::class.'@postConfirmMail',
                    ],
                );

                // page to delete users
                Route::get(
                    'delete',
                    [
                        'as' => 'settings.user.delete',
                        'uses' => SettingsUserController::class.'@deletePage',
                    ],
                );

                // delete users
                Route::delete(
                    '/',
                    [
                        'as' => 'settings.user.destroy',
                        'uses' => SettingsUserController::class.'@destroy',
                    ],
                );
                Route::get(
                    '{id}/edit',
                    [
                        'as' => 'settings.user.edit',
                        'uses' => SettingsUserController::class.'@edit',
                        'settings_menu' => 'user.edit',
                        'permission' => 'user.edit',

                    ],
                );
                // update user
                Route::put(
                    '{id}',
                    [
                        'as' => 'settings.user.update',
                        'uses' => SettingsUserController::class.'@update',
                    ],
                );
            }
        );

        // setting
        Route::group(
            ['prefix' => 'setting'],
            function () {
                Route::group([
                    'prefix' => 'terms',
                    'settings_menu' => 'setting.terms',
                ], function () {
                    Route::get('create', [
                        'as' => 'settings.user.setting.terms.create',
                        'uses' => SettingsTermsController::class.'@create',
                    ]);
                    Route::post('/', [
                        'as' => 'settings.user.setting.terms.store',
                        'uses' => SettingsTermsController::class.'@store',
                    ]);
                    Route::get('{id}/edit', [
                        'as' => 'settings.user.setting.terms.edit',
                        'uses' => SettingsTermsController::class.'@edit',
                    ]);
                    Route::put('{id}', [
                        'as' => 'settings.user.setting.terms.update',
                        'uses' => SettingsTermsController::class.'@update',
                    ]);
                    Route::delete('/', [
                        'as' => 'settings.user.setting.terms.destroies',
                        'uses' => SettingsTermsController::class.'@destroies',
                    ]);
                    Route::post('enable', [
                        'as' => 'settings.user.setting.terms.enable',
                        'uses' => SettingsTermsController::class.'@enable',
                    ]);

                    Route::get('/', [
                        'as' => 'settings.user.setting.terms.index',
                        'uses' => SettingsTermsController::class.'@index',
                    ]);
                });

                // TODO 컨트롤러 역할 정리 필요
                Route::get('skin', [
                    'as' => 'settings.user.setting.skin',
                    'uses' => SettingController::class.'@editSkin',
                    'settings_menu' => 'theme.globalSkin',
                ]);
                Route::get('togglemenu', [
                    'as' => 'settings.user.setting.menu',
                    'uses' => SettingController::class.'@editToggleMenu',
                    'settings_menu' => 'user.menu',
                ]);
            },
        );

        Route::get('search/{keyword?}', [
            'as' => 'settings.user.search',
            'uses' => SettingsUserController::class.'@search',
        ]);
    },
);

/*
 * user group
 * */
Route::settings(
    'group',
    function () {
        Route::get(
            'searchGroup/{keyword?}',
            [
                'as' => 'manage.group.search',
                'uses' => GroupController::class.'@search',
            ],
        );

        // list
        Route::get(
            '/',
            [
                'as' => 'manage.group.index',
                'uses' => GroupController::class.'@index',
                'settings_menu' => ['user.group'],
            ],
        );

        // create
        Route::get(
            'create',
            [
                'as' => 'manage.group.create',
                'uses' => GroupController::class.'@create',
                'settings_menu' => ['user.group.create'],
            ],
        );
        Route::post(
            'create',
            [
                'as' => 'manage.group.store',
                'uses' => GroupController::class.'@store',
            ],
        );

        // edit
        Route::get(
            '{id}/edit',
            [
                'as' => 'manage.group.edit',
                'uses' => GroupController::class.'@edit',
                'settings_menu' => ['user.group.edit'],
            ],
        )->where('id', '[0-9a-z\-]+');
        Route::post(
            '{id}/edit',
            [
                'as' => 'manage.group.update',
                'uses' => GroupController::class.'@update',
            ],
        )
            ->where('id', '[0-9a-z\-]+');

        Route::post(
            'update/join',
            [
                'as' => 'manage.group.update.join',
                'uses' => GroupController::class.'@updateJoinGroup',
            ],
        )
            ->where('id', '[0-9a-z\-]+');

        // delete
        Route::delete(
            'destroy',
            [
                'as' => 'manage.group.destroy',
                'uses' => GroupController::class.'@destroy',
            ],
        );
    },
);

/* setting */
Route::settings('setting', function () {
    Route::get('/', [
        'as' => 'settings.setting.edit',
        'uses' => SettingsController::class.'@editSetting',
        'settings_menu' => ['setting.default'],
    ]);
    Route::post(
        'store',
        [
            'as' => 'settings.setting.update',
            'uses' => SettingsController::class.'@updateSetting',
        ],
    );

    Route::get('permissions', [
        'as' => 'settings.setting.permissions',
        'uses' => SettingsController::class.'@editPermissions',
        'settings_menu' => ['setting.permission'],
    ]);

    Route::post('permissions/{permissionId}', [
        'as' => 'settings.setting.update.permission',
        'uses' => SettingsController::class.'@updatePermission',
    ]);

    Route::get('logs', [
        'as' => 'settings.setting.log.index',
        'uses' => SettingsController::class.'@indexLog',
        'settings_menu' => 'setting.admin-log',
        'middleware' => 'admin',
    ]);

    Route::get('saveLog', [
        'as' => 'settings.setting.log.save',
        'uses' => SettingsController::class.'@saveLog',
        'middleware' => 'admin',
    ]);

    Route::get('logs/{id}', [
        'as' => 'settings.setting.log.show',
        'uses' => SettingsController::class.'@showLog',
        'middleware' => 'admin',
    ]);

    Route::get('cache/clear', [
        'as' => 'settings.setting.cache.clear',
        'uses' => SettingsController::class.'@cacheClear',
        'middleware' => 'admin',
    ]);

    Route::get('/admin', [
        'as' => 'settings.auth.admin',
        'uses' => SettingsController::class.'@getAdminAuth',
    ]);

    Route::post('/admin', [
        'as' => 'settings.auth.admin.store',
        'uses' => SettingsController::class.'@postAdminAuth',
    ]);

    // TOGETHER 호환성 문제로 유지
    // @deprecated
    Route::get('theme', [
        'as' => 'settings.setting.theme',
        'uses' => ThemeSettingsController::class.'@editSetting',
        'settings_menu' => 'theme.setting',
    ]);
});

Route::settings(
    'menu',
    function () {
        Route::get(
            '/',
            [
                'as' => 'settings.menu.index',
                'uses' => MenuController::class.'@index',
                'settings_menu' => ['sitemap.default'],
            ],
        );

        // ajax 로 move Item
        Route::put(
            'moveItem',
            [
                'as' => 'settings.menu.move.item',
                'uses' => MenuController::class.'@moveItem',
            ],
        );

        // ajax 로 home 으로 지정
        Route::put(
            'setHome',
            [
                'as' => 'settings.menu.setHome.item',
                'uses' => MenuController::class.'@setHome',
            ],
        );

        Route::get(
            'menus',
            [
                'as' => 'settings.menu.create.menu',
                'uses' => MenuController::class.'@create',
            ],
        );
        Route::post(
            'menus',
            [
                'as' => 'settings.menu.store.menu',
                'uses' => MenuController::class.'@store',
            ],
        );

        Route::get(
            'menus/{menuId}',
            [
                'as' => 'settings.menu.edit.menu',
                'uses' => MenuController::class.'@edit',
            ],
        );
        Route::put(
            'menus/{menuId}',
            [
                'as' => 'settings.menu.update.menu',
                'uses' => MenuController::class.'@update',
            ],
        );

        Route::get(
            'menus/{menuId}/permit',
            [
                'as' => 'settings.menu.permit.menu',
                'uses' => MenuController::class.'@permit',
            ],
        );
        Route::delete(
            'menus/{menuId}',
            [
                'as' => 'settings.menu.delete.menu',
                'uses' => MenuController::class.'@destroy',
            ],
        );

        Route::get(
            'menus/{menuId}/permission',
            [
                'as' => 'settings.menu.edit.permission.menu',
                'uses' => MenuController::class.'@editMenuPermission',
            ],
        );
        Route::put(
            'menus/{menuId}/permission',
            [
                'as' => 'settings.menu.update.permission.menu',
                'uses' => MenuController::class.'@updateMenuPermission',
            ],
        );

        Route::get(
            'menus/{menuId}/types',
            [
                'as' => 'settings.menu.select.types',
                'uses' => MenuController::class.'@selectType',
            ],
        );
        Route::get(
            'menus/{menuId}/items',
            [
                'as' => 'settings.menu.create.item',
                'uses' => MenuController::class.'@createItem',
            ],
        );
        Route::post(
            'menus/{menuId}/items',
            [
                'as' => 'settings.menu.store.item',
                'uses' => MenuController::class.'@storeItem',
            ],
        );
        Route::get(
            'menus/{menuId}/items/{itemId}',
            [
                'as' => 'settings.menu.edit.item',
                'uses' => MenuController::class.'@editItem',
            ],
        );
        Route::put(
            'menus/{menuId}/items/{itemId}',
            [
                'as' => 'settings.menu.update.item',
                'uses' => MenuController::class.'@updateItem',
            ],
        );

        Route::get(
            'menus/{menuId}/items/{itemId}/permit',
            [
                'as' => 'settings.menu.permit.item',
                'uses' => MenuController::class.'@permitItem',
            ],
        );
        Route::delete(
            'menus/{menuId}/items/{itemId}',
            [
                'as' => 'settings.menu.delete.item',
                'uses' => MenuController::class.'@destroyItem',
            ],
        );

        Route::get(
            'menus/{menuId}/items/{itemId}/permission',
            [
                'as' => 'settings.menu.edit.permission.item',
                'uses' => MenuController::class.'@editItemPermission',
            ],
        );
        Route::put(
            'menus/{menuId}/items/{itemId}/permission',
            [
                'as' => 'settings.menu.update.permission.item',
                'uses' => MenuController::class.'@updateItemPermission',
            ],
        );
    },
);

/* theme */
Route::settings(
    'theme',
    function () {
        Route::get('installed', [
            'as' => 'settings.theme.installed',
            'uses' => ThemeSettingsController::class.'@installed',
            'settings_menu' => 'theme.installed',
        ]);

        Route::get('install', [
            'as' => 'settings.theme.install',
            'uses' => ThemeSettingsController::class.'@install',
            'settings_menu' => 'theme.install',
        ]);

        Route::get('setting', [
            'as' => 'settings.edit.theme',
            'uses' => ThemeSettingsController::class.'@editSetting',
            'settings_menu' => 'theme.setting',
        ]);
        Route::post(
            'setting',
            [
                'as' => 'settings.update.theme',
                'uses' => ThemeSettingsController::class.'@updateSetting',
            ],
        );

        Route::group(
            ['prefix' => 'config'],
            function () {
                Route::get(
                    '/',
                    [
                        'as' => 'settings.theme.config',
                        'uses' => ThemeSettingsController::class.'@editConfig',
                    ],
                );
                Route::put(
                    '/',
                    [
                        'as' => 'settings.theme.config.update',
                        'uses' => ThemeSettingsController::class.'@updateConfig',
                    ],
                );
                Route::delete(
                    '/',
                    [
                        'as' => 'settings.theme.config.destroy',
                        'uses' => ThemeSettingsController::class.'@deleteConfig',
                    ],
                );
                Route::post(
                    '/',
                    [
                        'as' => 'settings.theme.config.store',
                        'uses' => ThemeSettingsController::class.'@createConfig',
                    ],
                );
            }
        );

        Route::get(
            'set_preview',
            [
                'as' => 'settings.theme.set_preview',
                'uses' => ThemeSettingsController::class.'@setStartPreview',
            ],
        );
        Route::get(
            'stop_preview',
            [
                'as' => 'settings.theme.stop_preview',
                'uses' => ThemeSettingsController::class.'@setStopPreview',
            ],
        );

        Route::group(
            ['middleware' => ['admin']],
            function () {
                Route::get(
                    'edit',
                    [
                        'as' => 'settings.theme.edit',
                        'uses' => ThemeSettingsController::class.'@edit',
                        'settings_menu' => 'theme.editor',
                    ],
                );
                Route::post(
                    'edit',
                    [
                        'as' => 'settings.theme.update',
                        'uses' => ThemeSettingsController::class.'@update',
                    ],
                );
            },
        );
    },
);

Route::settings('extension', function () {
    Route::get('/installed', [
        'as' => 'settings.extension.installed',
        'uses' => ExtensionSettingsController::class.'@installed',
        'settings_menu' => 'extension.installed',
    ]);

    Route::get('/install', [
        'as' => 'settings.extension.install',
        'uses' => ExtensionSettingsController::class.'@install',
        'settings_menu' => 'extension.install',
    ]);
});

/* update */
Route::settings('update', function () {
    Route::get('/', [
        'as' => 'settings.coreupdate.show',
        'uses' => UpdateController::class.'@show',
        'settings_menu' => 'dashboard.updates',
    ]);
    Route::put('/', [
        'as' => 'settings.coreupdate.update',
        'uses' => UpdateController::class.'@update',
    ]);
});

Route::settings('operation', function () {
    Route::get('/', [
        'as' => 'settings.operation.index',
        'uses' => UpdateController::class.'@showOperation',
        'settings_menu' => 'dashboard.operation',
    ]);

    Route::get('progress', [
        'as' => 'settings.operation.progress',
        'uses' => UpdateController::class.'@progress',
    ]);

    Route::post('recover', [
        'as' => 'settings.operation.recover',
        'uses' => UpdateController::class.'@recoverOperation',
    ]);
});

/* plugin */
Route::settings(
    'plugins',
    function () {
        Route::group(['permission' => 'plugin'], function () {
            Route::get('/', [
                'as' => 'settings.plugins',
                'uses' => PluginController::class.'@index',
            ]);
            Route::get('installed', [
                'as' => 'settings.plugins.installed',
                'uses' => PluginController::class.'@index',
            ]);

            Route::group(['prefix' => 'manage'], function () {
                Route::get('delete', [
                    'as' => 'settings.plugins.manage.delete',
                    'uses' => PluginManageController::class.'@getDelete',
                ]);

                Route::post('delete', [
                    'as' => 'settings.plugins.manage.destroy',
                    'uses' => PluginManageController::class.'@delete',
                ]);

                Route::post('update', [
                    'as' => 'settings.plugins.manage.update',
                    'uses' => PluginManageController::class.'@download',
                ]);

                Route::get('activate', [
                    'as' => 'settings.plugins.manage.activate',
                    'uses' => PluginManageController::class.'@getActivate',
                ]);

                Route::post('activate', [
                    'as' => 'settings.plugins.manage.activate.store',
                    'uses' => PluginManageController::class.'@activate',
                ]);

                Route::get('deactivate', [
                    'as' => 'settings.plugins.manage.deactivate',
                    'uses' => PluginManageController::class.'@getDeactivate',
                ]);

                Route::post('deactivate', [
                    'as' => 'settings.plugins.manage.deactivate.store',
                    'uses' => PluginManageController::class.'@deactivate',
                ]);

                Route::get('upload', [
                    'as' => 'settings.plugins.manage.upload',
                    'uses' => PluginManageController::class.'@getUpload',
                ]);
                Route::post('upload', [
                    'as' => 'settings.plugins.manage.upload.store',
                    'uses' => PluginManageController::class.'@postUpload',
                ]);

                Route::group(
                    ['prefix' => 'make'],
                    function () {
                        Route::get('plugin', [
                            'as' => 'settings.plugins.manage.make.plugin',
                            'uses' => PluginManageController::class.'@getMakePlugin',
                        ]);
                        Route::post('plugin', [
                            'as' => 'settings.plugins.manage.make.plugin.store',
                            'uses' => PluginManageController::class.'@makePlugin',
                        ]);
                        Route::get('theme', [
                            'as' => 'settings.plugins.manage.make.theme',
                            'uses' => PluginManageController::class.'@getMakeTheme',
                        ]);
                        Route::post('theme', [
                            'as' => 'settings.plugins.manage.make.theme.store',
                            'uses' => PluginManageController::class.'@makeTheme',
                        ]);
                        Route::get('skin', [
                            'as' => 'settings.plugins.manage.make.skin',
                            'uses' => PluginManageController::class.'@getMakeSkin',
                        ]);
                        Route::post('skin', [
                            'as' => 'settings.plugins.manage.make.skin.store',
                            'uses' => PluginManageController::class.'@makeSkin',
                        ]);
                    }
                );
            });

            // 기존 플러그인 설치 화면과 검색 API의 URL을 유지한다.
            Route::group(
                ['prefix' => 'install'],
                function () {
                    Route::get(
                        'items',
                        [
                            'as' => 'settings.plugins.install.items',
                            'uses' => PluginInstallController::class.'@items',
                        ],
                    );
                    Route::get(
                        '/',
                        [
                            'as' => 'settings.plugins.install.index',
                            'uses' => PluginInstallController::class.'@index',
                        ],
                    );
                    Route::post(
                        '/',
                        [
                            'as' => 'settings.plugins.install',
                            'uses' => PluginController::class.'@install',
                        ],
                    );
                }
            );

            Route::group(
                ['prefix' => '{pluginId}'],
                function () {
                    Route::get('/', [
                        'as' => 'settings.plugins.show',
                        'uses' => PluginManageController::class.'@show',
                    ]);
                    Route::get(
                        'detail',
                        [
                            'as' => 'settings.plugins.detail',
                            'uses' => PluginManageController::class.'@getDetailPopup',
                        ],
                    );
                    Route::put('activate', [
                        'as' => 'settings.plugins.activate',
                        'uses' => PluginManageController::class.'@putActivatePlugin',
                    ]);
                    Route::put('deactivate', [
                        'as' => 'settings.plugins.deactivate',
                        'uses' => PluginManageController::class.'@putDeactivatePlugin',
                    ]);
                    Route::put('update', [
                        'as' => 'settings.plugins.update',
                        'uses' => PluginManageController::class.'@putUpdatePlugin',
                    ]);
                    Route::put('renew', [
                        'as' => 'settings.plugins.renew',
                        'uses' => PluginManageController::class.'@renewPlugin',
                    ]);
                }
            );
        });
    },
);

Route::settings('category', function () {
    // 전체 카테고리
    Route::get('/', [
        'as' => 'manage.category.index',
        'uses' => CategoryController::class.'@index',
        'settings_menu' => 'contents.category',
    ]);

    // 이하 신규
    Route::group([
        'prefix' => '{id?}',
        'where' => ['id' => '[0-9]+'],
    ], function () {
        Route::get('/', [
            'as' => 'manage.category.show',
            'uses' => CategoryController::class.'@show',
        ]);
        Route::post('item/store', [
            'as' => 'manage.category.edit.item.store',
            'uses' => CategoryController::class.'@storeItem',
        ]);
        Route::post('item/update', [
            'as' => 'manage.category.edit.item.update',
            'uses' => CategoryController::class.'@updateItem',
        ]);
        Route::post('item/destroy/{force?}', [
            'as' => 'manage.category.edit.item.destroy',
            'uses' => CategoryController::class.'@destroyItem',
        ]);
        Route::post('item/move', [
            'as' => 'manage.category.edit.item.move',
            'uses' => CategoryController::class.'@moveItem',
        ]);
        Route::get('item/children', [
            'as' => 'manage.category.edit.item.children',
            'uses' => CategoryController::class.'@children',
        ]);
    });
});

Route::group(['prefix' => 'tag'], function () {
    Route::get(
        'autoComplete',
        [
            'as' => 'tag.autoComplete',
            'uses' => TagController::class.'@autoComplete',
        ],
    );
});

Route::get('file/{id}', [
    'as' => 'file.path',
    'uses' => StorageController::class.'@file',
])->where(
    'id',
    '[0-9a-z\-]+',
);

Route::settings('mediaLibrary', function () {
    Route::get('/', [
        'as' => 'settings.mediaLibrary.index',
        'uses' => MediaLibrarySettingsController::class.'@index',
        'settings_menu' => 'setting.media_library',
    ]);

    Route::post('/fileSetting', [
        'as' => 'settings.mediaLibrary.storeFileSetting',
        'uses' => MediaLibrarySettingsController::class.'@storeFileSetting',
    ]);

    Route::post('/containerSetting', [
        'as' => 'settings.mediaLibrary.storeContainerSetting',
        'uses' => MediaLibrarySettingsController::class.'@storeContainerSetting',
    ]);

    Route::get('/contents', [
        'as' => 'settings.mediaLibrary.contents',
        'uses' => MediaLibrarySettingsController::class.'@contents',
        'settings_menu' => 'contents.media_library',
    ]);
});

Route::group([
    'prefix' => 'media_library',
    'middleware' => 'auth',
], function () {
    Route::get('/', [
        'as' => 'media_library.index',
        'uses' => MediaLibraryController::class.'@index',
    ]);
    Route::delete('/', [
        'as' => 'media_library.drop',
        'uses' => MediaLibraryController::class.'@drop',
    ]);

    Route::group(
        ['prefix' => 'folder'],
        function () {
            Route::get('/{folder_id}', [
                'as' => 'media_library.get_folder',
                'uses' => MediaLibraryController::class.'@getFolder',
            ]);
            Route::post('/', [
                'as' => 'media_library.store_folder',
                'uses' => MediaLibraryController::class.'@createFolder',
            ]);
            Route::put('/{folder_id}', [
                'as' => 'media_library.update_folder',
                'uses' => MediaLibraryController::class.'@updateFolder',
            ]);
            Route::post('/{folder_id}/move', [
                'as' => 'media_library.move_folder',
                'uses' => MediaLibraryController::class.'@moveFolder',
            ]);
        }
    );

    Route::group(
        ['prefix' => 'file'],
        function () {
            Route::get('/{mediaLibraryFileId}', [
                'as' => 'media_library.get_file',
                'uses' => MediaLibraryController::class.'@getFile',
            ]);
            Route::put('/{mediaLibraryFileId}', [
                'as' => 'media_library.update_file',
                'uses' => MediaLibraryController::class.'@updateFile',
            ]);
            Route::post('/{mediaLibraryFileId}/modify', [
                'as' => 'media_library.modify_file',
                'uses' => MediaLibraryController::class.'@modifyFile',
            ]);
            Route::post('/', [
                'as' => 'media_library.upload',
                'uses' => MediaLibraryController::class.'@upload',
            ]);
            Route::post('/move', [
                'as' => 'media_library.move_file',
                'uses' => MediaLibraryController::class.'@moveFile',
            ]);
            Route::get('/{mediaLibraryFileId?}/download', [
                'as' => 'media_library.download_file',
                'uses' => MediaLibraryController::class.'@download',
            ]);
        }
    );
});

Route::settings('dynamicField', function () {
    Route::get(
        '/',
        [
            'as' => 'manage.dynamicField.index',
            'uses' => DynamicFieldController::class.'@index',
        ],
    );
    Route::get(
        'getSkinOption',
        [
            'as' => 'manage.dynamicField.getSkinOption',
            'uses' => DynamicFieldController::class.'@getSkinOption',
        ],
    );
    Route::get(
        'getAdditionalConfigure',
        [
            'as' => 'manage.dynamicField.getAdditionalConfigure',
            'uses' => DynamicFieldController::class.'@getAdditionalConfigure',
        ],
    );
    Route::post(
        'store',
        [
            'as' => 'manage.dynamicField.store',
            'uses' => DynamicFieldController::class.'@store',
        ],
    );
    Route::get(
        'getEditInfo',
        [
            'as' => 'manage.dynamicField.getEditInfo',
            'uses' => DynamicFieldController::class.'@getEditInfo',
        ],
    );
    Route::post(
        'update',
        [
            'as' => 'manage.dynamicField.update',
            'uses' => DynamicFieldController::class.'@update',
        ],
    );
    Route::post(
        'destroy',
        [
            'as' => 'manage.dynamicField.destroy',
            'uses' => DynamicFieldController::class.'@destroy',
        ],
    );
});

Route::group(['prefix' => 'fieldType'], function () {
    Route::post(
        '/storeCategory',
        [
            'as' => 'fieldType.storeCategory',
            'uses' => FieldTypeController::class.'@storeCategory',
        ],
    );
});

Route::group(['prefix' => 'draft'], function () {
    Route::get('/', [
        'as' => 'draft.index',
        'uses' => DraftController::class.'@index',
    ]);
    Route::post('store', [
        'as' => 'draft.store',
        'uses' => DraftController::class.'@store',
    ]);
    Route::post('update/{draftId}', [
        'as' => 'draft.update',
        'uses' => DraftController::class.'@update',
    ])
        ->where('draftId', '[0-9a-z\-]+');
    Route::post(
        'destroy/{draftId}',
        [
            'as' => 'draft.destroy',
            'uses' => DraftController::class.'@destroy',
        ],
    )
        ->where('draftId', '[0-9a-z\-]+');

    Route::post('setAuto', [
        'as' => 'draft.setAuto',
        'uses' => DraftController::class.'@setAuto',
    ]);

    Route::post(
        'destroyAuto',
        [
            'as' => 'draft.destroyAuto',
            'uses' => DraftController::class.'@destroyAuto',
        ],
    );
});

Route::settings('widget', function () {
    Route::get('list', [
        'as' => 'settings.widget.list',
        'uses' => WidgetController::class.'@index',
    ]);
    Route::get('skin', [
        'as' => 'settings.widget.skin',
        'uses' => WidgetController::class.'@skin',
    ]);
    Route::get('form', [
        'as' => 'settings.widget.form',
        'uses' => WidgetController::class.'@form',
    ]);
    Route::post('setup', [
        'as' => 'settings.widget.setup',
        'uses' => WidgetController::class.'@setup',
    ]);

    Route::get('render', [
        'as' => 'settings.widget.render',
        'uses' => WidgetController::class.'@render',
    ]);
    Route::post(
        'generate',
        [
            'as' => 'settings.widget.generate',
            'uses' => WidgetController::class.'@generate',
        ],
    );
});

/* deprecated */
Route::fixed('toggleMenu', function () {
    Route::get('/', [
        'as' => 'fixed.toggleMenu',
        'uses' => ToggleMenuController::class.'@get',
    ]);
});

Route::get('toggleMenu', [
    'as' => 'toggleMenu',
    'uses' => ToggleMenuController::class.'@get',
]);
Route::get('toggleMenuPage', [
    'as' => 'toggleMenuPage',
    'uses' => ToggleMenuController::class.'@getPage',
]);

Route::settings('toggleMenu', function () {
    Route::post(
        'setting',
        [
            'as' => 'manage.toggleMenu.setting',
            'uses' => ToggleMenuController::class.'@postSetting',
        ],
    );
});

Route::settings('trash', function () {
    Route::get('/', [
        'as' => 'manage.trash.index',
        'uses' => TrashController::class.'@index',
    ]);
    Route::post('/clean', [
        'as' => 'manage.trash.clean',
        'uses' => TrashController::class.'@clean',
    ]);
});

/* skin */
Route::settings(
    'skin',
    function () {
        Route::get(
            '/section',
            [
                'as' => 'settings.skin.section.setting',
                'uses' => SkinController::class.'@getSetting',
            ],
        );
        Route::post(
            '/section',
            [
                'as' => 'settings.skin.section.update',
                'uses' => SkinController::class.'@postSetting',
            ],
        );
        Route::put(
            '/assign',
            [
                'as' => 'settings.skin.section.assign',
                'uses' => SkinController::class.'@putAssign',
            ],
        );
    },
);

Route::settings('editor', function () {
    Route::group([
        'prefix' => 'global',
        'settings_menu' => 'setting.editor',
    ], function () {
        Route::get(
            'detail',
            [
                'as' => 'settings.editor.global.detail',
                'uses' => EditorController::class.'@getGlobalDetailSetting',
            ],
        );
        Route::post(
            'detail',
            [
                'as' => 'settings.editor.global.detail.update',
                'uses' => EditorController::class.'@postGlobalDetailSetting',
            ],
        );
        Route::get(
            'perm',
            [
                'as' => 'settings.editor.global.perm',
                'uses' => EditorController::class.'@getGlobalPermSetting',
            ],
        );
        Route::post(
            'perm',
            [
                'as' => 'settings.editor.global.perm.update',
                'uses' => EditorController::class.'@postGlobalPermSetting',
            ],
        );
        Route::get(
            'tool',
            [
                'as' => 'settings.editor.global.tool',
                'uses' => EditorController::class.'@getGlobalToolSetting',
            ],
        );
        Route::post(
            'tool',
            [
                'as' => 'settings.editor.global.tool.update',
                'uses' => EditorController::class.'@postGlobalToolSetting',
            ],
        );

        Route::get(
            '/',
            [
                'as' => 'settings.editor.global.redirect',
                'uses' => EditorController::class.'@redirectGlobalSetting',
            ],
        );
    });

    Route::group(
        ['prefix' => 'setting'],
        function () {
            Route::post(
                '{instanceId}',
                [
                    'as' => 'settings.editor.setting',
                    'uses' => EditorController::class.'@setting',
                ],
            );
            Route::get(
                '{instanceId}/detail',
                [
                    'as' => 'settings.editor.setting.detail',
                    'uses' => EditorController::class.'@getDetailSetting',
                ],
            );
            Route::post(
                '{instanceId}/detail',
                [
                    'as' => 'settings.editor.setting.detail.update',
                    'uses' => EditorController::class.'@postDetailSetting',
                ],
            );

            Route::get(
                '{instanceId}/perm',
                [
                    'as' => 'settings.editor.setting.perm',
                    'uses' => EditorController::class.'@getPermSetting',
                ],
            );
            Route::post(
                '{instanceId}/perm',
                [
                    'as' => 'settings.editor.setting.perm.update',
                    'uses' => EditorController::class.'@postPermSetting',
                ],
            );

            Route::get(
                '{instanceId}/tool',
                [
                    'as' => 'settings.editor.setting.tool',
                    'uses' => EditorController::class.'@getToolSetting',
                ],
            );
            Route::post(
                '{instanceId}/tool',
                [
                    'as' => 'settings.editor.setting.tool.update',
                    'uses' => EditorController::class.'@postToolSetting',
                ],
            );
        }
    );
});

Route::group(['prefix' => 'editor'], function () {
    Route::post(
        'file/{instanceId}/upload',
        [
            'as' => 'editor.file.upload',
            'uses' => EditorController::class.'@fileUpload',
        ],
    );
    Route::get(
        'file/{instanceId}/source/{id?}',
        [
            'as' => 'editor.file.source',
            'uses' => EditorController::class.'@fileSource',
        ],
    );
    Route::get(
        'file/{instanceId}/download/{id?}',
        [
            'as' => 'editor.file.download',
            'uses' => EditorController::class.'@fileDownload',
        ],
    );
    Route::post(
        'file/{instanceId}/destroy/{id?}',
        [
            'as' => 'editor.file.destroy',
            'uses' => EditorController::class.'@fileDestroy',
        ],
    );
    Route::get('hashTag', [
        'as' => 'editor.hashTag',
        'uses' => EditorController::class.'@hashTag',
    ]);
    Route::get('mention', [
        'as' => 'editor.mention',
        'uses' => EditorController::class.'@mention',
    ]);
});

Route::group([
    'prefix' => 'widgetbox',
    'middleware' => 'auth',
], function () {
    Route::get('create', [
        'as' => 'widgetbox.create',
        'uses' => WidgetBoxController::class.'@create',
    ]);
    Route::post('/', [
        'as' => 'widgetbox.store',
        'uses' => WidgetBoxController::class.'@store',
    ]);

    Route::get('{id}/edit', [
        'as' => 'widgetbox.edit',
        'uses' => WidgetBoxController::class.'@edit',
    ]);
    Route::put('{id}', [
        'as' => 'widgetbox.update',
        'uses' => WidgetBoxController::class.'@update',
    ]);

    Route::post(
        '{id}/preview',
        [
            'as' => 'widgetbox.preview',
            'uses' => WidgetBoxController::class.'@preview',
        ],
    );
    Route::get('{id}/code', [
        'as' => 'widgetbox.code',
        'uses' => WidgetBoxController::class.'@code',
    ]);

    Route::get(
        '{id}/histories',
        [
            'as' => 'widgetbox.histories',
            'uses' => WidgetBoxHistoryController::class.'@index',
        ],
    );

    Route::get(
        '/histories/{historyId}/code',
        [
            'as' => 'widgetbox.histories.code',
            'uses' => WidgetBoxHistoryController::class.'@code',
        ],
    );

    Route::post(
        '{id}/permission',
        [
            'as' => 'widgetbox.permission',
            'uses' => WidgetBoxController::class.'@storePermission',
        ],
    );
});

Route::group(['prefix' => 'spotlights'], function () {
    Route::get('/', [
        'as' => 'spotlights.api.index',
        'uses' => SpotlightController::class.'@index',
    ]);
    Route::get('/{id}', [
        'as' => 'spotlights.api.show',
        'uses' => SpotlightController::class.'@show',
    ]);
});

Route::settings('register', function () {
    Route::get('/', [
        'as' => 'settings.register.getSetting',
        'uses' => RegisterSettingsController::class.'@editSetting',
        'settings_menu' => 'setting.register',
    ]);
    Route::post('/', [
        'as' => 'settings.register.postSetting',
        'uses' => RegisterSettingsController::class.'@updateSetting',
    ]);
});
