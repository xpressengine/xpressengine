<?php

/**
 * Class PluginManageController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\Plugin;

use App\Facades\XeFrontend;
use App\Facades\XePresenter;
use App\Http\Controllers\ArtisanBackgroundHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plugin\DownloadPluginsRequest;
use App\Http\Requests\Plugin\MakePluginRequest;
use App\Http\Requests\Plugin\MakeSkinRequest;
use App\Http\Requests\Plugin\MakeThemeRequest;
use App\Http\Requests\Plugin\PluginConfirmationRequest;
use App\Http\Requests\Plugin\PluginSelectionRequest;
use App\Http\Requests\Plugin\UploadPluginRequest;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Foundation\Operator;
use Xpressengine\Http\Request;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Plugin\Dependencies\PluginDeactivator;
use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;
use Xpressengine\Plugin\Dependencies\PluginDependencyGuard;
use Xpressengine\Plugin\Exceptions\PluginDependencyException;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginManageController extends Controller
{
    use ArtisanBackgroundHelper;

    public function __construct(private readonly Operator $operator)
    {
        XePresenter::setSettingsSkinTargetId(
            'plugins',
        );

        $this->middleware(
            function ($request, $next) {
                if (! $request->user()?->isAdmin()) {
                    throw new AuthorizationException(
                        xe_trans('xe::accessDenied'),
                    );
                }

                return $next($request);
            },
            [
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
            ]
        );

        $this->middleware(
            function ($request, $next) {
                if (config('xe.plugin.web_upload_enabled') !== true) {
                    throw new AuthorizationException(
                        xe_trans('xe::accessDenied'),
                    );
                }

                return $next($request);
            },
            [
                'only' => [
                    'getUpload',
                    'postUpload',
                ],
            ]
        );

        $this->middleware(
            function ($request, $next) {
                if ($this->operator->isLocked()) {
                    throw new HttpException(422, xe_trans('xe::alreadyProceeding'));
                }

                return $next($request);
            },
            [
                'only' => [
                    'delete',
                    'postUpload',
                    'makePlugin',
                    'download',
                ],
            ]
        );
    }

    /**
     * @param  string  $pluginId  plugin id
     * @param  PluginHandler  $pluginHandler  plugin handler
     * @param  PluginProvider  $pluginProvider  plugin provider
     *
     * @return mixed
     *
     * @throws GuzzleException
     * @throws HttpException
     */
    public function getDetailPopup(
        $pluginId,
        PluginHandler $pluginHandler,
        PluginProvider $pluginProvider,
    ) {
        $storePluginItem = $pluginProvider->find($pluginId);
        $pluginEntity = $pluginHandler->getPlugin($pluginId);

        if ($storePluginItem === null && $pluginEntity === null) {
            throw new HttpException(
                Response::HTTP_NOT_FOUND,
                xe_trans('xe::pluginNotFound', ['plugin' => $pluginId]),
            );
        }

        if ($pluginEntity !== null) {
            XePresenter::share(
                'dependencyGraph',
                new PluginDependencyGraph($pluginHandler->getPlugins()),
            );
        }

        XeFrontend::js('assets/core/xe-ui-component/js/xe-form.js')->load();
        XeFrontend::js('assets/core/xe-ui-component/js/xe-page.js')->load();
        XeFrontend::js('assets/core/plugin/js/plugin-index.js')->after(
            [
                'assets/core/xe-ui-component/js/xe-page.js',
                'assets/core/xe-ui-component/js/xe-form.js',
            ],
        )->load();

        return api_render('common.detail_popup', [
            'storePluginItem' => $storePluginItem,
            'pluginEntity' => $pluginEntity,
        ]);
    }

    /**
     * @param  string  $pluginId  plugin id
     * @param  PluginHandler  $handler  plugin handler
     * @param  PluginProvider  $provider  plugin provider
     *
     * @return Presentable
     * @throws GuzzleException
     * @throws HttpException
     */
    public function show($pluginId, PluginHandler $handler, PluginProvider $provider)
    {
        // refresh plugin cache
        $handler->getAllPlugins(true);

        $plugin = $handler->getPlugin($pluginId);

        if ($plugin === null) {
            throw new HttpException(
                Response::HTTP_NOT_FOUND,
                xe_trans('xe::pluginNotFound', ['plugin' => $pluginId])
            );
        }

        $componentTypes = $this->getComponentTypes();

        $provider->sync($plugin);

        $unresolvedComponents = $handler->getUnresolvedComponents($pluginId);

        XePresenter::share(
            'dependencyGraph',
            new PluginDependencyGraph($handler->getPlugins()),
        );

        return XePresenter::make('show', [
            'plugin' => $plugin,
            'componentTypes' => $componentTypes,
            'unresolvedComponents' => $unresolvedComponents,
        ]);
    }

    /**
     * @param  PluginHandler  $handler  plugin handler
     *
     * @return mixed
     */
    public function getActivate(PluginConfirmationRequest $request, PluginHandler $handler)
    {
        return $this->confirmSelection($request, $handler, 'activate');
    }

    /**
     * @param  PluginHandler  $handler  plugin handler
     * @param  InterceptionHandler  $interceptionHandler  intercept handler
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function activate(
        PluginSelectionRequest $request,
        PluginHandler $handler,
        InterceptionHandler $interceptionHandler
    ) {
        $plugins = $this->selectedPlugins($request, $handler);

        try {
            $this->checkDependencies(
                $handler,
                $plugins,
                'activate',
            );

            foreach ($plugins as $plugin) {
                if (! $plugin->isActivated()) {
                    $handler->activatePlugin($plugin->getId());
                }
            }

            $interceptionHandler->clearProxies();
        } catch (XpressengineException $e) {
            throw new HttpException(
                Response::HTTP_FORBIDDEN,
                $e->getMessage(),
                $e,
            );
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::pluginActivated'),
        ]);
    }

    /**
     * @param  PluginHandler  $handler  plugin handler
     *
     * @return mixed
     */
    public function getDeactivate(PluginConfirmationRequest $request, PluginHandler $handler)
    {
        $plugins = $this->selectedPlugins($request, $handler);

        $plan = (new PluginDeactivator($handler))->preflight(
            $request->pluginIds(),
        );

        $orderedPlugins = [];

        foreach ([...$plan->pending, ...$plan->skipped] as $pluginId) {
            $orderedPlugins[] = $plugins[$pluginId];
        }

        return api_render('manage.deactivate', [
            'plugins' => $orderedPlugins,
            'dependencyError' => $plan->error,
        ]);
    }

    /**
     * @param  PluginHandler  $handler  plugin handler
     * @param  InterceptionHandler  $interceptionHandler  intercept handler
     *
     * @return RedirectResponse
     * @throws Exception
     */
    public function deactivate(
        PluginSelectionRequest $request,
        PluginHandler $handler,
        InterceptionHandler $interceptionHandler
    ) {
        // The selection and dependency state can both change after the dialog opens.
        $plugins = $this->selectedPlugins($request, $handler);

        $result = (new PluginDeactivator($handler))->deactivate(
            array_keys($plugins),
        );

        if ($result->completed !== []) {
            $interceptionHandler->clearProxies();
        }

        if (! $result->succeeded()) {
            throw new HttpException(
                $result->failed === null
                    ? Response::HTTP_FORBIDDEN
                    : Response::HTTP_UNPROCESSABLE_ENTITY,
                $result->message(),
            );
        }

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => $result->message(),
        ]);
    }

    /**
     * @param  PluginHandler  $handler  plugin handler
     *
     * @return mixed
     */
    public function getDelete(PluginConfirmationRequest $request, PluginHandler $handler)
    {
        return $this->confirmSelection($request, $handler, 'delete');
    }

    /**
     * @param  PluginHandler  $handler  plugin handler
     *
     * @return RedirectResponse
     * @throws HttpException
     */
    public function delete(PluginSelectionRequest $request, PluginHandler $handler)
    {
        $plugins = $this->selectedPlugins($request, $handler);

        try {
            $this->checkDependencies(
                $handler,
                $plugins,
                'delete',
            );
        } catch (PluginDependencyException $e) {
            throw new HttpException(
                Response::HTTP_FORBIDDEN,
                $e->getMessage(),
                $e,
            );
        }

        $this->runArtisanOperation($this->operator->setPluginMode(false), 'plugin:uninstall', [
            'plugin' => array_keys($plugins),
            '--force' => $request->forceDeletion(),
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
     * @param  PluginHandler  $handler  PluginHandler instance
     * @return RedirectResponse
     */
    public function download(DownloadPluginsRequest $request, PluginHandler $handler)
    {
        $pluginSelections = $request->pluginSelections();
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

        $this->runArtisanOperation($this->operator->setPluginMode(false), 'plugin:update', [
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
     * @param  string  $pluginId  plugin id
     * @param  PluginHandler  $handler  plugin handler
     * @param  InterceptionHandler  $interceptionHandler  intercept handler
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
     * @param  string  $pluginId  plugin id
     * @param  PluginHandler  $handler  plugin handler
     * @param  InterceptionHandler  $interceptionHandler  intercept handler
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
     * @param  string  $pluginId  plugin id
     * @param  PluginHandler  $handler  plugin handler
     * @param  InterceptionHandler  $interceptionHandler  intercept handler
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
     * @param  PluginHandler  $handler  plugin handler
     * @param  string  $pluginId  plugin id
     *
     * @return RedirectResponse
     * @throws HttpException
     */
    public function renewPlugin(PluginHandler $handler, $pluginId)
    {
        if ($this->operator->isLocked()) {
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

        $this->runArtisanOperation(
            $this->operator->setPrivateMode(false),
            'private:update',
            ['name' => $pluginId]
        );

        return redirect()->route('settings.operation.index')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::startingOperation'),
            ]);
    }

    /**
     * @return mixed
     */
    public function getUpload(Request $request)
    {
        return api_render(
            'common.upload_popup',
            ['typeName' => xe_trans('xe::'.$request->query('type'))]
        );
    }

    /**
     * @param  PluginHandler  $pluginHandler  plugin handler
     *
     * @return RedirectResponse
     */
    public function postUpload(UploadPluginRequest $request, PluginHandler $pluginHandler)
    {
        $uploadFile = $request->pluginArchive();

        try {
            $pluginName = $pluginHandler->uploadPlugin($uploadFile);

            $this->runArtisanOperation($this->operator->setPrivateMode(false), 'plugin:private_install', [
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
     * @return RedirectResponse
     */
    public function makePlugin(MakePluginRequest $request)
    {
        $parameters = [
            'name' => $request->pluginName(),
            'vendor' => $request->vendorName(),
            '--no-interaction' => true,
        ];

        if ($namespace = $request->pluginNamespace()) {
            $parameters['--namespace'] = $namespace;
        }

        if ($title = $request->title()) {
            $parameters['--title'] = $title;
        }

        $this->runArtisanOperation(
            $this->operator->setPrivateMode(false),
            'plugin:make:plugin',
            $parameters
        );

        return redirect()->route('settings.operation.index')
            ->with('alert', [
                'type' => 'success',
                'message' => xe_trans('xe::startingOperation'),
            ]);
    }

    /**
     * Show the create form for the new theme.
     *
     * @param  PluginHandler  $handler  PluginHandler instance
     * @return Presentable
     */
    public function getMakeTheme(PluginHandler $handler)
    {
        $collection = $handler->getAllPlugins(true);

        $plugins = $collection->fetchByInstallType('self-installed');

        return api_render('index.make-theme', [
            'plugins' => $plugins,
        ]);
    }

    /**
     * Make new theme.
     *
     * @return RedirectResponse
     */
    public function makeTheme(MakeThemeRequest $request)
    {
        $parameters = [
            'plugin' => $request->pluginId(),
            'name' => $request->themeName(),
            '--no-interaction' => true,
        ];

        if ($id = $request->componentId()) {
            $parameters['--id'] = $id;
        }

        if ($path = $request->componentPath()) {
            $parameters['--path'] = $path;
        }

        if ($class = $request->className()) {
            $parameters['--class'] = $class;
        }

        if ($title = $request->title()) {
            $parameters['--title'] = $title;
        }

        if ($description = $request->description()) {
            $parameters['--description'] = $description;
        }

        return $this->makeComponent('plugin:make:theme', $parameters);
    }

    /**
     * Show the create form for the new skin.
     *
     * @param  PluginHandler  $handler  PluginHandler instance
     * @return Presentable
     */
    public function getMakeSkin(PluginHandler $handler)
    {
        $collection = $handler->getAllPlugins(true);
        $plugins = $collection->fetchByInstallType('self-installed');

        $targets = [];

        foreach (
            [
                'widget',
                'module',
            ] as $type
        ) {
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
     * @return RedirectResponse
     */
    public function makeSkin(MakeSkinRequest $request)
    {
        $parameters = [
            'plugin' => $request->pluginId(),
            'name' => $request->skinName(),
            'target' => $request->skinTarget(),
            '--no-interaction' => true,
        ];

        if ($id = $request->componentId()) {
            $parameters['--id'] = $id;
        }

        if ($path = $request->componentPath()) {
            $parameters['--path'] = $path;
        }

        if ($class = $request->className()) {
            $parameters['--class'] = $class;
        }

        if ($title = $request->title()) {
            $parameters['--title'] = $title;
        }

        if ($description = $request->description()) {
            $parameters['--description'] = $description;
        }

        return $this->makeComponent('plugin:make:skin', $parameters);
    }

    /**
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
            'fieldType' => xe_trans('xe::dynamicField'),
            'fieldSkin' => xe_trans('xe::dynamicFieldSkin'),
            'toggleMenu' => xe_trans('xe::toggleMenu'),
        ];
    }

    private function confirmSelection(
        PluginConfirmationRequest $request,
        PluginHandler $handler,
        string $operation,
    ) {
        $plugins = $this->selectedPlugins(
            $request,
            $handler,
        );

        $dependencyError = null;

        try {
            $this->checkDependencies(
                $handler,
                $plugins,
                $operation,
            );
        } catch (PluginDependencyException $e) {
            $dependencyError = $e->getMessage();
        }

        return api_render(
            'manage.'.$operation,
            [
                'plugins' => $plugins,
                'dependencyError' => $dependencyError,
            ],
        );
    }

    private function checkDependencies(
        PluginHandler $handler,
        array $plugins,
        string $operation,
    ): void {
        $guard = new PluginDependencyGuard(
            new PluginDependencyGraph($handler->getPlugins()),
        );

        foreach ($plugins as $pluginId => $plugin) {
            if ($operation === 'delete') {
                $guard->assertCanUninstall($pluginId);
            } elseif ($operation === 'activate' && ! $plugin->isActivated()) {
                $guard->assertCanActivate($pluginId);
            }
        }
    }

    private function selectedPlugins(
        PluginSelectionRequest|PluginConfirmationRequest $request,
        PluginHandler $handler,
    ): array {
        $pluginIds = $request->pluginIds();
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
