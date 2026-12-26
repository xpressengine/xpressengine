<?php

/**
 * Class SkinController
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
use App\Http\Requests\Plugin\SkinRequest;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Skin\SkinHandler;

/**
 * Class SkinController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinController extends Controller
{
    /**
     * Set the skin to the target instance
     *
     * @return Presentable
     *
     * @throws BindingResolutionException
     * @throws NotFoundHttpException
     */
    public function putAssign(SkinRequest $request, SkinHandler $skinHandler)
    {
        $skinInstanceId = $request->skinInstanceId();
        $skinId = $request->skinId();

        $skin = $skinHandler->get($skinId);
        abort_if($skin === null, 404);

        $skinHandler->assign($skinInstanceId, $skin, $request->assignmentMode());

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
     * @param SkinHandler $skinHandler SkinHandler instance
     *
     * @return Presentable
     *
     * @throws BindingResolutionException
     * @throws SkinNotFoundException
     * @throws Throwable
     */
    public function getSetting(SkinRequest $request, SkinHandler $skinHandler)
    {
        $skinInstanceId = $request->skinInstanceId();
        $skinId = $request->skinId();

        $view = $skinHandler->renderSettingSkin($skinId, $skinInstanceId);

        return api_render('skin.setting', [
            'skinId' => $skinId,
            'skinInstanceId' => $skinInstanceId,
            'view' => $view,
        ]);
    }

    /**
     * Save the setting for the skin of instance.
     *
     * @param SkinHandler $skinHandler SkinHandler instance
     *
     * @return Response
     *
     * @throws BindingResolutionException
     * @throws NotFoundHttpException
     */
    public function postSetting(SkinRequest $request, SkinHandler $skinHandler)
    {
        $skinInstanceId = $request->skinInstanceId();
        $skinId = $request->skinId();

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
