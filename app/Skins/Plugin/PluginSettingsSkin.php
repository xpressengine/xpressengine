<?php

/**
 * Class PluginSettingsSkin
 *
 * @category    Skins
 * @package     App\Skins\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Skins\Plugin;

use Illuminate\View\View;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Skin\Constructs\GenericSkin;

/**
 * Class PluginSettingsSkin
 *
 * @category    Skins
 * @package     App\Skins\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginSettingsSkin extends GenericSkin
{
    /**
     * The component id
     *
     * @var string
     */
    protected static $id = 'plugins/settingsSkin/xpressengine@default';

    /**
     * The information for the component
     *
     * @var array
     */
    protected static $componentInfo = [
        'name' => '기본 플러그인 설정스킨',
        'description' => 'Xpressengine의 기본 플러그인 설정페이지 스킨입니다',
    ];

    /**
     * @var array
     */
    protected static $info = [];

    /**
     * @var string
     */
    protected static $path = 'plugin.skins.default';

    /**
     * @var string
     */
    protected static $viewDir = '';

    /**
     * Get the evaluated contents of the object.
     *
     * @return string
     */
    public function render()
    {
        $this->loadDefault();

        return parent::render();
    }

    /**
     * Call the view for fetched index.
     *
     * @return View
     */
    protected function indexFetched()
    {
        return $this->index();
    }

    /**
     * Call the view for self installed index.
     *
     * @return View
     */
    protected function indexSelfInstalled()
    {
        return $this->index();
    }

    /**
     * Show the list.
     *
     * @return View
     */
    protected function index()
    {
        app(FrontendHandler::class)->js('assets/core/xe-ui-component/js/xe-form.js')->load();
        app(FrontendHandler::class)->js('assets/core/xe-ui-component/js/xe-page.js')->load();
        app(FrontendHandler::class)->js('assets/core/plugin/js/plugin-index.js')->after(
            [
                'assets/core/xe-ui-component/js/xe-page.js',
                'assets/core/xe-ui-component/js/xe-form.js',
            ],
        )->load();

        return $this->renderBlade();
    }

    /**
     * Show the setting view for plugin.
     *
     * @return View
     */
    protected function show()
    {
        app(FrontendHandler::class)->js([
            'assets/core/plugin/swiper2/idangerous.swiper.min.js',
            'assets/core/plugin/js/plugin.js',
        ])->appendTo('head')->load();
        app(FrontendHandler::class)->css('assets/core/plugin/swiper2/idangerous.swiper.css')
            ->after('assets/core/settings/css/admin.css')->load();

        return $this->renderBlade();
    }

    /**
     * Show the view for install.
     *
     * @return View|null
     */
    protected function installIndex()
    {
        app(FrontendHandler::class)->js('assets/core/xe-ui-component/js/xe-form.js')->load();
        app(FrontendHandler::class)->js('assets/core/xe-ui-component/js/xe-page.js')->load();
        app(FrontendHandler::class)->js('assets/core/plugin/js/plugin-install.js')->after(
            [
                'assets/core/xe-ui-component/js/xe-page.js',
                'assets/core/xe-ui-component/js/xe-form.js',
            ],
        )->load();

        return $this->renderBlade();
    }

    /**
     * Load default for plugin setting.
     *
     * @return void
     */
    protected function loadDefault()
    {
        app(FrontendHandler::class)->html('plugins.loadTooltip')->content("<script>
            jQuery(function ($) {
              $('[data-toggle=tooltip]').tooltip()
            })
        </script>")->load();

        array_set($this->data, 'color', [
            'theme' => 'success',
            'skin' => 'info',
            'settingsSkin' => 'warning',
            'settingsTheme' => 'warning',
            'widget' => 'danger',
            'module' => 'danger',
            'uiobject' => 'primary',
            'editor' => 'primary',
            'editortool' => 'primary',
            'fieldType' => 'default',
            'fieldSkin' => 'default',
            'toggleMenu' => 'default',
        ]);
    }
}
