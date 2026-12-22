<?php

/**
 * Class SafeModeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Xpressengine\Foundation\Application;

/**
 * Class SafeModeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SafeModeController extends Controller
{
    /**
     * SafeModeController constructor.
     */
    public function __construct()
    {
        $this->middleware('auth:safe')->except('auth', 'login');
    }

    /**
     * Handle a login request to the application.
     *
     * @return View
     */
    public function auth()
    {
        return view('safeMode.auth');
    }

    /**
     * Attempt to log the user into the application.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function login(Request $request)
    {
        $this->validate($request, [
            'email' => 'required',
            'password' => 'required',
        ]);

        if (Auth::guard('safe')->attempt([
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'rating' => 'super',
        ])) {
            return redirect()->route('__safe_mode.dashboard');
        }

        return redirect()->back();
    }

    /**
     * Log the user out of the application.
     *
     * @return RedirectResponse
     */
    public function logout()
    {
        Auth::logout();

        return redirect()->route('__safe_mode.auth');
    }

    /**
     * Show the dashboard for safe mode.
     *
     * @return View
     * @throws FileNotFoundException
     */
    public function dashboard()
    {
        // plugin list
        $pluginConfigRecord = DB::table('config')->where('name', 'plugin')->first();
        $pluginConfig = json_dec($pluginConfigRecord->vars, true);
        $activatedPluginList = [];
        $deactivatedPluginList = [];

        foreach ($pluginConfig['list'] as $configuredPluginId => $pluginSettings) {
            if ($pluginSettings['status'] == 'activated') {
                $activatedPluginList[] = $configuredPluginId;
            }

            if ($pluginSettings['status'] == 'deactivated') {
                $deactivatedPluginList[] = $configuredPluginId;
            }
        }
        asort($activatedPluginList);
        asort($deactivatedPluginList);

        // check core version
        $sourceVersion = __XE_VERSION__;
        $installedVersion = app(Application::class)->getInstalledVersion();

        return view('safeMode.dashboard', [
            'activatedPluginList' => $activatedPluginList,
            'deactivatedPluginList' => $deactivatedPluginList,
            'sourceVer' => $sourceVersion,
            'installedVer' => $installedVersion,
        ]);
    }

    /**
     * Clear cache.
     *
     * @param CacheManager $cache CacheManager instance
     * @return RedirectResponse
     */
    public function doCacheClear(CacheManager $cache)
    {
        $cache->store('file')->getStore()->flush();
        $cache->store('schema')->getStore()->flush();

        File::cleanDirectory(storage_path('app/interception'));

        $viewPath = app('config')->get('view.compiled');
        File::move($viewPath.'/.gitignore', $viewPath.'/../.gitignore_back');
        File::cleanDirectory($viewPath);
        File::move($viewPath.'/../.gitignore_back', $viewPath.'/.gitignore');

        return redirect()->route('__safe_mode.dashboard')->with('ok', 'complete');
    }

    /**
     * Delete log files.
     *
     * @return RedirectResponse
     */
    public function doLogClear()
    {
        $viewPath = storage_path('logs');
        File::move($viewPath.'/.gitignore', $viewPath.'/../.gitignore_back');
        File::cleanDirectory($viewPath);
        File::move($viewPath.'/../.gitignore_back', $viewPath.'/.gitignore');

        return redirect()->route('__safe_mode.dashboard')->with('ok', 'complete');
    }

    /**
     * Turn off the plugins.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function doPluginOff(Request $request)
    {
        $pluginId = $request->input('plugin_id');

        $pluginConfigRecord = DB::table('config')->where('name', 'plugin')->first();
        $pluginConfig = json_dec($pluginConfigRecord->vars, true);

        foreach ($pluginConfig['list'] as $configuredPluginId => $_plugin) {
            if ($configuredPluginId == $pluginId) {
                $pluginConfig['list'][$configuredPluginId]['status'] = 'deactivated';

                break;
            }
        }

        DB::table('config')->where('name', 'plugin')->update([
            'vars' => json_enc($pluginConfig),
        ]);

        return redirect()->route('__safe_mode.dashboard')->with('ok', 'complete');
    }

    /**
     * Turn on the plugins.
     *
     * @param Request $request request
     * @return RedirectResponse
     */
    public function doPluginOn(Request $request)
    {
        $pluginId = $request->input('plugin_id');

        $pluginConfigRecord = DB::table('config')->where('name', 'plugin')->first();
        $pluginConfig = json_dec($pluginConfigRecord->vars, true);

        foreach ($pluginConfig['list'] as $configuredPluginId => $_plugin) {
            if ($configuredPluginId == $pluginId) {
                $pluginConfig['list'][$configuredPluginId]['status'] = 'activated';

                break;
            }
        }

        DB::table('config')->where('name', 'plugin')->update([
            'vars' => json_enc($pluginConfig),
        ]);

        return redirect()->route('__safe_mode.dashboard')->with('ok', 'complete');
    }
}
