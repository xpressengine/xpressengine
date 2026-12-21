<?php

/**
 * Class WidgetBoxController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Facades\XeTheme;
use App\Http\Requests\WidgetBox\StoreWidgetBoxRequest;
use App\Http\Requests\WidgetBox\WidgetBoxContentRequest;
use Exception;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Xpressengine\Http\Request;
use Xpressengine\Permission\PermissionSupport;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Exceptions\IDAlreadyExistsException;
use Xpressengine\Widget\Exceptions\NotFoundWidgetBoxException;
use Xpressengine\Widget\Models\Policies\WidgetBoxPolicy;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\WidgetBoxHandler;
use Xpressengine\Widget\WidgetParser;

/**
 * Class WidgetBoxController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxController extends Controller
{
    use PermissionSupport;

    /**
     * Show the create form for the new widget box.
     *
     * @param Request $request request
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @param FrontendHandler $frontend FrontendHandler instance
     * @return Presentable
     */
    public function create(Request $request, WidgetBoxHandler $handler, FrontendHandler $frontend)
    {
        $id = $request->query('id');

        if (! $request->user()->isAdmin()) {
            throw new AccessDeniedHttpException;
        }

        $widgetbox = $handler->find($id);

        if ($widgetbox) {
            throw new IDAlreadyExistsException;
        }

        $frontend->css('assets/vendor/bootstrap/css/bootstrap.min.css')->loadAsync();

        return api_render('widgetbox.create', compact('id'));
    }

    /**
     * Store the new widget box.
     *
     * @param Request $request request
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @return Presentable
     */
    public function store(Request $request, WidgetBoxHandler $handler)
    {
        if (! $request->user()->isAdmin()) {
            throw new AccessDeniedHttpException;
        }

        $this->validate($request, [
            WidgetBoxField::ID => 'required',
            WidgetBoxField::TITLE => 'required',
        ]);

        $inputs = $request->only([
            WidgetBoxField::ID,
            WidgetBoxField::TITLE,
        ]);

        $widgetbox = $handler->find($inputs[WidgetBoxField::ID]);

        if ($widgetbox) {
            throw new IDAlreadyExistsException;
        }

        $handler->create($inputs);

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans('xe::wasCreated'),
        ]);
    }

    /**
     * Show editable view for the widget box.
     *
     * @param Request $request request
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @param string $id identifier
     * @return Presentable
     */
    public function edit(Request $request, WidgetBoxHandler $handler, $id)
    {
        $widgetbox = $this->authorizedWidgetBox($handler, $id);

        XeTheme::selectBlankTheme();

        return XePresenter::make('widgetbox.edit', [
            'widgetbox' => $widgetbox,
            'permission' => $request->user()->isAdmin() ?
                array_merge($this->getPermArguments('widgetbox.'.$id, ['edit'])['edit'], ['mode' => null]) :
                null,
            'presenters' => $handler->getPresenters(),
        ]);
    }

    /**
     * Update contents of the widget box.
     *
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @param string $id identifier
     * @return Presentable
     *
     * @throws Exception
     */
    public function update(WidgetBoxContentRequest $request, WidgetBoxHandler $handler, $id)
    {
        XeDB::beginTransaction();

        try {
            $widgetBox = $this->authorizedWidgetBox($handler, $id, WidgetBoxPolicy::UPDATE);

            $handler->update(
                $widgetBox,
                [
                    WidgetBoxField::CONTENT => json_dec(request()->originInput('data'), true),
                    WidgetBoxField::OPTIONS => array_merge(
                        $request->input(WidgetBoxField::OPTIONS, []),
                        [WidgetBoxField::PRESENTER => $this->resolvePresenterClass(
                            $handler,
                            $request->validated(WidgetBoxField::PRESENTER),
                        )],
                    ),
                ],
            );
        } catch (Exception $e) {
            XeDB::rollback();

            throw $e;
        }

        XeDB::commit();

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * Get the widget box information by given id
     *
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @param string $id identifier
     * @return Presentable
     *
     * @throws AccessDeniedHttpException widgetbox 편집 권한이 없는 경우
     * @throws NotFoundWidgetBoxException 요청한 widgetbox를 찾을 수 없는 경우
     * @throws SkinNotFoundException 저장된 skin id가 등록되어 있으나 class를 찾을 수 없는 경우
     * @throws RuntimeException XeWidget/XeSkin facade root가 설정되지 않은 경우
     */
    public function code(WidgetBoxHandler $handler, $id)
    {
        $widgetbox = $this->authorizedWidgetBox($handler, $id);

        return XePresenter::makeApi([
            WidgetBoxField::PRESENTER => $widgetbox->getPresenter(),
            'data' => $widgetbox->getEditorData(),
            WidgetBoxField::OPTIONS => $widgetbox->getOptions(),
            WidgetBoxField::SUPPORT_CONTAINER => $widgetbox->isSupportContainer(),
        ]);
    }

    /**
     * Preview the widget box by given id
     *
     * @param WidgetParser $parser WidgetParser instance
     * @param string $id identifier
     * @return Presentable
     */
    public function preview(WidgetBoxContentRequest $request, WidgetParser $parser, WidgetBoxHandler $handler, $id)
    {
        $presenterClass = $this->resolvePresenterClass(
            $handler,
            $request->validated(WidgetBoxField::PRESENTER),
        );
        $presenter = new $presenterClass(
            json_dec(
                request()->originInput('data'),
                true,
            ),
            $request->input(
                WidgetBoxField::OPTIONS,
                [],
            ),
        );

        $requestUser = $request->user();
        $parserUser = $requestUser instanceof UserInterface ? $requestUser : null;

        $content = $parser->parseXml($presenter->render(), $parserUser);

        return XePresenter::makeApi(compact('content'));
    }

    /**
     * Save the permission information for the widget box.
     *
     * @param Request $request request
     * @param string $id identifier
     * @return Presentable
     */
    public function storePermission(Request $request, WidgetBoxHandler $handler, $id)
    {
        $box = $this->authorizedWidgetBox($handler, $id, WidgetBoxPolicy::MANAGE_PERMISSIONS);

        $this->permissionRegister($request, 'widgetbox.'.$box->getKey(), [WidgetBoxPolicy::EDIT]);

        return XePresenter::makeApi([
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    private function authorizedWidgetBox(
        WidgetBoxHandler $handler,
        string $id,
        string $ability = WidgetBoxPolicy::EDIT,
    ): WidgetBox {
        $box = $handler->find($id) ?? throw new NotFoundWidgetBoxException;

        if (Gate::denies($ability, $box)) {
            throw new AccessDeniedHttpException;
        }

        return $box;
    }

    private function resolvePresenterClass(WidgetBoxHandler $handler, mixed $presenterClass): string
    {
        if (! is_string($presenterClass)) {
            throw new AccessDeniedHttpException;
        }

        $presenterClass = ltrim(trim($presenterClass), '\\');

        if (! in_array($presenterClass, $handler->getPresenters(), true)) {
            throw new AccessDeniedHttpException;
        }

        return $presenterClass;
    }
}
