<?php

/**
 * Class SettingsServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use App\Facades\XeSEO;
use App\Themes\SettingsTheme;
use App\UIObjects\Settings\SettingsPermission;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;
use Xpressengine\AppConfig\Services\SmtpConfigService;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Exceptions\MissingConfigurationException;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Http\RequestRebinding;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container;
use Xpressengine\Settings\SettingsHandler;
use Xpressengine\Site\SiteHandler;

/**
 * Class SettingsServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingsServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(
            'xe.settings',
            function ($app) {
                $handler = $app[InterceptionHandler::class]->proxy(
                    SettingsHandler::class,
                    'XeSettings',
                );

                return new $handler(
                    $app[Container::class],
                    $app['router'],
                    $app[ConfigManager::class],
                    $app['Illuminate\Contracts\Auth\Access\Gate'],
                );
            },
        );
        $this->app->alias('xe.settings', SettingsHandler::class);
        RequestRebinding::listen($this->app, static function ($app): void {
            if ($app->resolved(SettingsHandler::class)) {
                $app->make(SettingsHandler::class)->resetMenu();
            }
        });
    }

    /**
     * Bootstrap the application events.
     *
     * @return void
     *
     * @throws BindingResolutionException
     */
    public function boot()
    {
        // register default manage theme.
        $this->registerDefaultTheme();

        // register settings menus;
        $this->registerSettingsMenus();

        // register settings permission uiobject
        $this->registerPermissionUIObject();

        $this->app->make('view')->composer('settings.site-settings-form', function (View $view) {
            $site = $this->app->make(SiteHandler::class);
            $config = $this->app->make(ConfigManager::class);
            $seoSetting = XeSEO::getSetting();

            try {
                $captchaAvailable = $this->app->make(CaptchaManager::class)->available();
            } catch (MissingConfigurationException) {
                // 디버그 모드에서도 설정 화면은 열고 미설정 안내를 표시한다.
                $captchaAvailable = false;
            }

            expose_trans('xe::browserTitle');
            expose_trans('xe::browserSubTitle');
            expose_trans('xe::siteSettingSEOInputDescription');

            $view->with([
                'siteConfig' => $site->getSiteConfig(),
                'seoSetting' => $seoSetting,
                'userConfig' => $config->get('user.common'),
                'registerConfig' => $config->get('user.register'),
                'pluginConfig' => $config->get('plugin'),
                'currentSite' => $site->getCurrentSite(),
                'captchaAvailable' => $captchaAvailable,
                'smtpRegistered' => $this->app->make(SmtpConfigService::class)->isSmtpRegistered(),
                'langs' => [
                    'mainTitle' => xe_trans($seoSetting->get('mainTitle', '')),
                    'subTitle' => xe_trans($seoSetting->get('subTitle', '')),
                    'description' => xe_trans($seoSetting->get('description', '')),
                ],
            ]);
        });
    }

    /**
     * Register the default theme.
     *
     * @return void
     *
     * @throws BindingResolutionException
     */
    protected function registerDefaultTheme()
    {
        $this->app->make(PluginRegister::class)->add(SettingsTheme::class);
        SettingsTheme::boot();
    }

    /**
     * Register the ui object of the permission.
     *
     * @return void
     *
     * @throws BindingResolutionException
     */
    private function registerPermissionUIObject()
    {
        $this->app->make(PluginRegister::class)->add(SettingsPermission::class);
    }

    /**
     * Register the setting menus.
     *
     * @return void
     *
     * @throws BindingResolutionException
     */
    private function registerSettingsMenus()
    {
        $menus = $this->app->make('config')->get('xe.settings.menus');
        $register = $this->app->make(Container::class);

        foreach ($menus as $id => $menu) {
            $register->push('settings/menu', $id, $menu);
        }
    }
}
