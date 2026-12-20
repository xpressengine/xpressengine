<?php

use App\Facades\XeCaptcha;
use App\Facades\XeCategory;
use App\Facades\XeConfig;
use App\Facades\XeCounter;
use App\Facades\XeDB;
use App\Facades\XeDocument;
use App\Facades\XeDraft;
use App\Facades\XeDynamicField;
use App\Facades\XeEditor;
use App\Facades\XeFrontend;
use App\Facades\XeInterception;
use App\Facades\XeLang;
use App\Facades\XeMedia;
use App\Facades\XeMenu;
use App\Facades\XePermission;
use App\Facades\XePlugin;
use App\Facades\XePresenter;
use App\Facades\XeRegister;
use App\Facades\XeSEO;
use App\Facades\XeSettings;
use App\Facades\XeSite;
use App\Facades\XeSkin;
use App\Facades\XeStorage;
use App\Facades\XeTag;
use App\Facades\XeTheme;
use App\Facades\XeToggleMenu;
use App\Facades\XeTrash;
use App\Facades\XeUI;
use App\Facades\XeUser;
use App\Facades\XeWidget;
use App\Facades\XeWidgetBox;
use App\Providers\AppServiceProvider;
use App\Providers\AuthServiceProvider as ProvidersAuthServiceProvider;
use App\Providers\CategoryServiceProvider;
use App\Providers\ConfigServiceProvider;
use App\Providers\CounterServiceProvider;
use App\Providers\DatabaseServiceProvider as ProvidersDatabaseServiceProvider;
use App\Providers\DocumentServiceProvider;
use App\Providers\DraftServiceProvider;
use App\Providers\DynamicFieldServiceProvider;
use App\Providers\EventServiceProvider;
use App\Providers\MediaServiceProvider;
use App\Providers\MenuServiceProvider;
use App\Providers\PluginServiceProvider;
use App\Providers\PurifierServiceProvider;
use App\Providers\RouteServiceProvider;
use App\Providers\RoutingServiceProvider;
use App\Providers\SettingsServiceProvider;
use App\Providers\SiteServiceProvider;
use App\Providers\TranslationServiceProvider as ProvidersTranslationServiceProvider;
use App\Providers\TrashServiceProvider;
use App\Providers\UserServiceProvider;
use Asika\Agent\AgentServiceProvider;
use Asika\Agent\Facades\Agent;
use Illuminate\Auth\AuthServiceProvider;
use Illuminate\Auth\Passwords\PasswordResetServiceProvider;
use Illuminate\Broadcasting\BroadcastServiceProvider;
use Illuminate\Bus\BusServiceProvider;
use Illuminate\Cache\CacheServiceProvider;
use Illuminate\Cookie\CookieServiceProvider;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\EncryptionServiceProvider;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Providers\ConsoleSupportServiceProvider;
use Illuminate\Foundation\Providers\FoundationServiceProvider;
use Illuminate\Hashing\HashServiceProvider;
use Illuminate\Mail\MailServiceProvider;
use Illuminate\Notifications\NotificationServiceProvider;
use Illuminate\Pagination\PaginationServiceProvider;
use Illuminate\Pipeline\PipelineServiceProvider;
use Illuminate\Queue\QueueServiceProvider;
use Illuminate\Redis\RedisServiceProvider;
use Illuminate\Session\SessionServiceProvider;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Translation\TranslationServiceProvider;
use Illuminate\Validation\ValidationServiceProvider;
use Illuminate\View\ViewServiceProvider;
use Xpressengine\AppConfig\Providers\AppConfigServiceProvider;
use Xpressengine\Captcha\Providers\CaptchaServiceProvider;
use Xpressengine\Editor\Providers\EditorServiceProvider;
use Xpressengine\Http\Providers\HttpServiceProvider;
use Xpressengine\Interception\Providers\InterceptionServiceProvider;
use Xpressengine\Keygen\Providers\KeygenBindServiceProvider;
use Xpressengine\Log\Providers\LogServiceProvider;
use Xpressengine\MediaLibrary\Providers\MediaLibraryProvider;
use Xpressengine\Mobile\Providers\MobileServiceProvider;
use Xpressengine\Permission\Providers\BindServiceProvider;
use Xpressengine\Permission\Providers\ComponentServiceProvider;
use Xpressengine\Permission\Providers\PolicyServiceProvider;
use Xpressengine\Presenter\Providers\PresenterServiceProvider;
use Xpressengine\Register\Providers\RegisterServiceProvider;
use Xpressengine\Seo\Providers\SeoBindServiceProvider;
use Xpressengine\Skin\Providers\SkinServiceProvider;
use Xpressengine\Spotlight\Providers\SpotlightServiceProvider;
use Xpressengine\Storage\Providers\StorageServiceProvider;
use Xpressengine\Tag\Providers\TagServiceProvider;
use Xpressengine\Theme\Providers\ThemeServiceProvider;
use Xpressengine\ToggleMenu\Providers\ToggleMenuServiceProvider;
use Xpressengine\UIObject\Providers\UIObjectServiceProvider;
use Xpressengine\Widget\Providers\WidgetServiceProvider;
/**
 * This file defines app.php.
 *
 * @category    Config
 * @package     Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application. This value is used when the
    | framework needs to place the application's name in a notification or
    | any other location as required by the application or its packages.
    |
    */

    'name' => env('APP_NAME', 'XE'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services your application utilizes. Set this in your ".env" file.
    |
    | ! 주의
    | 이 값이 변경되면 시스템에서 인식하는 환경정보와 설정한 정보가 달라질 수 있습니다.
    | .env 파일에 'APP_ENV' 항목을 지정하는 방식을 아용하시기 바랍니다.
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | your application so that it is used when running Artisan tasks.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    'asset_url' => env('ASSET_URL'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. We have gone
    | ahead and set this to a sensible default for you out of the box.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'Asia/Seoul'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by the translation service provider. You are free to set this value
    | to any of the locales which will be supported by the application.
    |
    */

    'locale' => 'ko',

    /*
    |--------------------------------------------------------------------------
    | Application Fallback Locale
    |--------------------------------------------------------------------------
    |
    | The fallback locale determines the locale to use when the current one
    | is not available. You may change the value to correspond to any of
    | the language folders that are provided through your application.
    |
    */

    'fallback_locale' => 'en',

    'faker_locale' => 'en_US',

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is used by the Illuminate encrypter service and should be set
    | to a random, 32 character string, otherwise these encrypted strings
    | will not be safe. Please do this before deploying an application!
    |
    */

    'key' => env('APP_KEY'),

    'cipher' => 'AES-256-CBC',

    'maintenance' => [
        'driver' => 'file',
    ],

    /*
    |--------------------------------------------------------------------------
    | Autoloaded Service Providers
    |--------------------------------------------------------------------------
    |
    | The service providers listed here will be automatically loaded on the
    | request to your application. Feel free to add your own services to
    | this array to grant expanded functionality to your applications.
    |
    */

    'providers' => [

        /*
         * Laravel Framework Service Providers...
         */
        AuthServiceProvider::class,
        BroadcastServiceProvider::class,
        BusServiceProvider::class,
        CacheServiceProvider::class,
        ConsoleSupportServiceProvider::class,
        CookieServiceProvider::class,
        DatabaseServiceProvider::class,
        EncryptionServiceProvider::class,
        FilesystemServiceProvider::class,
        FoundationServiceProvider::class,
        HashServiceProvider::class,
        MailServiceProvider::class,
        NotificationServiceProvider::class,
        PaginationServiceProvider::class,
        PipelineServiceProvider::class,
        QueueServiceProvider::class,
        RedisServiceProvider::class,
        PasswordResetServiceProvider::class,
        SessionServiceProvider::class,
        TranslationServiceProvider::class,
        ValidationServiceProvider::class,
        ViewServiceProvider::class,

        /*
         * Package Service Providers...
         */
        AgentServiceProvider::class,

        /*
         * Application Service Providers...
         */
        AppServiceProvider::class,
        ProvidersAuthServiceProvider::class,
        // App\Providers\BroadcastServiceProvider::class,
        EventServiceProvider::class,
        RouteServiceProvider::class,

        /*
         * Xpressengine Service Providers...
         */
        MobileServiceProvider::class,
        AppConfigServiceProvider::class,
        HttpServiceProvider::class,
        InterceptionServiceProvider::class,
        PluginServiceProvider::class,
        UIObjectServiceProvider::class,
        ThemeServiceProvider::class,
        SkinServiceProvider::class,
        EditorServiceProvider::class,
        SettingsServiceProvider::class,
        RegisterServiceProvider::class,
        RoutingServiceProvider::class,
        MenuServiceProvider::class,
        ConfigServiceProvider::class,
        DocumentServiceProvider::class,
        ProvidersDatabaseServiceProvider::class,
        DynamicFieldServiceProvider::class,
        KeygenBindServiceProvider::class,
        UserServiceProvider::class,
        StorageServiceProvider::class,
        MediaServiceProvider::class,
        BindServiceProvider::class,
        ComponentServiceProvider::class,
        PolicyServiceProvider::class,
        PresenterServiceProvider::class,
        CategoryServiceProvider::class,
        CaptchaServiceProvider::class,
        WidgetServiceProvider::class,
        CounterServiceProvider::class,
        TagServiceProvider::class,
        ToggleMenuServiceProvider::class,
        DraftServiceProvider::class,
        TrashServiceProvider::class,
        ProvidersTranslationServiceProvider::class,
        SeoBindServiceProvider::class,
        SiteServiceProvider::class,
        PurifierServiceProvider::class,
        LogServiceProvider::class,
        MediaLibraryProvider::class,
        SpotlightServiceProvider::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Class Aliases
    |--------------------------------------------------------------------------
    |
    | This array of class aliases will be registered when this application
    | is started. However, feel free to register as many as you wish as
    | the aliases are "lazy" loaded so they don't hinder performance.
    |
    */

    'aliases' => [

        'App' => App::class,
        'Artisan' => Artisan::class,
        'Auth' => Auth::class,
        'Blade' => Blade::class,
        'Broadcast' => Broadcast::class,
        'Bus' => Bus::class,
        'Cache' => Cache::class,
        'Config' => Config::class,
        'Cookie' => Cookie::class,
        'Crypt' => Crypt::class,
        'DB' => DB::class,
        'Eloquent' => Model::class,
        'Event' => Event::class,
        'File' => File::class,
        'Gate' => Gate::class,
        'Hash' => Hash::class,
        'Lang' => Lang::class,
        'Log' => Log::class,
        'Mail' => Mail::class,
        'Notification' => Notification::class,
        'Password' => Password::class,
        'Queue' => Queue::class,
        'Redirect' => Redirect::class,
        'Redis' => Redis::class,
        'Request' => Request::class,
        'Response' => Response::class,
        'Route' => Route::class,
        'Schema' => Schema::class,
        'Session' => Session::class,
        'Storage' => Storage::class,
        'URL' => URL::class,
        'Validator' => Validator::class,
        'View' => View::class,

        'Agent' => Agent::class,

        'XeCaptcha' => XeCaptcha::class,
        'XeUser' => XeUser::class,
        'XePlugin' => XePlugin::class,
        'XeInterception' => XeInterception::class,
        'XeUI' => XeUI::class,
        'XeTheme' => XeTheme::class,
        'XeSkin' => XeSkin::class,
        'XeEditor' => XeEditor::class,
        'XeRegister' => XeRegister::class,
        'XeSettings' => XeSettings::class,
        'XeMenu' => XeMenu::class,
        'XeConfig' => XeConfig::class,
        'XePermission' => XePermission::class,
        'XeStorage' => XeStorage::class,
        'XeSite' => XeSite::class,
        'XePresenter' => XePresenter::class,
        'XeFrontend' => XeFrontend::class,
        'XeDynamicField' => XeDynamicField::class,
        'XeDB' => XeDB::class,
        'XeDocument' => XeDocument::class,
        'XeCategory' => XeCategory::class,
        'XeWidget' => XeWidget::class,
        'XeWidgetBox' => XeWidgetBox::class,
        'XeCounter' => XeCounter::class,
        'XeTag' => XeTag::class,
        'XeToggleMenu' => XeToggleMenu::class,
        'XeDraft' => XeDraft::class,
        'XeTrash' => XeTrash::class,
        'XeMedia' => XeMedia::class,
        'XeLang' => XeLang::class,
        'XeSEO' => XeSEO::class,
    ],

];
