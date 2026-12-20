<?php

/**
 * Class TrashController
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
use App\Facades\XeTrash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Request;
use Xpressengine\Presenter\Presentable;

/**
 * Class TrashController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TrashController extends Controller
{
    /**
     * Show the list.
     *
     * @return Presentable
     */
    public function index()
    {
        $wastes = XeTrash::gets();

        return XePresenter::make('trash.index', [
            'wastes' => $wastes,
        ]);
    }

    /**
     * Empty the trash
     *
     * @return RedirectResponse
     */
    public function clean()
    {
        // id 는 배열로 넘어옴
        $ids = Request::input('ids');

        if (count($ids) == 0) {
            // 에러
        }

        $baskets = [];

        foreach (XeTrash::gets() as $basket) {
            if (in_array($basket, $ids)) {
                $baskets[] = $basket;
            }
        }

        XeTrash::clean($baskets);

        if (Request::input('redirect') != null) {
            return redirect(Request::input('redirect'));
        } else {
            return redirect()->route('manage.trash.index');
        }
    }
}
