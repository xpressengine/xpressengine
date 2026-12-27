<?php

/**
 * Class DashboardController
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;
use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Permission\Exceptions\PermissionException;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class DashboardController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DashboardController extends Controller
{
    /**
     * Show the dashboard.
     *
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     *
     * @return Presentable
     *
     * @throws PermissionException
     * @throws Throwable
     */
    public function index(WidgetBoxHandler $handler)
    {
        $widgetboxPrefix = 'dashboard-';
        $userId = Auth::id();
        $id = $widgetboxPrefix.$userId;
        $widgetbox = $handler->find($id);
        $permission = app(PermissionHandler::class);

        $grantMissing = ! $permission->get('widgetbox.'.$id);

        if ($widgetbox === null || $grantMissing) {
            $widgetbox = DB::transaction(
                function () use (
                    $handler,
                    $widgetbox,
                    $permission,
                    $grantMissing,
                    $id,
                    $userId,
                ) {
                    if ($widgetbox === null) {
                        $dashboard = $handler->find('dashboard');

                        $widgetbox = $handler->create([
                            'id' => $id,
                            'title' => 'Dashboard',
                            'content' => $dashboard->content ?? WidgetboxMigration::getDefaultDashboard(),
                            'options' => $dashboard->options ?? ['presenter' => XEUIPresenter::class],
                        ]);
                    }

                    if ($grantMissing) {
                        $grant = new Grant;
                        $grant->set('edit', [
                            Grant::RATING_TYPE => Rating::SUPER,
                            Grant::GROUP_TYPE => [],
                            Grant::USER_TYPE => [$userId],
                            Grant::EXCEPT_TYPE => [],
                            Grant::VGROUP_TYPE => [],
                        ]);
                        $permission->register('widgetbox.'.$id, $grant);
                    }

                    return $widgetbox;
                },
            );
        }

        return XePresenter::make('settings.dashboard', [
            'widgetbox' => $widgetbox,
        ]);
    }

    /**
     * Redirect to dashboard.
     *
     * @return RedirectResponse
     */
    public function redirect()
    {
        return redirect()->route('settings.dashboard');
    }
}
