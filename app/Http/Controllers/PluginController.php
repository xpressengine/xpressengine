<?php

/**
 * Class PluginController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use App\Http\Requests\Plugin\InstallPluginRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class PluginController
 *
 * Plugin catalog entry points and installation.
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginController extends Controller
{
    use ArtisanBackgroundHelper;

    public function __construct(private readonly Operator $operator)
    {
        XePresenter::setSettingsSkinTargetId('plugins');

        $this->middleware(
            function ($request, $next) {
                if (! $request->user()?->isAdmin()) {
                    throw new AuthorizationException(xe_trans('xe::accessDenied'));
                }

                if ($this->operator->isLocked()) {
                    throw new HttpException(
                        statusCode: 422,
                        message: xe_trans('xe::alreadyProceeding'),
                    );
                }

                return $next($request);
            },
            [
                'only' => ['install'],
            ],
        );
    }

    public function index(): RedirectResponse
    {
        return redirect()->route('settings.extension.install');
    }

    public function install(
        InstallPluginRequest $request,
        PluginHandler $handler,
        PluginProvider $provider,
    ): RedirectResponse {
        $selectedPluginIds = $request->pluginIds();

        $handler->getAllPlugins(
            refresh: true,
        );

        $packages = $provider->findAll(
            $selectedPluginIds,
        );

        $pluginIds = array_pluck($packages ?? [], 'plugin_id');

        if (count($pluginIds) !== count($selectedPluginIds)) {
            throw new HttpException(
                statusCode: 422,
                message: xe_trans('xe::notFoundPluginFromMarket'),
            );
        }

        foreach ($pluginIds as $pluginId) {
            if (! is_string($pluginId) || ! preg_match(
                InstallPluginRequest::PLUGIN_ID_PATTERN,
                $pluginId,
            )) {
                throw new HttpException(
                    statusCode: 422,
                    message: xe_trans('xe::notFoundPluginFromMarket'),
                );
            }
        }

        $this->runArtisanOperation($this->operator->setPluginMode(false), 'plugin:install', [
            'plugin' => $pluginIds,
            '--no-interaction' => true,
        ]);

        return redirect()->route('settings.operation.index')->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::installingPlugin'),
        ]);
    }
}
