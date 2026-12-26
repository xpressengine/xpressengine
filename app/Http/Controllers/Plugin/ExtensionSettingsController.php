<?php

/**
 * Class ExtensionSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\Plugin;

use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plugin\InstalledListingRequest;
use App\Http\Requests\Plugin\StoreListingRequest;
use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Presentable;

/**
 * Class ExtensionSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ExtensionSettingsController extends Controller
{
    use LoadsStoreListing;

    public function __construct(FrontendHandler $frontend)
    {
        XePresenter::setSettingsSkinTargetId('plugins');

        $frontend->js('assets/core/xe-ui-component/js/xe-form.js')->load();
        $frontend->js('assets/core/xe-ui-component/js/xe-page.js')->load();
        $frontend->js('assets/core/plugin/js/plugin-index.js')->after(
            [
                'assets/core/xe-ui-component/js/xe-page.js',
                'assets/core/xe-ui-component/js/xe-form.js',
            ],
        )->load();
    }

    /**
     * @param PluginHandler $handler plugin handler
     *
     * @return Presentable
     */
    public function installed(InstalledListingRequest $request, PluginHandler $handler)
    {
        $field = $request->filters();
        $field['component'] = $request->component();

        $extensions = $handler->getAllExtensions(true);
        $extensions = $extensions->fetch($field);

        $unresolvedComponents = $handler->getUnresolvedComponents();
        $componentTypes = $this->getComponentTypes();

        XePresenter::share([
            'handler' => $handler,
            'dependencyGraph' => new PluginDependencyGraph($handler->getPlugins()),
        ]);

        return XePresenter::makeAll('extension.installed', [
            'extensions' => $extensions,
            'unresolvedComponents' => $unresolvedComponents,
            'componentTypes' => $componentTypes,
        ]);
    }

    /**
     * @param PluginHandler $pluginHandler plugin handler
     * @param PluginProvider $pluginProvider plugin provider
     *
     * @return mixed|Presentable
     */
    public function install(StoreListingRequest $request, PluginHandler $pluginHandler, PluginProvider $pluginProvider)
    {
        $listing = $this->loadStoreListing($request, $pluginProvider, 'extension');
        XePresenter::share('pluginHandler', $pluginHandler);

        return XePresenter::makeAll('extension.install', [
            'saleType' => $listing['saleType'],
            'extensions' => $listing['paginator'],
            'extensionCategories' => $listing['categories'],
            'orderTypes' => $listing['orderTypes'],
            'storeExtensionCounts' => $listing['counts'],
            'storeError' => $listing['storeError'],
        ]);
    }

    /**
     * @return array
     */
    protected function getComponentTypes()
    {
        return [
            'theme' => xe_trans('xe::theme'),
            'skin' => xe_trans('xe::skin'),
            'settingsSkin' => xe_trans('xe::settingsSkin'),
            'settingsTheme' => xe_trans('xe::settingsTheme'),
            'widget' => xe_trans('xe::widget'),
            'module' => xe_trans('xe::module'),
            'editor' => xe_trans('xe::editor'),
            'editortool' => xe_trans('xe::editorTool'),
            'uiobject' => xe_trans('xe::uiobject'),
            'fieldType' => xe_trans('xe::dynamicField'),
            'fieldSkin' => xe_trans('xe::dynamicFieldSkin'),
            'toggleMenu' => xe_trans('xe::toggleMenu'),
        ];
    }
}
