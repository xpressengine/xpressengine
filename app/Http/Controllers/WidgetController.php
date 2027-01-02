<?php

/**
 * Class WidgetController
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
use App\Http\Requests\Widget\GenerateWidgetRequest;
use App\Http\Requests\Widget\SetupWidgetRequest;
use App\Http\Requests\Widget\WidgetFormRequest;
use App\Http\Requests\Widget\WidgetQueryRequest;
use Illuminate\Contracts\Container\BindingResolutionException;
use JsonException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use XeLang;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\HttpSections\WidgetSection;
use Xpressengine\Widget\WidgetHandler;
use Xpressengine\Widget\WidgetParser;

/**
 * Class WidgetController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetController extends Controller
{
    /**
     * Show list of widget.
     *
     * @return Presentable
     */
    public function index()
    {
        $widgetSectionView = new WidgetSection('__xe_content');

        return XePresenter::make('widget.index', [
            'widgetSectionView' => $widgetSectionView,
        ]);
    }

    /**
     * Generate custom markup code of the widget.
     *
     * @param WidgetHandler $widgetHandler WidgetHandler instance
     *
     * @return Presentable
     *
     * @throws Throwable
     */
    public function generate(GenerateWidgetRequest $request, WidgetHandler $widgetHandler)
    {
        $inputs = $request->except('_token');
        $widget = $request->widgetId();

        $code = $widgetHandler->generateCode($widget, $inputs);

        return XePresenter::makeApi([
            'code' => $code,
        ]);

    }

    /**
     * Show the skins of the widget.
     *
     * @param SkinHandler $skinHandler SkinHandler instance
     *
     * @return Presentable
     *
     * @throws BindingResolutionException
     */
    public function skin(WidgetQueryRequest $request, SkinHandler $skinHandler)
    {
        $widget = $request->widgetId();
        $skins = $skinHandler->getList($widget);

        return api_render('widget.skins', [
            'widget' => $widget,
            'skins' => $skins,
        ]);
    }

    /**
     * 주어진 위젯과 스킨에 대한 설정 폼을 반환한다.
     *
     * @param WidgetHandler $widgetHandler WidgetHandler instance
     * @param SkinHandler $skinHandler SkinHandler instance
     *
     * @return Presentable
     *
     * @throws BindingResolutionException
     * @throws NotFoundHttpException
     * @throws Throwable
     */
    public function form(
        WidgetFormRequest $request,
        WidgetParser $widgetParser,
        WidgetHandler $widgetHandler,
        SkinHandler $skinHandler,
    ) {
        $widget = $request->widgetId();
        $skinId = $request->skinId();
        $skin = $skinId === null ? null : $skinHandler->get($skinId);
        abort_if($skinId !== null && $skin === null, 404);

        if ($request->skinOnly()) {
            return api_render('widget.skin-settings', [
                'skin' => $skin,
                'skinForm' => $skin?->renderSetting(),
            ]);
        }

        $code = $request->code();
        $localeSelectOptions = $this->getLocaleSelectOptions([]);

        // widget form
        try {
            $inputs = json_dec($code, true);
        } catch (JsonException) {
            $inputs = $widgetParser->parseCode($code);
        }

        $inputs = is_array($inputs) ? $inputs : [];

        $widgetForm = $widgetHandler->setup($widget, $inputs);
        $skinForm = $skin?->renderSetting();

        $title = array_get($inputs, WidgetAttribute::TITLE_PATH, '');
        $activate = array_get($inputs, WidgetAttribute::ACTIVATE_PATH, WidgetAttribute::ACTIVATE);

        return api_render(
            'widget.form',
            [
                'widget' => $widget,
                'skin' => $skin,
                'widgetForm' => $widgetForm,
                'skinForm' => $skinForm,
                'code' => $code,
                'title' => $title,
                'activate' => $activate,
                'localeSelectOptions' => $localeSelectOptions,
            ],
        );
    }

    /**
     * Show inputs for setup by given code.
     *
     * @param WidgetParser $widgetParser WidgetParser instance
     * @param WidgetHandler $widgetHandler WidgetHandler instance
     * @param SkinHandler $skinHandler SkinHandler instance
     *
     * @return Presentable
     *
     * @throws BindingResolutionException
     * @throws HttpException
     * @throws Throwable
     */
    public function setup(
        SetupWidgetRequest $request,
        WidgetParser $widgetParser,
        WidgetHandler $widgetHandler,
        SkinHandler $skinHandler,
    ) {
        $widgetSelector = null;
        $skinSelector = null;

        $code = $request->code();

        try {
            $inputs = json_dec($code, true);
        } catch (JsonException) {
            $inputs = $widgetParser->parseCode($code);
        }

        $inputs = is_array($inputs) ? $inputs : [];

        $widget = WidgetAttribute::getId($inputs);

        abort_unless(is_string($widget) && filled($widget), 422);
        $title = array_get($inputs, WidgetAttribute::TITLE_PATH, '');
        $activate = array_get($inputs, WidgetAttribute::ACTIVATE_PATH, WidgetAttribute::ACTIVATE);

        $locales = WidgetAttribute::getLocales($inputs);
        $localeSelectOptions = $this->getLocaleSelectOptions($locales);

        // widget list
        $widgetList = $widgetHandler->getAll();
        $widgets = [];
        $widgets[''] = xe_trans('xe::selectWidget');

        foreach ($widgetList as $id => $class) {
            $widgets[$id] = $class::getTitle();
        }

        // skin list
        $skins = $skinHandler->getList($widget);

        // widget form
        $widgetForm = $widgetHandler->setup($widget, $inputs);

        // skin form
        $skinId = WidgetAttribute::getSkinId($inputs);
        abort_unless(is_string($skinId) && filled($skinId), 422);
        $skin = $skinHandler->get($skinId);
        abort_if($skin === null, 404);
        $skinForm = $skin->renderSetting($inputs);

        return api_render(
            'widget.setup',
            [
                'widgets' => $widgets,
                'widget' => $widget,
                'title' => $title,
                'activate' => $activate,
                'skins' => $skins,
                'skin' => $skin,
                'widgetSelector' => $widgetSelector,
                'skinSelector' => $skinSelector,
                'widgetForm' => $widgetForm,
                'skinForm' => $skinForm,
                'code' => $code,
                'localeSelectOptions' => $localeSelectOptions,
            ],
        );
    }

    /**
     * Render widget.
     *
     * @param WidgetHandler $widgetHandler WidgetHandler instance
     *
     * @throws Throwable
     */
    public function render(WidgetQueryRequest $request, WidgetHandler $widgetHandler): mixed
    {
        $id = $request->widgetId();
        $args = $request->except('widget');

        return $widgetHandler->render($id, $args);
    }

    private function getLocaleSelectOptions(array $inputLocales): array
    {
        $options = collect(XeLang::getLocales())->mapWithKeys(function (string $locale) use ($inputLocales) {
            return [
                $locale => [
                    'text' => $locale,
                    'value' => $locale,
                    'checked' => in_array($locale, $inputLocales),
                    'selected' => in_array($locale, $inputLocales),
                ],
            ];
        });

        return ['' => '설정 안함'] + $options->all();
    }
}
