<?php

/**
 * Class SafeModeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\SafeModePluginRequest;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;
use LogicException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Xpressengine\Foundation\Application;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

/**
 * Class SafeModeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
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
        $this->middleware(static function ($request, $next) {
            $guard = self::safeGuard();

            if (! DB::table('user')->useWritePdo()->where('id', $guard->id())
                ->where('rating', Rating::SUPER)->where('status', User::STATUS_ACTIVATED)->exists()) {
                $guard->logout();

                return redirect()->route('__safe_mode.auth');
            }

            return $next($request);
        })->except('auth', 'login', 'logout');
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
     * @return RedirectResponse
     *
     * @throws RouteNotFoundException
     */
    public function login(LoginRequest $request)
    {
        /** @var \Illuminate\Contracts\Auth\StatefulGuard $guard */
        $guard = self::safeGuard();

        if ($guard->attempt(['rating' => Rating::SUPER, 'status' => User::STATUS_ACTIVATED] + $request->validated())) {
            return redirect()->route('__safe_mode.dashboard');
        }

        return redirect()->back();
    }

    /**
     * Log the user out of the application.
     *
     * @return RedirectResponse
     *
     * @throws RouteNotFoundException
     */
    public function logout()
    {
        self::safeGuard()->logout();

        return redirect()->route('__safe_mode.auth');
    }

    /**
     * Show the dashboard for safe mode.
     *
     * @return View
     *
     * @throws JsonException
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
     *
     * @return RedirectResponse
     *
     * @throws RouteNotFoundException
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
     *
     * @throws RouteNotFoundException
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
     * @return RedirectResponse
     *
     * @throws JsonException
     * @throws RouteNotFoundException
     */
    public function doPluginOff(SafeModePluginRequest $request)
    {
        $pluginId = $request->pluginId();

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
     * @return RedirectResponse
     *
     * @throws JsonException
     * @throws RouteNotFoundException
     */
    public function doPluginOn(SafeModePluginRequest $request)
    {
        $pluginId = $request->pluginId();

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

    private static function safeGuard(): StatefulGuard
    {
        $guard = Auth::guard('safe');

        if (! $guard instanceof StatefulGuard) {
            throw new LogicException('Safe mode requires a stateful authentication guard.');
        }

        return $guard;
    }
}
