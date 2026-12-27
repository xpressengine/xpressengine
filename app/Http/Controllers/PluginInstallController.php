<?php

/**
 * Class PluginInstallController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeConfig;
use App\Facades\XePresenter;
use App\Http\Requests\Plugin\PluginItemsRequest;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use SensitiveParameterValue;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Presenter\Presentable;

/**
 * Class PluginInstallController
 *
 * Generic plugin marketplace, including legacy search and purchased collections.
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginInstallController extends Controller
{
    /**
     * PluginInstallController constructor.
     */
    public function __construct()
    {
        XePresenter::setSettingsSkinTargetId('plugins');
    }

    /**
     * Show the list of installable plugins.
     *
     * @param PluginProvider $provider PluginProvider instance
     * @param PluginHandler $handler PluginHandler instance
     *
     * @return Presentable
     *
     * @throws HttpException
     */
    public function index(PluginProvider $provider, PluginHandler $handler)
    {
        $componentTypes = $this->getComponentTypes();

        $filter = 'extension';

        $available = extension_loaded('curl') || ini_get('allow_url_fopen');

        $packages = $this->search($provider, ['collection' => $filter], 1);

        $handler->getAllPlugins(true);

        $plugins = $this->paginate($packages, ['filter' => $filter]);

        return XePresenter::make(
            'install.index',
            [
                'plugins' => $plugins,
                'componentTypes' => $componentTypes,
                'handler' => $handler,
                'filter' => $filter,
                'available' => $available,
            ],
        );
    }

    /**
     * Show the list of plugins.
     *
     * @param PluginProvider $provider PluginProvider instance
     * @param PluginHandler $handler PluginHandler instance
     *
     * @return Presentable
     *
     * @throws HttpException
     */
    public function items(
        PluginItemsRequest $request,
        PluginProvider $provider,
        PluginHandler $handler,
    ) {
        $page = $request->page();
        $q = $request->keyword();
        $filter = $request->collectionFilter();
        $site_token = XeConfig::get('plugin')?->get('site_token');
        $pagination = ['filter' => $filter];
        $filters = [];

        foreach (['q' => 'query', 'author' => 'authors', 'tag' => 'tags'] as $key => $field) {
            $value = match ($key) {
                'q' => $q,
                'author' => $request->author(),
                'tag' => $request->tag(),
            };

            if ($value !== null && $value !== '') {
                $filters[$field] = explode(' ', $value);
                $pagination = [$key => $value];
                $filter = $key === 'q' ? 'search' : null;

                break;
            }
        }

        if ($filter === 'purchased') {
            if (! $site_token) {
                $link = route('settings.setting.edit');
                $plugins = new LengthAwarePaginator([], 0, 6, 1);

                $site_error =
                    xe_trans('xe::needSiteTokenToViewListOfPurchased', [
                        'link' => sprintf(
                            '<a href="%s">%s</a>',
                            $link,
                            xe_trans('xe::moveToSetting'),
                        ),
                    ]);

                return api_render('install.items', [
                    'plugins' => $plugins,
                    'filter' => $filter,
                    'site_error' => $site_error,
                ], ['filter' => $filter]);
            }

            try {
                $packages = $provider->purchased($site_token);
            } catch (GuzzleException|HttpException) {
                throw new HttpException(
                    Response::HTTP_BAD_REQUEST,
                    xe_trans('xe::InvalidSiteTokenInformation'),
                );
            }
        } else {
            if (array_key_exists('filter', $pagination)) {
                $filters += ['collection' => $filter, 'order' => null, 'order_type' => null];
            }

            $filters['site_token'] = new SensitiveParameterValue($site_token);
            $packages = $this->search($provider, $filters, $page);
        }
        $plugins = $this->paginate($packages, $pagination);

        $handler->getAllPlugins(true);
        $componentTypes = $this->getComponentTypes();

        return api_render(
            'install.items',
            [
                'plugins' => $plugins,
                'componentTypes' => $componentTypes,
                'q' => $q,
                'handler' => $handler,
                'filter' => $filter,
            ],
            ['filter' => $filter],
        );
    }

    /**
     * Returns the list of component type.
     *
     * @return array
     */
    protected function getComponentTypes()
    {
        return [
            'theme' => xe_trans('xe::theme'),
            'skin' => xe_trans('xe::skin'),
            'settingsSkin' => xe_trans('xe::settingsSkin'),
            'settingsTheme' => xe_trans('xe::settingsTheme'),
            'widget' => xe_trans('xe::widget'),
            'module' => xe_trans('xe::module'),
            'editor' => xe_trans('xe::editor'),
            'editortool' => xe_trans('xe::editorTool'),
            'uiobject' => xe_trans('xe::uiobject'),
            'FieldType' => xe_trans('xe::dynamicField'),
            'FieldSkin' => xe_trans('xe::dynamicFieldSkin'),
        ];
    }

    private function search(PluginProvider $provider, array $filters, int $page): mixed
    {
        try {
            $packages = $provider->search($filters, $page, 6);

            return $packages->items ?? $packages;
        } catch (GuzzleException) {
            // A transport error can include the site token in its query string.
            throw new HttpException(
                Response::HTTP_SERVICE_UNAVAILABLE,
                xe_trans('xe::failToLoadStorePlugins'),
            );
        }
    }

    private function paginate(mixed $packages, array $query): LengthAwarePaginator
    {
        if (! is_array($packages->data ?? null)
            || ! is_numeric($packages->total ?? null)
            || ! is_numeric($packages->per_page ?? null) || $packages->per_page < 1
            || ! is_numeric($packages->current_page ?? null) || $packages->current_page < 1) {
            throw new HttpException(
                Response::HTTP_SERVICE_UNAVAILABLE,
                xe_trans('xe::failToLoadStorePlugins'),
            );
        }

        return (new LengthAwarePaginator(
            $packages->data,
            $packages->total,
            $packages->per_page,
            $packages->current_page,
        ))->setPath(route('settings.plugins.install.items'))->appends($query);
    }
}
