<?php

/**
 * Class SettingsTheme
 *
 * @category    Themes
 * @package     App\Themes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Themes;

use App\Facades\XeFrontend;
use App\Facades\XeSettings;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Foundation\Application;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Theme\Constructs\AbstractTheme;
use Xpressengine\User\Guard;
use Xpressengine\User\Rating;

/**
 * Class SettingsTheme
 *
 * @category    Themes
 * @package     App\Themes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SettingsTheme extends AbstractTheme
{
    /**
     * The component id
     *
     * @var string
     */
    protected static $id = 'settingsTheme/xpressengine@settings';

    /**
     * @var null|string
     */
    public $content = null;

    /**
     * Get the evaluated contents of the object.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function render()
    {
        $this->loadFrontend();

        /** @var Guard $guard */
        $guard = app('auth')->guard();
        $user = $guard->user();

        $isSuper = $user->getRating() === Rating::SUPER;

        $menu = XeSettings::getSettingsMenus($isSuper);
        $siteTitle = app(SiteHandler::class)->getSiteConfigValue('site_title');

        $siteTitle = $siteTitle !== null ? xe_trans($siteTitle) : 'XpressEngine';
        $selectedMenu = XeSettings::getSelectedMenu($isSuper);

        $installedVersion = app(Application::class)->getInstalledVersion();

        if ($installedVersion !== __XE_VERSION__) {
            XeFrontend::js([
                'assets/core/xe-ui-component/js/xe-page.js',
                'assets/core/xe-ui-component/js/xe-form.js',
            ])->load();
        }

        return view()->make(
            'themes.settings',
            [
                'menu' => $menu,
                'selectedMenu' => $selectedMenu,
                'user' => $user,
                'siteTitle' => $siteTitle,
                'installedVersion' => $installedVersion,
            ],
        );
    }

    /**
     * Get the view for the component setting.
     *
     * @param ConfigEntity|null $config config
     *
     * @return string
     */
    public function getSettingView(?ConfigEntity $config = null)
    {
        return '';
    }

    /**
     * Load assets.
     *
     * @return void
     */
    private function loadFrontend()
    {
        XeFrontend::meta()->name('viewport')->content(
            'width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no',
        )->load();

        XeFrontend::css([
            'assets/vendor/bootstrap/css/bootstrap.min.css',
            'assets/core/xe-ui-component/xe-ui-component.css',
            'assets/core/settings/css/admin.css',
        ])->load();

        XeFrontend::js([
            'assets/core/settings/js/admin.bundle.js',
        ])->appendTo('head')->load();
    }
}
