<?php

/**
 * Class SkinController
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
use Illuminate\Http\Request;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Skin\SkinHandler;

/**
 * Class SkinController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinController extends Controller
{
    /**
     * Set the skin to the target instance
     *
     * @param Request $request request
     * @param SkinHandler $skinHandler SkinHandler
     * @return Presentable
     */
    public function putAssign(Request $request, SkinHandler $skinHandler)
    {
        $this->validate($request, [
            'skinId' => 'required|string',
            'instanceId' => 'required|string',
        ]);

        $skinInstanceId = $request->input('instanceId');
        $skinId = $request->input('skinId');
        $mode = $request->input('mode', 'desktop');

        $skin = $skinHandler->get($skinId);
        abort_if($skin === null, 404);
        abort_unless(is_string($mode), 422);
        $skinHandler->assign($skinInstanceId, $skin, $mode);

        return XePresenter::makeApi(
            [
                'type' => 'success',
                'message' => xe_trans('xe::saved'),
                'skinId' => $skinId,
                'skinTitle' => $skin->getTitle(),
            ],
        );
    }

    /**
     * Show the setting form for the skin of instance.
     *
     * @param Request $request request
     * @param SkinHandler $skinHandler SkinHandler instance
     * @return mixed
     */
    public function getSetting(Request $request, SkinHandler $skinHandler)
    {
        $this->validate($request, [
            'skinId' => 'required|string',
            'instanceId' => 'required|string',
        ]);

        $skinInstanceId = $request->query('instanceId');
        $skinId = $request->query('skinId');

        $view = $skinHandler->renderSettingSkin($skinId, $skinInstanceId);

        return api_render('skin.setting', compact('skinId', 'skinInstanceId', 'view'));
    }

    /**
     * Save the setting for the skin of instance.
     *
     * @param Request $request request
     * @param SkinHandler $skinHandler SkinHandler instance
     * @return Presentable
     */
    public function postSetting(Request $request, SkinHandler $skinHandler)
    {
        $this->validate($request, [
            'skinId' => 'required|string',
            'instanceId' => 'required|string',
        ]);

        $skinInstanceId = $request->input('instanceId');
        $skinId = $request->input('skinId');

        $config = $request->except('instanceId', 'skinId', '_token');

        $skin = $skinHandler->get(
            $skinId,
            $oldConfig = $skinHandler->getConfig($skinInstanceId, $skinId),
        );
        abort_if($skin === null, 404);

        // 각 스킨에게 config값을 전처리 할 기회를 준다.
        $config = $skin->resolveSetting($config);

        $skin->setting(array_merge($oldConfig, $config));

        $skinHandler->saveConfig($skinInstanceId, $skin);

        return response(XePresenter::makeApi(
            [
                'type' => 'success',
                'message' => xe_trans('xe::saved'),
                'skinId' => $skinId,
                'skinTitle' => $skin->getTitle(),
            ],
        )->render())->header('Content-Type', $request->wantsJson() ? 'application/json' : 'text/plain');
    }
}
