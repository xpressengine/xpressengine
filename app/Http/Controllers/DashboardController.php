<?php

/**
 * DashboardController.php
 *
 * PHP version 7
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use XePresenter;
use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Permission\Grant;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class DashboardController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class DashboardController extends Controller
{
    /**
     * Show the dashboard.
     *
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @return \Xpressengine\Presenter\Presentable
     */
    public function index(WidgetBoxHandler $handler)
    {
        $userId = auth()->id();
        $id = 'dashboard-'.$userId;
        $widgetbox = $handler->find($id);
        $permission = app('xe.permission');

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
                            'content' => $dashboard?->content ?? WidgetboxMigration::getDefaultDashboard(),
                            'options' => $dashboard?->options ?? ['presenter' => XEUIPresenter::class],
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

        return XePresenter::make('settings.dashboard', compact('widgetbox'));
    }

    /**
     * Redirect to dashboard.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function redirect()
    {
        return redirect()->route('settings.dashboard');
    }
}
