<?php

/**
 * web.php
 *
 * PHP version 7
 *
 * @category    Routes
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */

use App\Http\Controllers;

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
            'uses' => Controllers\CategoryItemController::class.'@getChildren',
        ]);
    });
});

Route::settings(
    '/',
    function () {
        Route::get('/', [
            'as' => 'settings',
            'uses' => Controllers\DashboardController::class.'@redirect',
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
                'uses' => Controllers\DashboardController::class.'@index',
                'settings_menu' => ['dashboard.home'],
            ],
        );
    },
);

Route::settings('lang', function () {
    Route::put('save', [
        'as' => 'settings.lang.save',
        'uses' => Controllers\LangController::class.'@save',
    ]);
    Route::get('/', [
        'as' => 'settings.lang.index',
        'uses' => Controllers\LangController::class.'@index',
        'settings_menu' => ['setting.lang'],
    ]);

    Route::get('import', [
        'as' => 'settings.lang.import',
        'uses' => Controllers\LangController::class.'@getImport',
    ]);
    Route::post(
        'import',
        [
            'as' => 'settings.lang.import.store',
            'uses' => Controllers\LangController::class.'@import',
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
                'uses' => Controllers\LangController::class.'@getLinesMany',
            ],
        );
        Route::get(
            'lines/{key?}',
            [
                'as' => 'lang.lines.key',
                'uses' => Controllers\LangController::class.'@getLinesWithKey',
            ],
        );
        Route::get(
            'search/{locale}',
            [
                'as' => 'lang.search',
                'uses' => Controllers\LangController::class.'@searchKeyword',
            ],
        );
    },
);

/* user */

/*
 * user/auth
 * */
Route::group(
    ['prefix' => 'auth'],
    function () {
        // login
        Route::get('login', [
            'as' => 'login',
            'uses' => Controllers\Auth\AuthController::class.'@getLogin',
        ]);
        Route::post('login', [
            'as' => 'login.store',
            'uses' => Controllers\Auth\AuthController::class.'@postLogin',
        ]);

        // register
        Route::get(
            'register',
            [
                'as' => 'auth.register',
                'uses' => Controllers\Auth\RegisterController::class.'@getRegister',
            ],
        ); // for select method to confirm user
        Route::post(
            'term_agree',
            [
                'as' => 'auth.register.term_agree',
                'uses' => Controllers\Auth\RegisterController::class.'@postTermAgree',
            ],
        );

        // deprecated 회원 가입 전 이메일 인증 기능 삭제됨
        Route::post(
            'register/confirm',
            [
                'as' => 'auth.register.confirm',
                'uses' => Controllers\Auth\RegisterController::class.'@postRegisterConfirm',
            ],
        ); // 인증 이메일 입력, 인증 코드 입력

        // Route::get('register/create', ['as' => 'auth.register.create', 'uses' => Controllers\Auth\RegisterController::class . '@getRegisterForm']); // for create form
        Route::post(
            'register',
            [
                'as' => 'auth.register.store',
                'uses' => Controllers\Auth\RegisterController::class.'@postRegister',
            ],
        ); // for store

        // pending_email approve
        Route::post(
            'send_approve_email',
            [
                'as' => 'auth.send_approve_email',
                'uses' => Controllers\Auth\RegisterController::class.'@getSendApproveEmail',
            ],
        );
        Route::get(
            'approve_email',
            [
                'as' => 'auth.approve_email',
                'uses' => Controllers\Auth\RegisterController::class.'@postApproveEmail',
            ],
        );

        Route::get(
            'register/add',
            [
                'as' => 'auth.register.add',
                'uses' => Controllers\Auth\RegisterController::class.'@getRegisterAddInfo',
            ],
        );
        Route::post(
            'register/add',
            [
                'as' => 'auth.register.add.store',
                'uses' => Controllers\Auth\RegisterController::class.'@postRegisterAddInfo',
            ],
        );

        Route::post(
            'register/check/email',
            [
                'as' => 'auth.register.check.email',
                'uses' => Controllers\Auth\RegisterController::class.'@validateEmail',
            ],
        );
        Route::post(
            'register/check/name',
            [
                'as' => 'auth.register.check.name',
                'uses' => Controllers\Auth\RegisterController::class.'@validateDisplayName',
            ],
        );
        Route::post(
            'register/check/login_id',
            [
                'as' => 'auth.register.check.login_id',
                'uses' => Controllers\Auth\RegisterController::class.'@validateLoginId',
            ],
        );

        // email confirm
        Route::get(
            'confirm',
            [
                'as' => 'auth.confirm',
                'uses' => Controllers\Auth\AuthController::class.'@getConfirm',
            ],
        ); // confirm email

        // logout
        Route::get('logout', [
            'as' => 'logout',
            'uses' => Controllers\Auth\AuthController::class.'@getLogout',
        ]);

        // password reset request
        Route::get('reset', [
            'as' => 'auth.reset',
            'uses' => Controllers\Auth\PasswordController::class.'@getReset',
        ]);
        Route::post(
            'reset',
            [
                'as' => 'auth.reset.store',
                'uses' => Controllers\Auth\PasswordController::class.'@postReset',
            ],
        );

        // password reset
        Route::get(
            'password',
            [
                'as' => 'auth.password',
                'uses' => Controllers\Auth\PasswordController::class.'@getPassword',
            ],
        );
        Route::post(
            'password',
            [
                'as' => 'auth.password.update',
                'uses' => Controllers\Auth\PasswordController::class.'@postPassword',
            ],
        );

        // terms
        Route::get('terms/{id}', [
            'as' => 'auth.terms',
            'uses' => Controllers\Auth\AuthController::class.'@terms',
        ]);

        // admin auth
        Route::get('admin', [
            'as' => 'auth.admin',
            'uses' => Controllers\Auth\AuthController::class.'@getAdminAuth',
        ]);
        Route::post(
            'admin',
            [
                'as' => 'auth.admin.store',
                'uses' => Controllers\Auth\AuthController::class.'@postAdminAuth',
            ],
        );

        // pending user
        Route::get(
            '/pending_admin',
            [
                'as' => 'auth.pending_admin',
                'uses' => Controllers\Auth\AuthController::class.'@pendingAdmin',
            ],
        );
        Route::get(
            '/pending_email',
            [
                'as' => 'auth.pending_email',
                'uses' => Controllers\Auth\AuthController::class.'@pendingEmail',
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
            'uses' => Controllers\User\ProfileController::class.'@index',
        ]);
        Route::post(
            '/',
            [
                'as' => 'user.profile.update',
                'uses' => Controllers\User\ProfileController::class.'@update',
                'middleware' => 'auth',
            ],
        );
    },
);

/*
 * user settings
 * */
Route::group(
    ['prefix' => 'user'],
    function () {

        Route::get('/{section?}', [
            'as' => 'user.settings',
            'uses' => Controllers\User\UserController::class.'@show',
        ]);

        // settings secton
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
                                'uses' => Controllers\User\UserController::class.'@updateDisplayName',
                            ],
                        );

                        // check name exists
                        Route::post(
                            'check',
                            [
                                'as' => 'user.settings.name.check',
                                'uses' => Controllers\User\UserController::class.'@validateDisplayName',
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
                                'uses' => Controllers\User\UserController::class.'@updatePassword',
                            ],
                        );
                        // check password is valid
                        Route::post(
                            'check',
                            [
                                'as' => 'user.settings.password.check',
                                'uses' => Controllers\User\UserController::class.'@validatePassword',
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
                                'uses' => Controllers\User\UserController::class.'@getMailList',
                            ],
                        );
                        Route::post(
                            'add',
                            [
                                'as' => 'user.settings.mail.add',
                                'uses' => Controllers\User\UserController::class.'@addMail',
                            ],
                        );
                        Route::post(
                            'update',
                            [
                                'as' => 'user.settings.mail.update',
                                'uses' => Controllers\User\UserController::class.'@updateMainMail',
                            ],
                        );
                        Route::post(
                            'confirm',
                            [
                                'as' => 'user.settings.mail.confirm',
                                'uses' => Controllers\User\UserController::class.'@confirmMail',
                            ],
                        );
                        Route::post(
                            'delete',
                            [
                                'as' => 'user.settings.mail.delete',
                                'uses' => Controllers\User\UserController::class.'@deleteMail',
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
                                'uses' => Controllers\User\UserController::class.'@deletePendingMail',
                            ],
                        );
                        Route::post(
                            'resend',
                            [
                                'as' => 'user.settings.pending_mail.resend',
                                'uses' => Controllers\User\UserController::class.'@resendPendingMail',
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
                                'uses' => Controllers\User\UserController::class.'@showAdditionField',
                            ],
                        );
                        Route::get(
                            '/edit',
                            [
                                'as' => 'user.settings.additions.edit',
                                'uses' => Controllers\User\UserController::class.'@editAdditionField',
                            ],
                        );
                        Route::put(
                            '/',
                            [
                                'as' => 'user.settings.additions.update',
                                'uses' => Controllers\User\UserController::class.'@updateAdditionField',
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
                                'uses' => Controllers\User\UserController::class.'@leave',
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
    'uses' => Controllers\User\TermsController::class.'@index',
]);

/*
 * settings/user
 * */
Route::settings(
    'user',
    function () {

        Route::group(['middleware' => ['admin']], function () {
            // index
            Route::get(
                '/',
                [
                    'as' => 'settings.user.index',
                    'uses' => Controllers\User\Settings\UserController::class.'@index',
                    'settings_menu' => 'user.list',
                    'permission' => 'user.list',
                ],
            );

            // create
            Route::get(
                'create',
                [
                    'as' => 'settings.user.create',
                    'uses' => Controllers\User\Settings\UserController::class.'@create',
                    'settings_menu' => 'user.create',
                ],
            );

            Route::post(
                '/',
                [
                    'as' => 'settings.user.store',
                    'uses' => Controllers\User\Settings\UserController::class.'@store',
                ],
            );

            // mail action at edit
            Route::get(
                'mail/list',
                [
                    'as' => 'settings.user.mail.list',
                    'uses' => Controllers\User\Settings\UserController::class.'@getMailList',
                ],
            );
            Route::post(
                'mail/add',
                [
                    'as' => 'settings.user.mail.add',
                    'uses' => Controllers\User\Settings\UserController::class.'@postAddMail',
                ],
            );
            Route::post(
                'mail/delete',
                [
                    'as' => 'settings.user.mail.delete',
                    'uses' => Controllers\User\Settings\UserController::class.'@postDeleteMail',
                ],
            );
            Route::post(
                'mail/confirm',
                [
                    'as' => 'settings.user.mail.confirm',
                    'uses' => Controllers\User\Settings\UserController::class.'@postConfirmMail',
                ],
            );

            // page to delete users
            Route::get(
                'delete',
                [
                    'as' => 'settings.user.delete',
                    'uses' => Controllers\User\Settings\UserController::class.'@deletePage',
                ],
            );

            // delete users
            Route::delete(
                '/',
                [
                    'as' => 'settings.user.destroy',
                    'uses' => Controllers\User\Settings\UserController::class.'@destroy',
                ],
            );
            Route::get(
                '{id}/edit',
                [
                    'as' => 'settings.user.edit',
                    'uses' => Controllers\User\Settings\UserController::class.'@edit',
                    'settings_menu' => 'user.edit',
                    'permission' => 'user.edit',

                ],
            );
            // update user
            Route::put(
                '{id}',
                [
                    'as' => 'settings.user.update',
                    'uses' => Controllers\User\Settings\UserController::class.'@update',
                ],
            );
        });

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
                        'uses' => Controllers\User\Settings\TermsController::class.'@create',
                    ]);
                    Route::post('/', [
                        'as' => 'settings.user.setting.terms.store',
                        'uses' => Controllers\User\Settings\TermsController::class.'@store',
                    ]);
                    Route::get('{id}/edit', [
                        'as' => 'settings.user.setting.terms.edit',
                        'uses' => Controllers\User\Settings\TermsController::class.'@edit',
                    ]);
                    Route::put('{id}', [
                        'as' => 'settings.user.setting.terms.update',
                        'uses' => Controllers\User\Settings\TermsController::class.'@update',
                    ]);
                    Route::delete('/', [
                        'as' => 'settings.user.setting.terms.destroies',
                        'uses' => Controllers\User\Settings\TermsController::class.'@destroies',
                    ]);
                    Route::post('enable', [
                        'as' => 'settings.user.setting.terms.enable',
                        'uses' => Controllers\User\Settings\TermsController::class.'@enable',
                    ]);

                    Route::get('/', [
                        'as' => 'settings.user.setting.terms.index',
                        'uses' => Controllers\User\Settings\TermsController::class.'@index',
                    ]);
                });

                // TODO 컨트롤러 역할 정리 필요
                Route::get('skin', [
                    'as' => 'settings.user.setting.skin',
                    'uses' => Controllers\User\Settings\SettingController::class.'@editSkin',
                    'settings_menu' => 'theme.globalSkin',
                ]);
                Route::get('togglemenu', [
                    'as' => 'settings.user.setting.menu',
                    'uses' => Controllers\User\Settings\SettingController::class.'@editToggleMenu',
                    'settings_menu' => 'user.menu',
                ]);
            },
        );

        Route::get('search/{keyword?}', [
            'as' => 'settings.user.search',
            'uses' => Controllers\User\Settings\UserController::class.'@search',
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
                'uses' => Controllers\User\Settings\GroupController::class.'@search',
            ],
        );

        // list
        Route::get(
            '/',
            [
                'as' => 'manage.group.index',
                'uses' => Controllers\User\Settings\GroupController::class.'@index',
                'settings_menu' => ['user.group'],
            ],
        );

        // create
        Route::get(
            'create',
            [
                'as' => 'manage.group.create',
                'uses' => Controllers\User\Settings\GroupController::class.'@create',
                'settings_menu' => ['user.group.create'],
            ],
        );
        Route::post(
            'create',
            [
                'as' => 'manage.group.store',
                'uses' => Controllers\User\Settings\GroupController::class.'@store',
            ],
        );

        // edit
        Route::get(
            '{id}/edit',
            [
                'as' => 'manage.group.edit',
                'uses' => Controllers\User\Settings\GroupController::class.'@edit',
                'settings_menu' => ['user.group.edit'],
            ],
        )->where('id', '[0-9a-z\-]+');
        Route::post(
            '{id}/edit',
            [
                'as' => 'manage.group.update',
                'uses' => Controllers\User\Settings\GroupController::class.'@update',
            ],
        )
            ->where('id', '[0-9a-z\-]+');

        Route::post(
            'update/join',
            [
                'as' => 'manage.group.update.join',
                'uses' => Controllers\User\Settings\GroupController::class.'@updateJoinGroup',
            ],
        )
            ->where('id', '[0-9a-z\-]+');

        // delete
        Route::delete(
            'destroy',
            [
                'as' => 'manage.group.destroy',
                'uses' => Controllers\User\Settings\GroupController::class.'@destroy',
            ],
        );
    },
);

/* setting */
Route::settings('setting', function () {
    Route::get('/', [
        'as' => 'settings.setting.edit',
        'uses' => Controllers\SettingsController::class.'@editSetting',
        'settings_menu' => ['setting.default'],
    ]);
    Route::post(
        'store',
        [
            'as' => 'settings.setting.update',
            'uses' => Controllers\SettingsController::class.'@updateSetting',
        ],
    );

    Route::get('permissions', [
        'as' => 'settings.setting.permissions',
        'uses' => Controllers\SettingsController::class.'@editPermissions',
        'settings_menu' => ['setting.permission'],
    ]);

    Route::post('permissions/{permissionId}', [
        'as' => 'settings.setting.update.permission',
        'uses' => Controllers\SettingsController::class.'@updatePermission',
    ]);

    Route::get('logs', [
        'as' => 'settings.setting.log.index',
        'uses' => Controllers\SettingsController::class.'@indexLog',
        'settings_menu' => 'setting.admin-log',
        'middleware' => 'admin',
    ]);

    Route::get('saveLog', [
        'as' => 'settings.setting.log.save',
        'uses' => Controllers\SettingsController::class.'@saveLog',
        'middleware' => 'admin',
    ]);

    Route::get('logs/{id}', [
        'as' => 'settings.setting.log.show',
        'uses' => Controllers\SettingsController::class.'@showLog',
        'middleware' => 'admin',
    ]);

    Route::get('cache/clear', [
        'as' => 'settings.setting.cache.clear',
        'uses' => Controllers\SettingsController::class.'@cacheClear',
        'middleware' => 'admin',
    ]);

    Route::get('/admin', [
        'as' => 'settings.auth.admin',
        'uses' => Controllers\SettingsController::class.'@getAdminAuth',
    ]);

    Route::post('/admin', [
        'as' => 'settings.auth.admin.store',
        'uses' => Controllers\SettingsController::class.'@postAdminAuth',
    ]);

    // TOGETHER 호환성 문제로 유지
    // @deprecated
    Route::get('theme', [
        'as' => 'settings.setting.theme',
        'uses' => Controllers\Plugin\ThemeSettingsController::class.'@editSetting',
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
                'uses' => Controllers\MenuController::class.'@index',
                'settings_menu' => ['sitemap.default'],
            ],
        );

        // ajax 로 move Item
        Route::put(
            'moveItem',
            [
                'as' => 'settings.menu.move.item',
                'uses' => Controllers\MenuController::class.'@moveItem',
            ],
        );

        // ajax 로 home 으로 지정
        Route::put(
            'setHome',
            [
                'as' => 'settings.menu.setHome.item',
                'uses' => Controllers\MenuController::class.'@setHome',
            ],
        );

        Route::get(
            'menus',
            [
                'as' => 'settings.menu.create.menu',
                'uses' => Controllers\MenuController::class.'@create',
            ],
        );
        Route::post(
            'menus',
            [
                'as' => 'settings.menu.store.menu',
                'uses' => Controllers\MenuController::class.'@store',
            ],
        );

        Route::get(
            'menus/{menuId}',
            [
                'as' => 'settings.menu.edit.menu',
                'uses' => Controllers\MenuController::class.'@edit',
            ],
        );
        Route::put(
            'menus/{menuId}',
            [
                'as' => 'settings.menu.update.menu',
                'uses' => Controllers\MenuController::class.'@update',
            ],
        );

        Route::get(
            'menus/{menuId}/permit',
            [
                'as' => 'settings.menu.permit.menu',
                'uses' => Controllers\MenuController::class.'@permit',
            ],
        );
        Route::delete(
            'menus/{menuId}',
            [
                'as' => 'settings.menu.delete.menu',
                'uses' => Controllers\MenuController::class.'@destroy',
            ],
        );

        Route::get(
            'menus/{menuId}/permission',
            [
                'as' => 'settings.menu.edit.permission.menu',
                'uses' => Controllers\MenuController::class.'@editMenuPermission',
            ],
        );
        Route::put(
            'menus/{menuId}/permission',
            [
                'as' => 'settings.menu.update.permission.menu',
                'uses' => Controllers\MenuController::class.'@updateMenuPermission',
            ],
        );

        Route::get(
            'menus/{menuId}/types',
            [
                'as' => 'settings.menu.select.types',
                'uses' => Controllers\MenuController::class.'@selectType',
            ],
        );
        Route::get(
            'menus/{menuId}/items',
            [
                'as' => 'settings.menu.create.item',
                'uses' => Controllers\MenuController::class.'@createItem',
            ],
        );
        Route::post(
            'menus/{menuId}/items',
            [
                'as' => 'settings.menu.store.item',
                'uses' => Controllers\MenuController::class.'@storeItem',
            ],
        );
        Route::get(
            'menus/{menuId}/items/{itemId}',
            [
                'as' => 'settings.menu.edit.item',
                'uses' => Controllers\MenuController::class.'@editItem',
            ],
        );
        Route::put(
            'menus/{menuId}/items/{itemId}',
            [
                'as' => 'settings.menu.update.item',
                'uses' => Controllers\MenuController::class.'@updateItem',
            ],
        );

        Route::get(
            'menus/{menuId}/items/{itemId}/permit',
            [
                'as' => 'settings.menu.permit.item',
                'uses' => Controllers\MenuController::class.'@permitItem',
            ],
        );
        Route::delete(
            'menus/{menuId}/items/{itemId}',
            [
                'as' => 'settings.menu.delete.item',
                'uses' => Controllers\MenuController::class.'@destroyItem',
            ],
        );

        Route::get(
            'menus/{menuId}/items/{itemId}/permission',
            [
                'as' => 'settings.menu.edit.permission.item',
                'uses' => Controllers\MenuController::class.'@editItemPermission',
            ],
        );
        Route::put(
            'menus/{menuId}/items/{itemId}/permission',
            [
                'as' => 'settings.menu.update.permission.item',
                'uses' => Controllers\MenuController::class.'@updateItemPermission',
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
            'uses' => Controllers\Plugin\ThemeSettingsController::class.'@installed',
            'settings_menu' => 'theme.installed',
        ]);

        Route::get('install', [
            'as' => 'settings.theme.install',
            'uses' => Controllers\Plugin\ThemeSettingsController::class.'@install',
            'settings_menu' => 'theme.install',
        ]);

        Route::get('setting', [
            'as' => 'settings.edit.theme',
            'uses' => Controllers\Plugin\ThemeSettingsController::class.'@editSetting',
            'settings_menu' => 'theme.setting',
        ]);
        Route::post(
            'setting',
            [
                'as' => 'settings.update.theme',
                'uses' => Controllers\Plugin\ThemeSettingsController::class.'@updateSetting',
            ],
        );

        Route::group(['prefix' => 'config'], function () {
            Route::get(
                '/',
                [
                    'as' => 'settings.theme.config',
                    'uses' => Controllers\Plugin\ThemeSettingsController::class.'@editConfig',
                ],
            );
            Route::put(
                '/',
                [
                    'as' => 'settings.theme.config.update',
                    'uses' => Controllers\Plugin\ThemeSettingsController::class.'@updateConfig',
                ],
            );
            Route::delete(
                '/',
                [
                    'as' => 'settings.theme.config.destroy',
                    'uses' => Controllers\Plugin\ThemeSettingsController::class.'@deleteConfig',
                ],
            );
            Route::post(
                '/',
                [
                    'as' => 'settings.theme.config.store',
                    'uses' => Controllers\Plugin\ThemeSettingsController::class.'@createConfig',
                ],
            );
        });

        Route::get(
            'set_preview',
            [
                'as' => 'settings.theme.set_preview',
                'uses' => Controllers\Plugin\ThemeSettingsController::class.'@setStartPreview',
            ],
        );
        Route::get(
            'stop_preview',
            [
                'as' => 'settings.theme.stop_preview',
                'uses' => Controllers\Plugin\ThemeSettingsController::class.'@setStopPreview',
            ],
        );

        Route::group(
            ['middleware' => ['admin']],
            function () {
                Route::get(
                    'edit',
                    [
                        'as' => 'settings.theme.edit',
                        'uses' => Controllers\Plugin\ThemeSettingsController::class.'@edit',
                        'settings_menu' => 'theme.editor',
                    ],
                );
                Route::post(
                    'edit',
                    [
                        'as' => 'settings.theme.update',
                        'uses' => Controllers\Plugin\ThemeSettingsController::class.'@update',
                    ],
                );
            },
        );
    },
);

Route::settings('extension', function () {
    Route::get('/installed', [
        'as' => 'settings.extension.installed',
        'uses' => Controllers\Plugin\ExtensionSettingsController::class.'@installed',
        'settings_menu' => 'extension.installed',
    ]);

    Route::get('/install', [
        'as' => 'settings.extension.install',
        'uses' => Controllers\Plugin\ExtensionSettingsController::class.'@install',
        'settings_menu' => 'extension.install',
    ]);
});

/* update */
Route::settings('update', function () {

    Route::get('/', [
        'as' => 'settings.coreupdate.show',
        'uses' => Controllers\UpdateController::class.'@show',
        'settings_menu' => 'dashboard.updates',
    ]);
    Route::put('/', [
        'as' => 'settings.coreupdate.update',
        'uses' => Controllers\UpdateController::class.'@update',
    ]);
});

Route::settings('operation', function () {
    Route::get('/', [
        'as' => 'settings.operation.index',
        'uses' => Controllers\UpdateController::class.'@showOperation',
        'settings_menu' => 'dashboard.operation',
    ]);

    Route::get('progress', [
        'as' => 'settings.operation.progress',
        'uses' => Controllers\UpdateController::class.'@progress',
    ]);

    Route::post('recover', [
        'as' => 'settings.operation.recover',
        'uses' => Controllers\UpdateController::class.'@recoverOperation',
    ]);
});

/* plugin */
Route::settings(
    'plugins',
    function () {
        // @deprecated Together 컨텐츠 호환 위해 유지 필요
        Route::group(['permission' => 'plugin'], function () {
            Route::get(
                '/',
                [
                    'as' => 'settings.plugins.index',
                    'uses' => Controllers\PluginController::class.'@index',
                ],
            );

            Route::group(['prefix' => 'installed'], function () {
                Route::get(
                    '/',
                    [
                        'as' => 'settings.plugins',
                        'uses' => Controllers\PluginController::class.'@index',
                    ],
                );
            });
        });

        Route::group(['permission' => 'plugin'], function () {
            Route::group(['prefix' => 'manage'], function () {
                Route::get('delete', [
                    'as' => 'settings.plugins.manage.delete',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@getDelete',
                ]);

                Route::post('delete', [
                    'as' => 'settings.plugins.manage.destroy',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@delete',
                ]);

                Route::post('update', [
                    'as' => 'settings.plugins.manage.update',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@download',
                ]);

                Route::get('activate', [
                    'as' => 'settings.plugins.manage.activate',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@getActivate',
                ]);

                Route::post('activate', [
                    'as' => 'settings.plugins.manage.activate.store',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@activate',
                ]);

                Route::get('deactivate', [
                    'as' => 'settings.plugins.manage.deactivate',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@getDeactivate',
                ]);

                Route::post('deactivate', [
                    'as' => 'settings.plugins.manage.deactivate.store',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@deactivate',
                ]);

                Route::get('upload', [
                    'as' => 'settings.plugins.manage.upload',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@getUpload',
                ]);
                Route::post('upload', [
                    'as' => 'settings.plugins.manage.upload.store',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@postUpload',
                ]);

                Route::group(['prefix' => 'make'], function () {
                    Route::get('plugin', [
                        'as' => 'settings.plugins.manage.make.plugin',
                        'uses' => Controllers\Plugin\PluginManageController::class.'@getMakePlugin',
                    ]);
                    Route::post('plugin', [
                        'as' => 'settings.plugins.manage.make.plugin.store',
                        'uses' => Controllers\Plugin\PluginManageController::class.'@makePlugin',
                    ]);
                    Route::get('theme', [
                        'as' => 'settings.plugins.manage.make.theme',
                        'uses' => Controllers\Plugin\PluginManageController::class.'@getMakeTheme',
                    ]);
                    Route::post('theme', [
                        'as' => 'settings.plugins.manage.make.theme.store',
                        'uses' => Controllers\Plugin\PluginManageController::class.'@makeTheme',
                    ]);
                    Route::get('skin', [
                        'as' => 'settings.plugins.manage.make.skin',
                        'uses' => Controllers\Plugin\PluginManageController::class.'@getMakeSkin',
                    ]);
                    Route::post('skin', [
                        'as' => 'settings.plugins.manage.make.skin.store',
                        'uses' => Controllers\Plugin\PluginManageController::class.'@makeSkin',
                    ]);
                });

            });

            Route::group(['prefix' => '{pluginId?}'], function () {
                Route::get('/', [
                    'as' => 'settings.plugins.show',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@show',
                ]);
                Route::get(
                    'detail',
                    [
                        'as' => 'settings.plugins.detail',
                        'uses' => Controllers\Plugin\PluginManageController::class.'@getDetailPopup',
                    ],
                );
                Route::put('activate', [
                    'as' => 'settings.plugins.activate',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@putActivatePlugin',
                ]);
                Route::put('deactivate', [
                    'as' => 'settings.plugins.deactivate',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@putDeactivatePlugin',
                ]);
                Route::put('update', [
                    'as' => 'settings.plugins.update',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@putUpdatePlugin',
                ]);
                Route::put('renew', [
                    'as' => 'settings.plugins.renew',
                    'uses' => Controllers\Plugin\PluginManageController::class.'@renewPlugin',
                ]);
            });
        });

        // @deprecated since 3.0.4
        Route::group(['permission' => 'plugin'], function () {
            Route::group(['prefix' => 'install'], function () {
                Route::get(
                    'items',
                    [
                        'as' => 'settings.plugins.install.items',
                        'uses' => Controllers\PluginInstallController::class.'@items',
                    ],
                );
                Route::get(
                    '/',
                    [
                        'as' => 'settings.plugins.install.index',
                        'uses' => Controllers\PluginInstallController::class.'@index',
                    ],
                );
                Route::post(
                    '/',
                    [
                        'as' => 'settings.plugins.install',
                        'uses' => Controllers\PluginController::class.'@install',
                    ],
                );
            });
        });
    },
);

Route::settings('category', function () {
    // 전체 카테고리
    Route::get('/', [
        'as' => 'manage.category.index',
        'uses' => Controllers\CategoryController::class.'@index',
        'settings_menu' => 'contents.category',
    ]);

    // 이하 신규
    Route::group([
        'prefix' => '{id?}',
        'where' => ['id' => '[0-9]+'],
    ], function () {
        Route::get('/', [
            'as' => 'manage.category.show',
            'uses' => Controllers\CategoryController::class.'@show',
        ]);
        Route::post('item/store', [
            'as' => 'manage.category.edit.item.store',
            'uses' => Controllers\CategoryController::class.'@storeItem',
        ]);
        Route::post('item/update', [
            'as' => 'manage.category.edit.item.update',
            'uses' => Controllers\CategoryController::class.'@updateItem',
        ]);
        Route::post('item/destroy/{force?}', [
            'as' => 'manage.category.edit.item.destroy',
            'uses' => Controllers\CategoryController::class.'@destroyItem',
        ]);
        Route::post('item/move', [
            'as' => 'manage.category.edit.item.move',
            'uses' => Controllers\CategoryController::class.'@moveItem',
        ]);
        Route::get('item/children', [
            'as' => 'manage.category.edit.item.children',
            'uses' => Controllers\CategoryController::class.'@children',
        ]);
    });
});

Route::group(['prefix' => 'tag'], function () {
    Route::get(
        'autoComplete',
        [
            'as' => 'tag.autoComplete',
            'uses' => Controllers\TagController::class.'@autoComplete',
        ],
    );
});

Route::get('file/{id}', [
    'as' => 'file.path',
    'uses' => Controllers\StorageController::class.'@file',
])->where(
    'id',
    '[0-9a-z\-]+',
);

Route::settings('mediaLibrary', function () {
    Route::get('/', [
        'as' => 'settings.mediaLibrary.index',
        'uses' => Controllers\MediaLibrary\Settings\MediaLibrarySettingsController::class.'@index',
        'settings_menu' => 'setting.media_library',
    ]);

    Route::post('/fileSetting', [
        'as' => 'settings.mediaLibrary.storeFileSetting',
        'uses' => Controllers\MediaLibrary\Settings\MediaLibrarySettingsController::class.'@storeFileSetting',
    ]);

    Route::post('/containerSetting', [
        'as' => 'settings.mediaLibrary.storeContainerSetting',
        'uses' => Controllers\MediaLibrary\Settings\MediaLibrarySettingsController::class.'@storeContainerSetting',
    ]);

    Route::get('/contents', [
        'as' => 'settings.mediaLibrary.contents',
        'uses' => Controllers\MediaLibrary\Settings\MediaLibrarySettingsController::class.'@contents',
        'settings_menu' => 'contents.media_library',
    ]);
});

Route::group(['prefix' => 'media_library', 'middleware' => 'auth'], function () {
    Route::get('/', [
        'as' => 'media_library.index',
        'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@index',
    ]);
    Route::delete('/', [
        'as' => 'media_library.drop',
        'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@drop',
    ]);

    Route::group(['prefix' => 'folder'], function () {
        Route::get('/{folder_id}', [
            'as' => 'media_library.get_folder',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@getFolder',
        ]);
        Route::post('/', [
            'as' => 'media_library.store_folder',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@createFolder',
        ]);
        Route::put('/{folder_id}', [
            'as' => 'media_library.update_folder',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@updateFolder',
        ]);
        Route::post('/{folder_id}/move', [
            'as' => 'media_library.move_folder',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@moveFolder',
        ]);
    });

    Route::group(['prefix' => 'file'], function () {
        Route::get('/{mediaLibraryFileId}', [
            'as' => 'media_library.get_file',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@getFile',
        ]);
        Route::put('/{mediaLibraryFileId}', [
            'as' => 'media_library.update_file',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@updateFile',
        ]);
        Route::post('/{mediaLibraryFileId}/modify', [
            'as' => 'media_library.modify_file',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@modifyFile',
        ]);
        Route::post('/', [
            'as' => 'media_library.upload',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@upload',
        ]);
        Route::post('/move', [
            'as' => 'media_library.move_file',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@moveFile',
        ]);
        Route::get('/{mediaLibraryFileId?}/download', [
            'as' => 'media_library.download_file',
            'uses' => Controllers\MediaLibrary\MediaLibraryController::class.'@download',
        ]);
    });
});

Route::settings('dynamicField', function () {
    Route::get(
        '/',
        [
            'as' => 'manage.dynamicField.index',
            'uses' => Controllers\DynamicFieldController::class.'@index',
        ],
    );
    Route::get(
        'getSkinOption',
        [
            'as' => 'manage.dynamicField.getSkinOption',
            'uses' => Controllers\DynamicFieldController::class.'@getSkinOption',
        ],
    );
    Route::get(
        'getAdditionalConfigure',
        [
            'as' => 'manage.dynamicField.getAdditionalConfigure',
            'uses' => Controllers\DynamicFieldController::class.'@getAdditionalConfigure',
        ],
    );
    Route::post(
        'store',
        [
            'as' => 'manage.dynamicField.store',
            'uses' => Controllers\DynamicFieldController::class.'@store',
        ],
    );
    Route::get(
        'getEditInfo',
        [
            'as' => 'manage.dynamicField.getEditInfo',
            'uses' => Controllers\DynamicFieldController::class.'@getEditInfo',
        ],
    );
    Route::post(
        'update',
        [
            'as' => 'manage.dynamicField.update',
            'uses' => Controllers\DynamicFieldController::class.'@update',
        ],
    );
    Route::post(
        'destroy',
        [
            'as' => 'manage.dynamicField.destroy',
            'uses' => Controllers\DynamicFieldController::class.'@destroy',
        ],
    );
});

Route::group(['prefix' => 'fieldType'], function () {
    Route::post(
        '/storeCategory',
        [
            'as' => 'fieldType.storeCategory',
            'uses' => Controllers\FieldTypeController::class.'@storeCategory',
        ],
    );
});

Route::group(['prefix' => 'draft'], function () {
    Route::get('/', [
        'as' => 'draft.index',
        'uses' => Controllers\DraftController::class.'@index',
    ]);
    Route::post('store', [
        'as' => 'draft.store',
        'uses' => Controllers\DraftController::class.'@store',
    ]);
    Route::post('update/{draftId}', [
        'as' => 'draft.update',
        'uses' => Controllers\DraftController::class.'@update',
    ])
        ->where('draftId', '[0-9a-z\-]+');
    Route::post(
        'destroy/{draftId}',
        [
            'as' => 'draft.destroy',
            'uses' => Controllers\DraftController::class.'@destroy',
        ],
    )
        ->where('draftId', '[0-9a-z\-]+');

    Route::post('setAuto', [
        'as' => 'draft.setAuto',
        'uses' => Controllers\DraftController::class.'@setAuto',
    ]);
    Route::post(
        'destroyAuto',
        [
            'as' => 'draft.destroyAuto',
            'uses' => Controllers\DraftController::class.'@destroyAuto',
        ],
    );
});

Route::settings('widget', function () {
    Route::get('list', [
        'as' => 'settings.widget.list',
        'uses' => Controllers\WidgetController::class.'@index',
    ]);
    Route::get('skin', [
        'as' => 'settings.widget.skin',
        'uses' => Controllers\WidgetController::class.'@skin',
    ]);
    Route::get('form', [
        'as' => 'settings.widget.form',
        'uses' => Controllers\WidgetController::class.'@form',
    ]);
    Route::post('setup', [
        'as' => 'settings.widget.setup',
        'uses' => Controllers\WidgetController::class.'@setup',
    ]);

    Route::get('render', [
        'as' => 'settings.widget.render',
        'uses' => Controllers\WidgetController::class.'@render',
    ]);
    Route::post(
        'generate',
        [
            'as' => 'settings.widget.generate',
            'uses' => Controllers\WidgetController::class.'@generate',
        ],
    );
});

/* deprecated */
Route::fixed('toggleMenu', function () {
    Route::get('/', [
        'as' => 'fixed.toggleMenu',
        'uses' => Controllers\ToggleMenuController::class.'@get',
    ]);
});

Route::get('toggleMenu', [
    'as' => 'toggleMenu',
    'uses' => Controllers\ToggleMenuController::class.'@get',
]);
Route::get('toggleMenuPage', [
    'as' => 'toggleMenuPage',
    'uses' => Controllers\ToggleMenuController::class.'@getPage',
]);

Route::settings('toggleMenu', function () {
    Route::post(
        'setting',
        [
            'as' => 'manage.toggleMenu.setting',
            'uses' => Controllers\ToggleMenuController::class.'@postSetting',
        ],
    );
});

Route::settings('trash', function () {
    Route::get('/', [
        'as' => 'manage.trash.index',
        'uses' => Controllers\TrashController::class.'@index',
    ]);
    Route::post('/clean', [
        'as' => 'manage.trash.clean',
        'uses' => Controllers\TrashController::class.'@clean',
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
                'uses' => Controllers\SkinController::class.'@getSetting',
            ],
        );
        Route::post(
            '/section',
            [
                'as' => 'settings.skin.section.update',
                'uses' => Controllers\SkinController::class.'@postSetting',
            ],
        );
        Route::put(
            '/assign',
            [
                'as' => 'settings.skin.section.assign',
                'uses' => Controllers\SkinController::class.'@putAssign',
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
                'uses' => Controllers\EditorController::class.'@getGlobalDetailSetting',
            ],
        );
        Route::post(
            'detail',
            [
                'as' => 'settings.editor.global.detail.update',
                'uses' => Controllers\EditorController::class.'@postGlobalDetailSetting',
            ],
        );
        Route::get(
            'perm',
            [
                'as' => 'settings.editor.global.perm',
                'uses' => Controllers\EditorController::class.'@getGlobalPermSetting',
            ],
        );
        Route::post(
            'perm',
            [
                'as' => 'settings.editor.global.perm.update',
                'uses' => Controllers\EditorController::class.'@postGlobalPermSetting',
            ],
        );
        Route::get(
            'tool',
            [
                'as' => 'settings.editor.global.tool',
                'uses' => Controllers\EditorController::class.'@getGlobalToolSetting',
            ],
        );
        Route::post(
            'tool',
            [
                'as' => 'settings.editor.global.tool.update',
                'uses' => Controllers\EditorController::class.'@postGlobalToolSetting',
            ],
        );

        Route::get(
            '/',
            [
                'as' => 'settings.editor.global.redirect',
                'uses' => Controllers\EditorController::class.'@redirectGlobalSetting',
            ],
        );
    });

    Route::group(['prefix' => 'setting'], function () {
        Route::post(
            '{instanceId}',
            [
                'as' => 'settings.editor.setting',
                'uses' => Controllers\EditorController::class.'@setting',
            ],
        );
        Route::get(
            '{instanceId}/detail',
            [
                'as' => 'settings.editor.setting.detail',
                'uses' => Controllers\EditorController::class.'@getDetailSetting',
            ],
        );
        Route::post(
            '{instanceId}/detail',
            [
                'as' => 'settings.editor.setting.detail.update',
                'uses' => Controllers\EditorController::class.'@postDetailSetting',
            ],
        );

        Route::get(
            '{instanceId}/perm',
            [
                'as' => 'settings.editor.setting.perm',
                'uses' => Controllers\EditorController::class.'@getPermSetting',
            ],
        );
        Route::post(
            '{instanceId}/perm',
            [
                'as' => 'settings.editor.setting.perm.update',
                'uses' => Controllers\EditorController::class.'@postPermSetting',
            ],
        );

        Route::get(
            '{instanceId}/tool',
            [
                'as' => 'settings.editor.setting.tool',
                'uses' => Controllers\EditorController::class.'@getToolSetting',
            ],
        );
        Route::post(
            '{instanceId}/tool',
            [
                'as' => 'settings.editor.setting.tool.update',
                'uses' => Controllers\EditorController::class.'@postToolSetting',
            ],
        );
    });
});

Route::group(['prefix' => 'editor'], function () {
    Route::post(
        'file/{instanceId}/upload',
        [
            'as' => 'editor.file.upload',
            'uses' => Controllers\EditorController::class.'@fileUpload',
        ],
    );
    Route::get(
        'file/{instanceId}/source/{id?}',
        [
            'as' => 'editor.file.source',
            'uses' => Controllers\EditorController::class.'@fileSource',
        ],
    );
    Route::get(
        'file/{instanceId}/download/{id?}',
        [
            'as' => 'editor.file.download',
            'uses' => Controllers\EditorController::class.'@fileDownload',
        ],
    );
    Route::post(
        'file/{instanceId}/destroy/{id?}',
        [
            'as' => 'editor.file.destroy',
            'uses' => Controllers\EditorController::class.'@fileDestroy',
        ],
    );
    Route::get('hashTag', [
        'as' => 'editor.hashTag',
        'uses' => Controllers\EditorController::class.'@hashTag',
    ]);
    Route::get('mention', [
        'as' => 'editor.mention',
        'uses' => Controllers\EditorController::class.'@mention',
    ]);
});

Route::group(['prefix' => 'widgetbox', 'middleware' => 'auth'], function () {

    Route::get('create', [
        'as' => 'widgetbox.create',
        'uses' => Controllers\WidgetBoxController::class.'@create',
    ]);
    Route::post('/', [
        'as' => 'widgetbox.store',
        'uses' => Controllers\WidgetBoxController::class.'@store',
    ]);

    Route::get('{id}/edit', [
        'as' => 'widgetbox.edit',
        'uses' => Controllers\WidgetBoxController::class.'@edit',
    ]);
    Route::put('{id}', [
        'as' => 'widgetbox.update',
        'uses' => Controllers\WidgetBoxController::class.'@update',
    ]);

    Route::post(
        '{id}/preview',
        [
            'as' => 'widgetbox.preview',
            'uses' => Controllers\WidgetBoxController::class.'@preview',
        ],
    );
    Route::get('{id}/code', [
        'as' => 'widgetbox.code',
        'uses' => Controllers\WidgetBoxController::class.'@code',
    ]);

    Route::get(
        '{id}/histories',
        [
            'as' => 'widgetbox.histories',
            'uses' => Controllers\WidgetBoxHistoryController::class.'@index',
        ],
    );

    Route::get(
        '/histories/{historyId}/code',
        [
            'as' => 'widgetbox.histories.code',
            'uses' => Controllers\WidgetBoxHistoryController::class.'@code',
        ],
    );

    Route::post(
        '{id}/permission',
        [
            'as' => 'widgetbox.permission',
            'uses' => Controllers\WidgetBoxController::class.'@storePermission',
        ],
    );
});

Route::group(['prefix' => 'spotlights'], function () {
    Route::get('/', [
        'as' => 'spotlights.index',
        'uses' => Controllers\SpotlightController::class.'@index',
    ]);
    Route::get('/{id}', [
        'as' => 'spotlights.show',
        'uses' => Controllers\SpotlightController::class.'@show',
    ]);
});

Route::group(['prefix' => 'captcha'], function () {
    Route::get(
        'naver/reissue',
        [
            'as' => 'captcha.naver.reissue',
            'uses' => Controllers\CaptchaController::class.'@naverReissue',
        ],
    );
});

Route::settings('register', function () {
    Route::get('/', [
        'as' => 'settings.register.getSetting',
        'uses' => Controllers\RegisterSettingsController::class.'@editSetting',
        'settings_menu' => 'setting.register',
    ]);
    Route::post('/', [
        'as' => 'settings.register.postSetting',
        'uses' => Controllers\RegisterSettingsController::class.'@updateSetting',
    ]);
});
