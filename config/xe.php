<?php

use Xpressengine\Support\Archive\ZipExtractionPolicy;
use Xpressengine\Theme\Components\Themes\BlankTheme;

/**
 * This file defines xe.php.
 *
 * @category    Config
 * @package     Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

return [
    'routing' => [
        'settingsPrefix' => 'settings',
        'safeModePrefix' => '__safe_mode',
        'fixedPrefix' => 'plugin',
    ],

    'menu' => [
        'maxDepth' => 4,
    ],

    'lang' => [
        'locales' => [
            'ko',
            'en',
        ],
        'localeTexts' => [
            'ko' => '한국어',
            'en' => 'English',
            'ja' => '日本語',
            'zh' => '简体中文',
            'zh-TW' => '繁體中文',
        ],
        'autocomplete' => false,
        // Update recovery needs its messages even before a core translation import.
        'fileFallbackGroups' => ['operation'],

        'auto_detect' => false,
        'locale_type' => null, // null(cookie), route, domain
        'locale_domains' => [
            'ko' => 'example1.test',
            'en' => 'example2.test',
        ],
    ],

    'ssl' => [
        'always' => false,
    ],

    'console_allow_url_fopen' => true,

    'composer_no_cache' => false,

    'settings' => [
        /*
         * 관리자사이트에서 코어 업데이트 사용 여부
         * false 인 경우 관리자사이트에서 "지금 업데이트" 버튼 클릭 불가
         */
        'use_core_web_update' => true,
        /*
        |--------------------------------------------------------------------------
        | Client CIDR allowed to access the settings page
        |--------------------------------------------------------------------------
        | 설정페이지에 접근할 수 있는 클라이언트 주소를 지정합니다.
        | 기본으로 설정된 0.0.0.0/0 은 모든 클라이언트를 의미합니다. 앞에 0.0.0.0 는 네트워크 주소를
        | 나타내고, '/' 뒤 숫자는 네트워크 그룹의 범위를 비트로 표시한것입니다. 주소는 8비트씩 '.' 을 구분자
        | 로 하여 나타냅니다. 만약 여러분이 '200.100.' 으로 시작하는 주소를 가진 클라이언트 모두 설정
        | 페이지에 접근할 수 있도록 설정하고자 하는 경우 '200.100.0.0/16' 으로 작성하시면 됩니다.
        | '200.100.50.' 으로 시작하는 모든 클라이언트를 허용하고자 할때는 '200.100.50.0/24' 로
        | 작성하면 됩니다. 범위가 아닌 특정 주소를 지정할때는 '200.100.50.1' 처럼 작성할 수 있습니다.
        | 주의할 점은, 이곳에 작성된 항목중 어느하나라도 클라이언트 주소가 포함되는 경우라면 설정페이지에 접근
        | 가능하므로 원하는 주소를 지정하는 경우 기본으로 작성된 '0.0.0.0/0' 항목을 제거하셔야 합니다.
        */
        'trusts' => [
            '0.0.0.0/0',
        ],
        /*
        |--------------------------------------------------------------------------
        | Settings Page Theme
        |--------------------------------------------------------------------------
        |
        */
        'theme' => 'settingsTheme/xpressengine@settings',

        /*
        |--------------------------------------------------------------------------
        | Default Settings Menus List
        |--------------------------------------------------------------------------
        |
        */
        'menus' => [
            'dashboard' => [
                'title' => 'xe::dashBoard',
                'display' => true,
                'description' => '',
                'ordering' => 1_000,
                'icon' => 'xi-dashboard',
            ],
            'dashboard.home' => [
                'title' => 'xe::home',
                'display' => true,
                'description' => '',
                'ordering' => 100,
            ],
            'dashboard.updates' => [
                'title' => 'xe::updates',
                'display' => true,
                'description' => '',
                'ordering' => 200,
            ],
            'dashboard.operation' => [
                'title' => 'xe::operation',
                'display' => false,
                'description' => '',
                'ordering' => 200,
            ],
            'sitemap' => [
                'title' => 'xe::siteMap',
                'display' => true,
                'description' => 'xe::siteMapDescription',
                'ordering' => 2_000,
                'icon' => 'xi-sitemap-o',
            ],
            'sitemap.default' => [
                'title' => 'xe::editSiteMenu',
                'display' => true,
                'description' => '',
                'ordering' => 100,
            ],
            'user' => [
                'title' => 'xe::user',
                'description' => '',
                'display' => true,
                'ordering' => 3_000,
                'icon' => 'xi-users',
            ],
            'user.list' => [
                'title' => 'xe::userList',
                'description' => '',
                'display' => true,
                'ordering' => 100,
            ],
            'user.create' => [
                'title' => 'xe::addUser',
                'description' => '신규회원을 추가합니다.',
                'display' => false,
                'ordering' => 200,
            ],
            'user.edit' => [
                'title' => 'xe::editUser',
                'description' => '회원정보를 수정합니다',
                'display' => false,
                'ordering' => 200,
            ],
            'user.group' => [
                'title' => 'xe::group',
                'description' => '',
                'ordering' => 200,
            ],
            'user.group.create' => [
                'title' => '새그룹 추가',
                'description' => '',
                'display' => false,
                'ordering' => 100,
            ],
            'user.group.edit' => [
                'title' => '그룹 수정',
                'description' => '',
                'display' => false,
                'ordering' => 200,
            ],
            'user.menu' => [
                'title' => 'xe::toggleMenuSettings',
                'description' => '',
                'display' => true,
                'ordering' => 400,
            ],
            'contents' => [
                'title' => 'xe::contents',
                'display' => true,
                'description' => '',
                'ordering' => 4_000,
                'icon' => 'xi-library-books-o',
            ],
            'contents.media_library' => [
                'title' => 'xe::media',
                'display' => true,
                'description' => '',
                'ordering' => 500,
            ],
            'contents.category' => [
                'title' => 'xe::category',
                'display' => true,
                'description' => '',
                'ordering' => 600,
            ],
            'theme' => [
                'title' => 'xe::themeDesign',
                'display' => true,
                'description' => '',
                'ordering' => 5_000,
                'icon' => 'xi-layout-aside-o',
            ],
            'theme.installed' => [
                'title' => 'xe::installedTheme',
                'display' => true,
                'description' => '',
                'ordering' => 100,
            ],
            'theme.install' => [
                'title' => 'xe::addTheme',
                'display' => true,
                'description' => '',
                'ordering' => 200,
            ],
            'theme.globalSkin' => [
                'title' => 'xe::globalMenuSkin',
                'description' => '',
                'display' => true,
                'ordering' => 300,
            ],
            'theme.setting' => [
                'title' => 'xe::settingTheme',
                'display' => true,
                'description' => '',
                'ordering' => 400,
            ],
            'theme.editor' => [
                'title' => 'xe::themeEditor',
                'display' => true,
                'description' => '',
                'ordering' => 500,
            ],
            'extension' => [
                'title' => 'xe::extension',
                'display' => true,
                'description' => '',
                'ordering' => 5_000,
                'icon' => 'xi-plug',
            ],
            'extension.installed' => [
                'title' => 'xe::installedExtension',
                'display' => true,
                'description' => '',
                'ordering' => 100,
            ],
            'extension.install' => [
                'title' => 'xe::addExtension',
                'display' => true,
                'description' => '',
                'ordering' => 200,
            ],
            'setting' => [
                'title' => 'xe::settings',
                'display' => true,
                'description' => '',
                'ordering' => 6_000,
                'icon' => 'xi-cog',
            ],
            'setting.default' => [
                'title' => 'xe::defaultSettings',
                'display' => true,
                'description' => '',
                'ordering' => 100,
            ],
            'setting.register' => [
                'title' => 'xe::registerSettings',
                'display' => true,
                'description' => '회원가입에 관한 허용 및 절차, 회원가입 폼 관리를 할 수 있습니다.',
                'ordering' => 200,
            ],
            'setting.terms' => [
                'title' => 'xe::termAndInstructions',
                'description' => '',
                'display' => true,
                'ordering' => 300,
            ],
            'setting.permission' => [
                'title' => 'xe::settingsPermissionSettings',
                'display' => true,
                'description' => '',
                'ordering' => 400,
            ],
            'setting.admin-log' => [
                'title' => 'xe::adminLog',
                'display' => true,
                'description' => '관리자 권한을 가진 회원이 실행한 작업을 볼 수 있습니다.',
                'ordering' => 500,
            ],
            'setting.captcha' => [
                'title' => 'xe::captcha',
                'display' => true,
                'description' => 'CAPTCHA',
                'ordering' => 550,
            ],
            'setting.editor' => [
                'title' => 'xe::editorSetting',
                'display' => true,
                'description' => '',
                'ordering' => 600,
            ],
            'setting.media_library' => [
                'title' => 'xe::media',
                'display' => true,
                'description' => '',
                'ordering' => 700,
            ],
            'setting.lang' => [
                'title' => 'xe::multiLangSettings',
                'display' => true,
                'description' => '다국어를 설정합니다',
                'ordering' => 800,
            ],
        ],
    ],
    'uid' => [
        'version' => 4,
        'namespace' => 'xe',
    ],
    'user' => [
        'guest' => [
            'name' => 'Guest',
        ],
        'unknown' => [
            'name' => 'UnKnown',
        ],
        'displayName' => [
            'validate' => null,
        ],

        // deprecated since 3.0.8
        // 관리자 페이지->설정->가입 설정->비밀번호 정책 수정 기능으로 대체
        'password' => [
            'default' => 'normal',
            'levels' => [
                'weak' => 'min:4',
                'normal' => 'min:6|alpha|numeric',
                'strong' => 'min:8|alpha|numeric|special_char',
            ],
        ],

        'profileImage' => [
            'default' => 'assets/core/user/img/default_avatar.png',
            'size' => [
                'width' => 240,
                'height' => 240,
            ],
            'storage' => [
                'disk' => 'local',
                'path' => 'public/user/profile_image',
            ],
        ],
        'registrationAutoLogin' => true,
    ],

    'group' => [
        'virtualGroup' => [
            'all' => null,
            'getByUser' => null,

            // sample code
            // 'all' => function () {
            //
            //    $groupInfos = [
            //        'facebook' => [
            //            'title' => '페북계정소유그룹'
            //        ],
            //        'naver' => [
            //            'title' => '네이버계정소유그룹'
            //        ],
            //        'github' => [
            //            'title' => '깃헙계정소유그룹'
            //        ],
            //    ];
            //
            //    return $groupInfos;
            // },
            // 'getByUser' => function ($user) {
            //
            //    $providers = [];
            //    if ($user->getAccountByProvider('facebook')) {
            //        $providers[] = 'facebook';
            //    }
            //    if ($user->getAccountByProvider('naver')) {
            //        $providers[] = 'naver';
            //    }
            //    if ($user->getAccountByProvider('github')) {
            //        $providers[] = 'github';
            //    }
            //
            //    return $providers;
            // }

        ],
    ],

    'documentReplyCodeLen' => 3,

    'media' => [
        /*
         * type => fit(max resize):꽉 차게, letter(min resize): 다 들어가게, widen: 가로기준으로, heighten: 세로기준으로, stretch: 지정된 사이즈에 맞게 늘림, spill: 지정된 사이즈에 꽉차면서 넘치는 부분을 잘라내지 않음
         */
        'thumbnail' => [
            'disk' => 'local',
            'path' => 'public/thumbnails',
            'type' => 'spill',
            'dimensions' => [
                'S' => [
                    'width' => 200,
                    'height' => 200,
                ],
                'M' => [
                    'width' => 400,
                    'height' => 400,
                ],
                'L' => [
                    'width' => 800,
                    'height' => 800,
                ],
            ],
        ],

        // use 'dummy', 'ffmpeg'
        'videoExtensionDefault' => 'dummy',
        'videoExtensions' => [
            'ffmpeg' => [
                'ffmpeg.binaries' => '/usr/local/bin/ffmpeg',
                'ffprobe.binaries' => '/usr/local/bin/ffprobe',
                'timeout' => 3_600, // The timeout for the underlying process
                'ffmpeg.threads' => 4,   // The number of threads that FFMpeg should use
            ],
        ],
        'videoSnapshotFromSec' => 10,
    ],

    'security' => [
        'safeMode' => true,
    ],

    // 코어 업데이트와 플러그인 설치에 공통 적용하는 ZIP 한도 (양의 정수).
    'zip' => [
        'max_archive_bytes' => ZipExtractionPolicy::MAX_ARCHIVE_BYTES, // 다운로드 및 ZIP 원본
        'max_entries' => ZipExtractionPolicy::MAX_ENTRIES, // 자동 생성되는 상위 디렉터리 포함
        'max_file_bytes' => ZipExtractionPolicy::MAX_FILE_BYTES, // 항목별 해제 크기
        'max_total_bytes' => ZipExtractionPolicy::MAX_TOTAL_BYTES, // 전체 해제 크기
        'max_ratio' => ZipExtractionPolicy::MAX_RATIO, // 항목별 해제 크기 / 압축 크기
    ],

    'plugin' => [
        'web_upload_enabled' => env('XE_PLUGIN_WEB_UPLOAD_ENABLED', true),
        'api' => [
            'url' => 'https://store.xehub.io/api/1.3',
        ],
        'operation' => [
            'time_limit' => 1_200,
            'max_minutes' => 30,
        ],
        'sensitive' => false,
    ],

    'uiobject' => [
        'aliases' => [
            'form' => 'uiobject/xpressengine@form',
            'formText' => 'uiobject/xpressengine@formText',
            'formPassword' => 'uiobject/xpressengine@formPassword',
            'formTextarea' => 'uiobject/xpressengine@formTextArea',
            'formScriptEditor' => 'uiobject/xpressengine@formScriptEditor',
            'formSelect' => 'uiobject/xpressengine@formSelect',
            'formCheckbox' => 'uiobject/xpressengine@formCheckbox',
            'formRadio' => 'uiobject/xpressengine@formRadio',
            'formFile' => 'uiobject/xpressengine@formFile',
            'formImage' => 'uiobject/xpressengine@formImage',
            'formMedialibraryImage' => 'uiobject/xpressengine@formMedialibraryImage',
            'formColorpicker' => 'uiobject/xpressengine@formColorpicker',
            'formMenu' => 'uiobject/xpressengine@menuSelect',
            'formLangText' => 'uiobject/xpressengine@formLangText',
            'formLangTextarea' => 'uiobject/xpressengine@formLangTextArea',
            'langText' => 'uiobject/xpressengine@langText',
            'langTextArea' => 'uiobject/xpressengine@langTextArea',
            'menuType' => 'uiobject/xpressengine@menuType',
            'permission' => 'uiobject/xpressengine@permission',
            'themeSelect' => 'uiobject/xpressengine@themeSelect',
            'skinSelect' => 'uiobject/xpressengine@skinSelect',
            'captcha' => 'uiobject/xpressengine@captcha',
            'widget' => 'uiobject/xpressengine@widgetGenerator',
            'widgetbox' => 'uiobject/xpressengine@widgetbox',
            'widgetRender' => 'uiobject/xpressengine@widgetRender',
            'formDate' => 'uiobject/xpressengine@formDate',
            'formDatetime' => 'uiobject/xpressengine@formDatetime',
            'formTime' => 'uiobject/xpressengine@formTime',
            'formInputHidden' => 'uiobject/xpressengine@formInputHidden',
            'formEditor' => 'uiobject/xpressengine@formEditor',
            'formFeedback' => 'uiobject/xpressengine@formFeedback',
        ],
        'error' => [
            'display_ratings' => [],
        ],
    ],

    'skin' => [
        'defaultSkins' => [
            'user/auth' => 'user/auth/skin/xpressengine@default',
            'user/profile' => 'user/profile/skin/xpressengine@default',
            'user/settings' => 'user/settings/skin/xpressengine@default',
        ],
        'defaultSettingsSkins' => [],
        'storage' => [
            'disk' => 'local',
            'path' => 'public/skin/',
        ],
        'error' => [
            'display_ratings' => [],
        ],
    ],

    'theme' => [
        'blank' => BlankTheme::class,
        'storage' => [
            'disk' => 'local',
            'path' => 'public/theme/',
        ],
        'error' => [
            'display_ratings' => [],
        ],
    ],

    'editor' => [
        'default' => 'editor/xpressengine@textarea',
        'gif_origin' => true,
    ],

    'widget' => [
        'error' => [
            'display_ratings' => [],
        ],
    ],

    'HtmlWrapper' => [
        'common' => 'common.base',
        'popup' => 'common.popup',
        'alert' => 'common.alert',
    ],
    'dynamicField' => [
        'required' => [
            'exceptRouteNames' => [
                'auth.pending_admin',
                'auth.pending_email',
                'auth.register.add',
                'auth.register.add.store',
                'logout',
            ],
        ],
    ],
];
