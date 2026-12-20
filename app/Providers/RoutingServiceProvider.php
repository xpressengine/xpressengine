<?php

/**
 * RoutingServiceProvider.php
 *
 * PHP version 7
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Providers;

use Closure;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Routing\Matching\HostValidator;
use Illuminate\Routing\Matching\MethodValidator;
use Illuminate\Routing\Matching\SchemeValidator;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Routing\InstanceRoute;
use Xpressengine\Routing\ModuleValidator;
use Xpressengine\Routing\Repositories\CacheDecorator;
use Xpressengine\Routing\Repositories\DatabaseRouteRepository;
use Xpressengine\Routing\Repositories\MemoryDecorator;
use Xpressengine\Routing\RouteCollection;
use Xpressengine\Routing\RouteRepository;
use Xpressengine\Routing\UriValidator;

/**
 * Class RoutingServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class RoutingServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot()
    {
        $validator = Route::getValidators()['module'];
        $validator->boot($this->app['xe.router'], $this->app['xe.site']);

        $this->app['events']->listen(RouteMatched::class, function (RouteMatched $event) use ($validator) {
            $module = $event->route->getAction('module');
            $instanceConfig = InstanceConfig::instance();

            if ($instanceConfig->getTheme() !== null) {
                $this->app['xe.theme']->selectTheme(null);
            }

            $instanceConfig->reset();

            $siteKey = $this->app['xe.site']->getCurrentSiteKey();
            $menu = $this->app['xe.menu'];
            $instanceRoute = $module === null ? null : $validator->getInstanceRoute($event->request);

            if ($instanceRoute !== null && $instanceRoute->module === $module) {
                $item = $menu->items()->find($instanceRoute->instance_id);

                if ($item !== null && $item->site_key === $siteKey) {
                    $instanceConfig->setInstanceId($instanceRoute->instance_id);
                    $instanceConfig->setModule($module);
                    $instanceConfig->setUrl($instanceRoute->url);
                    $instanceConfig->setMenuItem($item);
                    $instanceConfig->addSelectedInstanceId($instanceRoute->instance_id);

                    $menuConfig = $menu->getMenuItemTheme($item);
                    $theme = $menuConfig?->get($event->request->isMobile() ? 'mobileTheme' : 'desktopTheme');

                    if ($theme !== null && $theme !== '') {
                        $instanceConfig->setTheme($theme);
                        $this->app['xe.theme']->selectTheme($theme);
                    }
                }
            }

            $requestUrl = $event->request->getSchemeAndHttpHost().$event->request->getRequestUri();
            $selectedMenuItems = $menu->items()->fetchByUrl($requestUrl)->whereStrict('site_key', $siteKey);

            if ($selectedMenuItems->isNotEmpty() === true) {
                $selectedMenuItemIds = $selectedMenuItems->pluck('id')->toArray();

                if (in_array($instanceConfig->getInstanceId(), $selectedMenuItemIds, true) === false) {
                    $instanceConfig->removeSelectedInstanceId($instanceConfig->getInstanceId());
                }

                $instanceConfig->addSelectedInstanceId($selectedMenuItemIds);
            }
        });
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(RouteRepository::class, function ($app) {
            $repo = new DatabaseRouteRepository($app['config'], InstanceRoute::class);

            if ($app['config']['app.debug'] !== true) {
                $repo = new CacheDecorator($repo, $app['cache.store']);
            }

            return new MemoryDecorator($repo);
        });

        $this->app->alias(RouteRepository::class, 'xe.router');

        /*
         * RouteServiceProvider 가 우선 boot 되기때문에
         * boot 가 아닌 register 에서 처리
         */
        $this->setNewRouteValidator();
        $this->registerMacro($this->app['router']);
        $this->registerRouteCollection($this->app['router']);
    }

    /**
     * Set New Route Validator
     *
     * Route 를 등록하고 matching 하는 과정에서 판별할 수 있는 validator 를 추가하는 부분
     * 특이점을 가지는 Xe 가 등록하는 Route 를 판별하기 위해서 Validator 를 추가함
     *
     * @return void
     */
    public function setNewRouteValidator()
    {
        Route::$validators = [
            'method' => new MethodValidator,
            'scheme' => new SchemeValidator,
            'host' => new HostValidator,
            'uri' => new UriValidator,
            'module' => new ModuleValidator,
        ];
    }

    /**
     * Register Route Macro
     * XE 구동에 필요한 Route Macro 들을 등록해준다.
     *
     * @param Router $router to register macro
     *
     * @return void
     */
    public function registerMacro(Router $router)
    {
        $this->registerFixedMacro($router);
        $this->registerSettingsMacro($router);
        $this->registerInstanceMacro($router);

    }

    /**
     * Register Router Macro called Settings
     * settings 로 호출할 수 있는 Router 매크로를 등록하여
     * 관리자 ui 의 진입경로를 일관되게 유지할 수 있다.
     *
     * @param Router $router to register macro
     *
     * @return void
     */
    protected function registerSettingsMacro(Router $router)
    {
        $manageMacro = function ($key, Closure $callback, $routeOptions = null) {

            $key = str_replace('.', '/', $key);

            $attributes = [
                'prefix' => config('xe.routing.settingsPrefix').'/'.$key,
                'middleware' => [
                    'web',
                    'settings',
                ],
            ];

            if ($routeOptions !== null and is_array($routeOptions)) {
                $routeOptions = array_except($routeOptions, ['prefix']);
                $attributes = array_merge($attributes, $routeOptions);
            }

            $this->group($attributes, $callback);
        };

        $router->macro('settings', $manageMacro);
    }

    /**
     * Register Router Macro called Fixed
     * fixed 로 호출할 수 있는 Router 매크로를 등록하여
     * 플러그인 고유한 URL 을 가져갈 수 있도록 한다.
     *
     * @param Router $router to register macro
     *
     * @return void
     */
    protected function registerFixedMacro(Router $router)
    {
        $fixedMacro = function ($key, Closure $callback, $routeOptions = null) {

            $newKey = str_replace('@', '/', $key);

            $attributes = [
                'prefix' => config('xe.routing.fixedPrefix').'/'.$newKey,
                'middleware' => ['web'],
            ];

            if ($routeOptions !== null and is_array($routeOptions)) {
                $routeOptions = array_except($routeOptions, ['prefix']);
                $attributes = array_merge($attributes, $routeOptions);
            }

            $this->group($attributes, $callback);
        };

        $router->macro('fixed', $fixedMacro);
    }

    /**
     * Register Router Macro called Instance
     * 플러그인에에서 등록한 route pattern 형태로 등록하여 instance route 를 찾을 수 있도록 하는
     * 매크로 등록
     *
     * @param Router $router to register macro
     * @return void
     */
    protected function registerInstanceMacro(Router $router)
    {
        // Router가 매크로를 호출마다 다시 바인딩해도 같은 앱에서는 순번을 공유한다.
        $nextGroup = static function () {
            static $seq = 0;

            return ++$seq;
        };

        $instanceMacro = function ($key, Closure $callback, ?array $routeOptions = null) use ($nextGroup) {
            $pattern = '{instanceGroup'.$nextGroup().'}';

            $attributes = [
                'prefix' => $pattern,
                'module' => $key,
                'middleware' => [
                    'web',
                    'access',
                ],
            ];

            if ($routeOptions) {
                $attributes = array_merge(array_except($routeOptions, [
                    'prefix',
                    'middleware',
                ]), $attributes);

                if (isset($routeOptions['middleware'])) {
                    $attributes['middleware'] = array_merge(
                        (array) $routeOptions['middleware'],
                        $attributes['middleware'],
                    );
                }
            }

            $router = $this;

            app('events')->listen('booted.plugins', function () use ($router, $attributes, $callback) {
                $router->group($attributes, $callback);
            });
        };

        $router->macro('instance', $instanceMacro);

    }

    /**
     * Register the route collection to the router.
     *
     * @param Router $router to register macro
     * @return void
     */
    protected function registerRouteCollection(Router $router)
    {
        $router->setRoutes(new RouteCollection);

        // HTTP에서 route:cache를 호출해도 캐시를 만드는 새 앱은 콘솔 커널로 부팅한다.
        if ($this->app->resolved(ConsoleKernel::class)) {
            $this->app['events']->listen('booting.plugins', static function () use ($router) {
                $router->getRoutes()->snapshotCacheableRoutes();
            });
        }
    }
}
