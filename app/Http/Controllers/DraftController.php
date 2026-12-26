<?php

/**
 * Class DraftController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeDraft;
use App\Facades\XePresenter;
use App\Http\Requests\Draft\DraftContentRequest;
use App\Http\Requests\Draft\DraftKeyRequest;
use App\Http\Requests\Draft\UpdateDraftRequest;
use Exception;
use Illuminate\Support\Facades\Auth;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\Models\User;

/**
 * Class DraftController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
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
            $drafts = XeDraft::get($request->draftKey());

            if (filled($drafts)) {
                uasort(
                    $drafts,
                    function ($a, $b) {
                        if ($a->created_at == $b->created_at) {
                            return 0;
                        }

                        return ($a->created_at < $b->created_at) ? 1 : -1;
                    },
                );
            }

            return XePresenter::makeApi($drafts);
        }

        return null;
    }

    /**
     * Store a draft data.
     *
     * @return Presentable
     *
     * @throws Exception
     */
    public function store(DraftContentRequest $request)
    {
        if (! Auth::guest()) {
            $draft = XeDraft::set(
                $request->draftKey(),
                $request->representative(),
                $request->body(),
            );

            return XePresenter::makeApi(['draftId' => $draft?->value('id')]);
        }

        return XePresenter::makeApi(['draftId' => null]);
    }

    /**
     * Update a draft data.
     *
     * @param string $draftId identifier
     *
     * @return Presentable
     */
    public function update(UpdateDraftRequest $request, $draftId)
    {
        if (! $request->ownsDraft) {
            return XePresenter::makeApi(['draftId' => null]);
        }

        $draft = XeDraft::put(
            $draftId,
            $request->representative(),
            $request->body(),
        );

        return XePresenter::makeApi(['draftId' => $draft?->value('id')]);
    }

    /**
     * Delete a draft data.
     *
     * @param string $draftId identifier
     *
     * @return Presentable
     */
    public function destroy($draftId)
    {
        if (Auth::guest() !== true) {
            if ($draft = XeDraft::getById($draftId)) {
                /** @var User $user */
                $user = Auth::user();

                if ($user->getId() == $draft->value('user_id')) {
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
    public function setAuto(DraftContentRequest $request)
    {
        if (Auth::guest() === true) {
            return null;
        }

        $key = $request->draftKey();

        if ($draft = XeDraft::getAuto($key)) {
            XeDraft::put($draft->value('id'), $request->representative(), $request->body());
        } else {
            XeDraft::set($key, $request->representative(), $request->body(), true);
        }

        return null;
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

        if ($draft = XeDraft::getAuto($request->draftKey())) {
            XeDraft::remove($draft);
        }

        return null;
    }
}
