<?php

/**
 * Class PluginManageController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\Plugin;

use App\Facades\XePresenter;
use App\Http\Controllers\ArtisanBackgroundHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plugin\DownloadPluginsRequest;
use App\Http\Requests\Plugin\MakePluginRequest;
use App\Http\Requests\Plugin\MakeSkinRequest;
use App\Http\Requests\Plugin\MakeThemeRequest;
use App\Http\Requests\Plugin\PluginSelectionRequest;
use App\Http\Requests\Plugin\UploadPluginRequest;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Foundation\Operator;
use Xpressengine\Http\Request;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Support\Exceptions\XpressengineException;

/**
 * Class PluginManageController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginManageController extends Controller
{
    use ArtisanBackgroundHelper;

    /**
     * PluginManageController constructor.
     */
    public function __construct()
    {
        XePresenter::setSettingsSkinTargetId('plugins');

        $this->middleware(function ($request, $next) {
            if (! $request->user()?->isAdmin()) {
                throw new AuthorizationException(xe_trans('xe::accessDenied'));
            }

            return $next($request);
        }, [
            'only' => [
                'getUpload',
                'postUpload',
                'download',
                'renewPlugin',
                // Activation and updates can both run the plugin's installer.
                'activate',
                'putActivatePlugin',
                'putUpdatePlugin',
                'makePlugin',
                'makeTheme',
                'makeSkin',
            ],
        ]);
        $this->middleware(function ($request, $next) {
            if (config('xe.plugin.web_upload_enabled') !== true) {
                throw new AuthorizationException(xe_trans('xe::accessDenied'));
            }

            return $next($request);
        }, ['only' => ['getUpload', 'postUpload']]);
        $this->middleware(function ($request, $next) {
            if (app(Operator::class)->isLocked()) {
                throw new HttpException(422, xe_trans('xe::alreadyProceeding'));
            }

            return $next($request);
        }, ['only' => ['delete', 'postUpload', 'makePlugin', 'download']]);
    }

    /**
     * @param Request $request request
     * @param string $pluginId plugin id
     * @param PluginHandler $pluginHandler plugin handler
     * @param PluginProvider $pluginProvider plugin provider
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection
     */
    public function getDetailPopup(
        Request $request,
        $pluginId,
        PluginHandler $pluginHandler,
        PluginProvider $pluginProvider,
    ) {
        $storePluginItem = $pluginProvider->find($pluginId);
        $pluginEntity = $pluginHandler->getPlugin($pluginId);

        app('xe.frontend')->js('assets/core/xe-ui-component/js/xe-form.js')->load();
        app('xe.frontend')->js('assets/core/xe-ui-component/js/xe-page.js')->load();
        app('xe.frontend')->js('assets/core/plugin/js/plugin-index.js')->after(
            [
                'assets/core/xe-ui-component/js/xe-page.js',
                'assets/core/xe-ui-component/js/xe-form.js',
            ],
        )->load();

        return api_render('common.detail_popup', compact('storePluginItem', 'pluginEntity'));
    }

    /**
     * @param string $pluginId plugin id
     * @param PluginHandler $handler plugin handler
     * @param PluginProvider $provider plugin provider
     *
     * @return Presentable
     */
    public function show($pluginId, PluginHandler $handler, PluginProvider $provider)
    {
        // refresh plugin cache
        $handler->getAllPlugins(true);

        $plugin = $handler->getPlugin($pluginId);

        if ($plugin === null) {
            throw new HttpException(Response::HTTP_NOT_FOUND, xe_trans('xe::pluginNotFound', ['plugin' => $pluginId]));
        }

        $componentTypes = $this->getComponentTypes();

        $provider->sync($plugin);

        $unresolvedComponents = $handler->getUnresolvedComponents($pluginId);

        return XePresenter::make('show', compact('plugin', 'componentTypes', 'unresolvedComponents'));
    }

    /**
     * @param Request $request request
     * @param PluginHandler $handler plugin handler
     *
     * @return mixed
     */
    public function getActivate(Request $request, PluginHandler $handler)
    {
        $pluginIds = $request->query('pluginId');
        $pluginIds = explode(',', $pluginIds);

        $collection = $handler->getAllPlugins(true);
        $plugins = $collection->getList($pluginIds);

        return api_render('manage.activate', compact('plugins'));
    }

    /**
     * @param PluginSelectionRequest $request request
     * @param PluginHandler $handler plugin handler
     * @param InterceptionHandler $interceptionHandler intercept handler
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function activate(PluginSelectionRequest $request, PluginHandler $handler, InterceptionHandler $interceptionHandler)
    {
        $plugins = $this->selectedPlugins($request, $handler);

        try {
            foreach ($plugins as $plugin) {
                if (! $plugin->isActivated()) {
                    $handler->activatePlugin($plugin->getId());
                }
            }

            $interceptionHandler->clearProxies();
        } catch (XpressengineException $e) {
            throw new HttpException(Response::HTTP_FORBIDDEN, $e->getMessage(), $e);
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::pluginActivated'),
        ]);
    }

    /**
     * @param Request $request request
     * @param PluginHandler $handler plugin handler
     *
     * @return mixed
     */
    public function getDeactivate(Request $request, PluginHandler $handler)
    {
        $pluginIds = $request->query('pluginId');
        $pluginIds = explode(',', $pluginIds);

        $collection = $handler->getAllPlugins(true);
        $plugins = $collection->getList($pluginIds);

        return api_render('manage.deactivate', compact('plugins'));
    }

    /**
     * @param PluginSelectionRequest $request request
     * @param PluginHandler $handler plugin handler
     * @param InterceptionHandler $interceptionHandler intercept handler
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function deactivate(PluginSelectionRequest $request, PluginHandler $handler, InterceptionHandler $interceptionHandler)
    {
        $plugins = $this->selectedPlugins($request, $handler);

        try {
            foreach ($plugins as $plugin) {
                if ($plugin->isActivated()) {
                    $handler->deactivatePlugin($plugin->getId());
                }
            }

            $interceptionHandler->clearProxies();
        } catch (XpressengineException $e) {
            throw new HttpException(Response::HTTP_FORBIDDEN, $e->getMessage(), $e);
        }

        return redirect()->back()->with(
            'alert',
            [
                'type' => 'success',
                'message' => xe_trans('xe::pluginDeactivated'),
            ],
        );
    }

    /**
     * @param Request $request request
     * @param PluginHandler $handler plugin handler
     *
     * @return mixed
     */
    public function getDelete(Request $request, PluginHandler $handler)
    {
        $pluginIds = $request->query('pluginId');
        $pluginIds = explode(',', $pluginIds);

        $collection = $handler->getAllPlugins(true);
        $plugins = $collection->getList($pluginIds);

        return api_render('manage.delete', compact('plugins'));
    }

    /**
     * @param PluginSelectionRequest $request request
     * @param PluginHandler $handler plugin handler
     * @param Operator $operator operator
     *
     * @return RedirectResponse
     */
    public function delete(PluginSelectionRequest $request, PluginHandler $handler, Operator $operator)
    {
        $plugins = $this->selectedPlugins($request, $handler);

        $this->runArtisanOperation($operator->setPluginMode(false), 'plugin:uninstall', [
            'plugin' => array_keys($plugins),
            '--force' => $request->boolean('force'),
            '--no-interaction' => true,
        ]);

        return redirect()->route('settings.operation.index')->with(
            'alert',
            [
                'type' => 'success',
                'message' => xe_trans('xe::deletingPlugin'),
            ],
        );
    }

    /**
     * Update plugins.
     *
     * @param DownloadPluginsRequest $request request
     * @param Operator $operator Operator instance
     * @param PluginHandler $handler PluginHandler instance
     * @return RedirectResponse
     */
    public function download(DownloadPluginsRequest $request, Operator $operator, PluginHandler $handler)
    {
        $pluginSelections = $request->validated('plugin', []);
        $plugins = [];

        foreach ($pluginSelections as $id => $pluginSelection) {
            if (array_get($pluginSelection, 'update', false)) {
                if (! $handler->getPlugin($id)) {
                    return back()->with('alert', [
                        'type' => 'danger',
                        'message' => xe_trans('xe::pluginNotFound', ['plugin' => $id]),
                    ]);
                }

                $plugins[$id] = $id.':'.array_get($pluginSelection, 'version');
            }
        }

        if (blank($plugins)) {
            return back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::noPluginsSelected'),
            ]);
        }

        $this->runArtisanOperation($operator->setPluginMode(false), 'plugin:update', [
            'plugin' => $plugins,
            '--no-interaction' => true,
        ]);

        return redirect()->route('settings.operation.index')->with(
            'alert',
            [
                'type' => 'success',
                'message' => xe_trans('xe::downloadingNewVersionPlugin'),
            ],
        );
    }

    /**
     * @param string $pluginId plugin id
     * @param PluginHandler $handler plugin handler
     * @param InterceptionHandler $interceptionHandler intercept handler
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function putActivatePlugin($pluginId, PluginHandler $handler, InterceptionHandler $interceptionHandler)
    {
        try {
            $handler->activatePlugin($pluginId);
            $interceptionHandler->clearProxies();
        } catch (XpressengineException $e) {
            throw new HttpException(Response::HTTP_FORBIDDEN, $e->getMessage(), $e);
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::pluginActivated'),
        ]);
    }

    /**
     * @param string $pluginId plugin id
     * @param PluginHandler $handler plugin handler
     * @param InterceptionHandler $interceptionHandler intercept handler
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function putDeactivatePlugin($pluginId, PluginHandler $handler, InterceptionHandler $interceptionHandler)
    {
        try {
            $handler->deactivatePlugin($pluginId);
            $interceptionHandler->clearProxies();
        } catch (XpressengineException $e) {
            throw new HttpException(Response::HTTP_FORBIDDEN, $e->getMessage(), $e);
        }

        return redirect()->back()->with(
            'alert',
            [
                'type' => 'success',
                'message' => xe_trans('xe::pluginDeactivated'),
            ],
        );
    }

    /**
     * @param string $pluginId plugin id
     * @param PluginHandler $handler plugin handler
     * @param InterceptionHandler $interceptionHandler intercept handler
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function putUpdatePlugin($pluginId, PluginHandler $handler, InterceptionHandler $interceptionHandler)
    {
        try {
            $handler->updatePlugin($pluginId);
            $interceptionHandler->clearProxies();
        } catch (XpressengineException $e) {
            throw new HttpException(Response::HTTP_FORBIDDEN, $e->getMessage(), $e);
        }

        return redirect()->back()->with(
            'alert',
            [
                'type' => 'success',
                'message' => xe_trans('xe::appliedUpdatePlugin'),
            ],
        );
    }

    /**
     * @param PluginHandler $handler plugin handler
     * @param Operator $operator operator
     * @param string $pluginId plugin id
     *
     * @return RedirectResponse
     */
    public function renewPlugin(PluginHandler $handler, Operator $operator, $pluginId)
    {
        if ($operator->isLocked()) {
            throw new HttpException(422, xe_trans('xe::alreadyProceeding'));
        }

        if (! $plugin = $handler->getPlugin($pluginId)) {
            return back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::pluginNotFound', ['plugin' => $pluginId]),
            ]);
        }

        if (! $plugin->isPrivate()) {
            return back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::pluginUnableToDependenciesRenew', ['name' => $pluginId]),
            ]);
        }

        $this->runArtisanOperation($operator->setPrivateMode(false), 'private:update', ['name' => $pluginId]);

        return redirect()->route('settings.operation.index')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::startingOperation'),
            ]);
    }

    /**
     * @param Request $request request
     *
     * @return mixed
     */
    public function getUpload(Request $request)
    {
        $typeName = xe_trans('xe::'.$request->query('type'));

        return api_render('common.upload_popup', ['typeName' => $typeName]);
    }

    /**
     * @param UploadPluginRequest $request request
     * @param PluginHandler $pluginHandler plugin handler
     * @param Operator $operator operator
     *
     * @return RedirectResponse
     */
    public function postUpload(UploadPluginRequest $request, PluginHandler $pluginHandler, Operator $operator)
    {
        $uploadFile = $request->validated('plugin');

        try {
            $pluginName = $pluginHandler->uploadPlugin($uploadFile);

            $this->runArtisanOperation($operator->setPrivateMode(false), 'plugin:private_install', [
                'name' => $pluginName,
                '--no-interaction' => true,
            ]);
        } catch (Exception $e) {
            report($e);

            return back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::msgPluginArchiveInstallFailed'),
            ]);
        }

        return redirect()->route('settings.operation.index')->with(
            'alert',
            [
                'type' => 'success',
                'message' => xe_trans('xe::installingPlugin'),
            ],
        );
    }

    /**
     * Show the create form for the new plugin.
     *
     * @return Presentable
     */
    public function getMakePlugin()
    {
        return api_render('index.make-plugin', []);
    }

    /**
     * Make new plugin.
     *
     * @param MakePluginRequest $request request
     * @return RedirectResponse
     */
    public function makePlugin(MakePluginRequest $request, Operator $operator)
    {
        $parameters = [
            'name' => $request->validated('name'),
            'vendor' => $request->validated('vendor'),
            '--no-interaction' => true,
        ];

        if ($namespace = $request->input('namespace')) {
            $parameters['--namespace'] = $namespace;
        }

        if ($title = $request->input('title')) {
            $parameters['--title'] = $title;
        }

        $this->runArtisanOperation($operator->setPrivateMode(false), 'plugin:make:plugin', $parameters);

        return redirect()->route('settings.operation.index')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::startingOperation'),
            ]);
    }

    /**
     * Show the create form for the new theme.
     *
     * @param PluginHandler $handler PluginHandler instance
     * @return Presentable
     */
    public function getMakeTheme(PluginHandler $handler)
    {
        $collection = $handler->getAllPlugins(true);
        $plugins = $collection->fetchByInstallType('self-installed');

        return api_render('index.make-theme', ['plugins' => $plugins]);
    }

    /**
     * Make new theme.
     *
     * @param MakeThemeRequest $request request
     * @return RedirectResponse
     */
    public function makeTheme(MakeThemeRequest $request)
    {
        $parameters = [
            'plugin' => $request->validated('plugin'),
            'name' => $request->validated('name'),
            '--no-interaction' => true,
        ];

        if ($id = $request->input('id')) {
            $parameters['--id'] = $id;
        }

        if ($path = $request->input('path')) {
            $parameters['--path'] = $path;
        }

        if ($class = $request->input('class')) {
            $parameters['--class'] = $class;
        }

        if ($title = $request->input('title')) {
            $parameters['--title'] = $title;
        }

        if ($description = $request->input('description')) {
            $parameters['--description'] = $description;
        }

        return $this->makeComponent('plugin:make:theme', $parameters);
    }

    /**
     * Show the create form for the new skin.
     *
     * @param PluginHandler $handler PluginHandler instance
     * @return Presentable
     */
    public function getMakeSkin(PluginHandler $handler)
    {
        $collection = $handler->getAllPlugins(true);
        $plugins = $collection->fetchByInstallType('self-installed');

        $targets = [];

        foreach ([
            'widget',
            'module',
        ] as $type) {
            $targets = $targets + app('xe.register')->get($type);
        }

        return api_render('index.make-skin', [
            'plugins' => $plugins,
            'targets' => $targets,
        ]);
    }

    /**
     * Make new skin.
     *
     * @param MakeSkinRequest $request request
     * @return RedirectResponse
     */
    public function makeSkin(MakeSkinRequest $request)
    {
        $parameters = [
            'plugin' => $request->validated('plugin'),
            'name' => $request->validated('name'),
            'target' => $request->validated('target'),
            '--no-interaction' => true,
        ];

        if ($id = $request->input('id')) {
            $parameters['--id'] = $id;
        }

        if ($path = $request->input('path')) {
            $parameters['--path'] = $path;
        }

        if ($class = $request->input('class')) {
            $parameters['--class'] = $class;
        }

        if ($title = $request->input('title')) {
            $parameters['--title'] = $title;
        }

        if ($description = $request->input('description')) {
            $parameters['--description'] = $description;
        }

        return $this->makeComponent('plugin:make:skin', $parameters);
    }

    /**
     * @return array
     */
    protected function getComponentTypes()
    {
        $componentTypes = [
            'theme' => xe_trans('xe::theme'),
            'skin' => xe_trans('xe::skin'),
            'settingsSkin' => xe_trans('xe::settingsSkin'),
            'settingsTheme' => xe_trans('xe::settingsTheme'),
            'widget' => xe_trans('xe::widget'),
            'module' => xe_trans('xe::module'),
            'editor' => xe_trans('xe::editor'),
            'editortool' => xe_trans('xe::editorTool'),
            'uiobject' => xe_trans('xe::uiobject'),
            'fieldType' => xe_trans('xe::dynamicField'),
            'fieldSkin' => xe_trans('xe::dynamicFieldSkin'),
            'toggleMenu' => xe_trans('xe::toggleMenu'),
        ];

        return $componentTypes;
    }

    private function selectedPlugins(PluginSelectionRequest $request, PluginHandler $handler): array
    {
        $pluginIds = $request->validated('pluginId');
        $plugins = $handler->getAllPlugins(true)->getList($pluginIds);

        // getList omits unknown IDs. Check the whole selection before changing any plugin.
        foreach ($pluginIds as $id) {
            if (! isset($plugins[$id])) {
                throw new HttpException(422, xe_trans('xe::pluginNotFound', ['plugin' => $id]));
            }
        }

        return $plugins;
    }

    private function makeComponent(string $command, array $parameters)
    {
        if (Artisan::call($command, $parameters) !== 0) {
            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::failed'),
            ]);
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::wasCreated'),
        ]);
    }
}
