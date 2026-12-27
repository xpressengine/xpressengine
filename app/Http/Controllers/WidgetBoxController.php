<?php

/**
 * Class WidgetBoxController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeDB;
use App\Facades\XePresenter;
use App\Facades\XeTheme;
use App\Http\Requests\WidgetBox\CreateWidgetBoxRequest;
use App\Http\Requests\WidgetBox\StoreWidgetBoxRequest;
use App\Http\Requests\WidgetBox\WidgetBoxContentRequest;
use App\Http\Requests\WidgetBox\WidgetBoxPermissionRequest;
use Exception;
use Illuminate\Support\Facades\Gate;
use JsonException;
use RuntimeException;
use Throwable;
use Xpressengine\Permission\PermissionSupport;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Exceptions\IDAlreadyExistsException;
use Xpressengine\Widget\Exceptions\IDNotFoundException;
use Xpressengine\Widget\Exceptions\InvalidIDException;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxController extends Controller
{
    use PermissionSupport;

    /**
     * Show the create form for the new widget box.
     *
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @param FrontendHandler $frontend FrontendHandler instance
     *
     * @return Presentable
     *
     * @throws IDAlreadyExistsException
     */
    public function create(CreateWidgetBoxRequest $request, WidgetBoxHandler $handler, FrontendHandler $frontend)
    {
        $id = $request->widgetBoxId();

        $widgetbox = $handler->find($id);

        if ($widgetbox) {
            throw new IDAlreadyExistsException;
        }

        $frontend->css('assets/vendor/bootstrap/css/bootstrap.min.css')->loadAsync();

        return api_render('widgetbox.create', ['id' => $id]);
    }

    /**
     * Store the new widget box.
     *
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     *
     * @return Presentable
     *
     * @throws IDAlreadyExistsException
     * @throws IDNotFoundException
     * @throws InvalidIDException
     */
    public function store(StoreWidgetBoxRequest $request, WidgetBoxHandler $handler)
    {
        $inputs = $request->validated();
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
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @param string $id identifier
     *
     * @return Presentable
     */
    public function edit(WidgetBoxHandler $handler, $id)
    {
        $widgetbox = $this->authorizedWidgetBox($handler, $id);

        XeTheme::selectBlankTheme();

        return XePresenter::makeAll('widgetbox.edit', [
            'widgetbox' => $widgetbox,
            'permission' => Gate::allows(WidgetBoxPolicy::MANAGE_PERMISSIONS, $widgetbox) ?
                array_merge(
                    $this->getPermArguments('widgetbox.'.$id, ['edit'])['edit'],
                    ['mode' => null],
                ) :
                null,
            'presenters' => $handler->getPresenters(),
        ]);
    }

    /**
     * Update contents of the widget box.
     *
     * @param WidgetBoxHandler $handler WidgetBoxHandler instance
     * @param string $id identifier
     *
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
                    WidgetBoxField::CONTENT => $request->content(),
                    WidgetBoxField::OPTIONS => array_merge(
                        $request->options(),
                        [WidgetBoxField::PRESENTER => $this->resolvePresenterClass(
                            $handler,
                            $request->presenter(),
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
     *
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
     *
     * @return Presentable
     *
     * @throws AccessDeniedHttpException
     * @throws JsonException
     * @throws Throwable
     */
    public function preview(WidgetBoxContentRequest $request, WidgetParser $parser, WidgetBoxHandler $handler)
    {
        $presenterClass = $this->resolvePresenterClass(
            $handler,
            $request->presenter(),
        );
        $presenter = new $presenterClass(
            $request->content(),
            $request->options(),
        );

        $requestUser = $request->user();
        $parserUser = $requestUser instanceof UserInterface ? $requestUser : null;

        $content = $parser->parseXml($presenter->render(), $parserUser);

        return XePresenter::makeApi(['content' => $content]);
    }

    /**
     * Save the permission information for the widget box.
     *
     * @param string $id identifier
     *
     * @return Presentable
     */
    public function storePermission(WidgetBoxPermissionRequest $request, WidgetBoxHandler $handler, $id)
    {
        $box = $this->authorizedWidgetBox($handler, $id, WidgetBoxPolicy::MANAGE_PERMISSIONS);
        $this->permissionRegisterArray(
            $request->validated(),
            'widgetbox.'.$box->getKey(),
            WidgetBoxPermissionRequest::ABILITIES,
        );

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
