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
use App\Http\Requests\Draft\DraftContentRequest;
use App\Http\Requests\Draft\DraftKeyRequest;
use Exception;
use Illuminate\Support\Facades\Auth;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\Models\User;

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
final class DraftController extends Controller
{
    /**
     * Show registered the draft data.
     *
     * @return Presentable|null
     */
    public function index(DraftKeyRequest $request)
    {
        if (Auth::guest() !== true) {
            $drafts = XeDraft::get($request->validated('key'));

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
     * @return Presentable
     * @throws Exception
     */
    public function store(Request $request)
    {
        if (Auth::guest() !== true) {
            $content = DraftContentRequest::fromRequest($request);
            $draft = XeDraft::set($content->validated('key'), $content->representative(), $content->body());

            return XePresenter::makeApi(['draftId' => $draft->id]);
        }

        return XePresenter::makeApi(['draftId' => null]);
    }

    /**
     * Update a draft data.
     *
     * @param string $draftId identifier
     * @return Presentable
     */
    public function update(Request $request, $draftId)
    {
        if (Auth::guest() !== true) {
            if ($old = XeDraft::getById($draftId)) {
                /** @var User $user */
                $user = Auth::user();

                if ($old->user_id == $user->getId()) {
                    $content = DraftContentRequest::fromRequest($request, updating: true);
                    $draft = XeDraft::put($draftId, $content->representative(), $content->body());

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
                /** @var User $user */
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
     * @return null
     */
    public function setAuto(Request $request)
    {
        if (Auth::guest() === true) {
            return null;
        }

        $content = DraftContentRequest::fromRequest($request);
        $key = $content->validated('key');

        if ($draft = XeDraft::getAuto($key)) {
            XeDraft::put($draft->id, $content->representative(), $content->body());
        } else {
            XeDraft::set($key, $content->representative(), $content->body(), true);
        }
    }

    /**
     * Delete a draft data of automatic registered.
     *
     * @return null
     */
    public function destroyAuto(DraftKeyRequest $request)
    {
        if (Auth::guest() === true) {
            return null;
        }

        if ($draft = XeDraft::getAuto($request->input('key'))) {
            XeDraft::remove($draft);
        }
    }
}
