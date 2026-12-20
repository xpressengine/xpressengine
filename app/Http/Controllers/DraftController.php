<?php

/**
 * Class DraftController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeDraft;
use App\Facades\XePresenter;
use Exception;
use Illuminate\Support\Facades\Auth;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\UserInterface;

/**
 * Class DraftController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DraftController extends Controller
{
    /**
     * Show registered the draft data.
     *
     * @param Request $request request
     * @return Presentable
     */
    public function index(Request $request)
    {
        if (Auth::guest() !== true) {
            $drafts = XeDraft::get($request->query('key'));

            if (filled($drafts)) {
                uasort($drafts, function ($a, $b) {
                    if ($a->created_at == $b->created_at) {
                        return 0;
                    }

                    return ($a->created_at < $b->created_at) ? 1 : -1;
                });
            }

            return XePresenter::makeApi($drafts);
        }
    }

    /**
     * Store a draft data.
     *
     * @param Request $request request
     * @return Presentable
     * @throws Exception
     */
    public function store(Request $request)
    {
        if (Auth::guest() !== true) {
            $etc = $request->except([
                '_token',
                'key',
                'rep',
            ]);
            $draft = XeDraft::set($request->input('key'), $request->input($request->input('rep')), $etc);

            return XePresenter::makeApi(['draftId' => $draft->id]);
        }

        return XePresenter::makeApi(['draftId' => null]);
    }

    /**
     * Update a draft data.
     *
     * @param Request $request request
     * @param string $draftId identifier
     * @return Presentable
     */
    public function update(Request $request, $draftId)
    {
        if (Auth::guest() !== true) {
            if ($old = XeDraft::getById($draftId)) {
                /** @var UserInterface $user */
                $user = Auth::user();

                if ($old->user_id == $user->getId()) {
                    $etc = $request->except([
                        '_token',
                        'rep',
                    ]);
                    $draft = XeDraft::put($draftId, $request->input($request->input('rep')), $etc);

                    return XePresenter::makeApi(['draftId' => $draft->id]);
                }
            }
        }

        return XePresenter::makeApi(['draftId' => null]);
    }

    /**
     * Delete a draft data.
     *
     * @param string $draftId identifier
     * @return Presentable
     */
    public function destroy($draftId)
    {
        if (Auth::guest() !== true) {
            if ($draft = XeDraft::getById($draftId)) {
                /** @var UserInterface $user */
                $user = Auth::user();

                if ($user->getId() == $draft->user_id) {
                    XeDraft::remove($draft);
                }
            }
        }

        return XePresenter::makeApi(['result' => true]);
    }

    /**
     * Store a draft data by automatic request.
     *
     * @param Request $request request
     * @return null
     */
    public function setAuto(Request $request)
    {
        if (Auth::guest() === true) {
            return null;
        }

        $etc = $request->except([
            '_token',
            'key',
            'rep',
        ]);

        if ($draft = XeDraft::getAuto($request->input('key'))) {
            XeDraft::put($draft->id, $request->input($request->input('rep')), $etc);
        } else {
            XeDraft::set($request->input('key'), $request->input($request->input('rep')), $etc, true);
        }
    }

    /**
     * Delete a draft data of automatic registered.
     *
     * @param Request $request request
     * @return null
     */
    public function destroyAuto(Request $request)
    {
        if (Auth::guest() === true) {
            return null;
        }

        if ($draft = XeDraft::getAuto($request->input('key'))) {
            XeDraft::remove($draft);
        }
    }
}
