<?php

/**
 * Class PluginController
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
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Foundation\Operator;
use Xpressengine\Http\Request;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Plugin catalog entry points and installation.
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginController extends Controller
{
    use ArtisanBackgroundHelper;

    public function __construct()
    {
        XePresenter::setSettingsSkinTargetId('plugins');
    }

    public function index(): RedirectResponse
    {
        return redirect()->route('settings.extension.install');
    }

    public function install(
        Request $request,
        PluginHandler $handler,
        PluginProvider $provider,
        Operator $operator,
    ): RedirectResponse {
        if ($operator->isLocked()) {
            throw new HttpException(422, xe_trans('xe::alreadyProceeding'));
        }

        $input = $request->validate([
            'pluginId' => 'required|array',
            'pluginId.*' => 'required|string|distinct',
        ], [
            'pluginId.required' => xe_trans('xe::noPluginsSelected'),
        ]);

        $handler->getAllPlugins(true);
        $packages = $provider->findAll($input['pluginId']);
        $pluginIds = array_pluck($packages ?? [], 'plugin_id');

        if (count($pluginIds) !== count($input['pluginId'])) {
            throw new HttpException(422, xe_trans('xe::notFoundPluginFromMarket'));
        }

        foreach ($pluginIds as $pluginId) {
            if (! is_string($pluginId) || blank($pluginId)) {
                throw new HttpException(422, xe_trans('xe::notFoundPluginFromMarket'));
            }
        }

        $this->runArtisanOperation($operator->setPluginMode(false), 'plugin:install', [
            'plugin' => $pluginIds,
            '--no-interaction' => true,
        ]);

        return redirect()->route('settings.operation.index')->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::installingPlugin'),
        ]);
    }
}
