<?php

/**
 * Class TrashController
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
use App\Facades\XeTrash;
use App\Http\Requests\CleanTrashRequest;
use Illuminate\Http\RedirectResponse;
use Xpressengine\Presenter\Presentable;

/**
 * Class TrashController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TrashController extends Controller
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
    public function clean(CleanTrashRequest $request)
    {
        $ids = $request->basketIds();

        $baskets = array_values(array_filter(
            XeTrash::gets(),
            static fn ($basket) => in_array($basket, $ids),
        ));

        // TrashManager treats an empty selection as a request to clean every bin.
        if ($baskets !== []) {
            XeTrash::clean($baskets);
        }

        $redirect = $request->redirectUrl();

        return filled($redirect) ? redirect($redirect) : redirect()->route('manage.trash.index');
    }
}
