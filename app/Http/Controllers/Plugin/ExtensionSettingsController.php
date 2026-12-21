<?php

/**
 * Class ExtensionSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\Plugin;

use App\Facades\XePresenter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plugin\InstalledListingRequest;
use App\Http\Requests\Plugin\StoreListingRequest;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Presenter\Presentable;

/**
 * Class ExtensionSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ExtensionSettingsController extends Controller
{
    use LoadsStoreListing;

    /**
     * ExtensionSettingsController constructor.
     */
    public function __construct()
    {
        XePresenter::setSettingsSkinTargetId('plugins');

        app('xe.frontend')->js('assets/core/xe-ui-component/js/xe-form.js')->load();
        app('xe.frontend')->js('assets/core/xe-ui-component/js/xe-page.js')->load();
        app('xe.frontend')->js('assets/core/plugin/js/plugin-index.js')->after(
            [
                'assets/core/xe-ui-component/js/xe-page.js',
                'assets/core/xe-ui-component/js/xe-form.js',
            ],
        )->load();
    }

    /**
     * @param InstalledListingRequest $request request
     * @param PluginHandler $handler plugin handler
     *
     * @return Presentable
     */
    public function installed(InstalledListingRequest $request, PluginHandler $handler)
    {
        $field = $request->filters();
        $field['component'] = $request->validated('component');

        $extensions = $handler->getAllExtensions(true);
        $extensions = $extensions->fetch($field);

        $unresolvedComponents = $handler->getUnresolvedComponents();
        $componentTypes = $this->getComponentTypes();

        return XePresenter::make('extension.installed', [
            'handler' => $handler,
            'extensions' => $extensions,
            'unresolvedComponents' => $unresolvedComponents,
            'componentTypes' => $componentTypes,
        ]);
    }

    /**
     * @param StoreListingRequest $request request
     * @param PluginHandler $pluginHandler plugin handler
     * @param PluginProvider $pluginProvider plugin provider
     *
     * @return mixed|Presentable
     */
    public function install(StoreListingRequest $request, PluginHandler $pluginHandler, PluginProvider $pluginProvider)
    {
        $listing = $this->loadStoreListing($request, $pluginProvider, 'extension');
        XePresenter::share('pluginHandler', $pluginHandler);

        return XePresenter::make('extension.install', [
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
        $componentTypes = [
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

        return $componentTypes;
    }
}
