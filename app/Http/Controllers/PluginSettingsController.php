<?php

/**
 * Class PluginSettingsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
namespace App\Http\Controllers;

use App\Facades\XePresenter;
use Illuminate\Http\RedirectResponse;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Presentable;

/**
 * Class PluginSettingsController
 *
 * @deprecated since 3.0.2 use SettingsController instead
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginSettingsController extends Controller
{
    /**
     * PluginController constructor.
     */
    public function __construct()
    {
        XePresenter::setSettingsSkinTargetId('plugins');
    }

    /**
     * Show the setting page for plugin.
     *
     * @return Presentable
     */
    public function show()
    {
        $config = app(ConfigManager::class)->get('plugin');

        return XePresenter::make('settings.show', compact('config'));
    }

    /**
     * Update setting information.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function update(Request $request)
    {
        $config = app(ConfigManager::class)->get('plugin');

        $siteToken = $request->input('site_token');
        $config->set('site_token', $siteToken);

        if ($composerHome = $request->input('composer_home')) {
            $config->set('composer_home', $composerHome);
        }
        app(ConfigManager::class)->modify($config);

        return redirect()->back()->with('alert', [
            'message' => xe_trans('xe::saved'),
            'type' => 'success',
        ]);
    }
}
