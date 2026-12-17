<?php

/**
 * RouteServiceProvider.php
 *
 * PHP version 7
 *
 * @category    Providers
 * @package     App\Providers
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace App\Providers;

use Blade;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;
use Xpressengine\Routing\RouteCollection;

/**
 * Class RouteServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
class RouteServiceProvider extends ServiceProvider
{
    /**
     * 기존 action('Controller@method') 호출과 API 라우트의 기본 네임스페이스다.
     *
     * @var string
     */
    protected $namespace = 'App\Http\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        $this->extendBlade();
    }

    /**
     * Define the routes for the application.
     *
     * @return void
     */
    public function map()
    {
        $this->mapApiRoutes();

        $this->mapWebRoutes();
    }

    /**
     * 플러그인이 부팅되기 전에 XE의 모듈 검증과 관리자 메뉴 조회를 복원한다.
     */
    protected function loadCachedRoutes()
    {
        parent::loadCachedRoutes();

        $this->app->booted(function () {
            $router = $this->app['router'];
            $routes = new RouteCollection;

            foreach ($router->getRoutes() as $route) {
                $routes->add($route);
            }

            $router->setRoutes($routes);
        });
    }

    /**
     * Define the "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     *
     * @return void
     */
    protected function mapWebRoutes()
    {
        Route::middleware('web')->group(base_path('routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     *
     * @return void
     */
    protected function mapApiRoutes()
    {
        Route::prefix('api')
            ->middleware('api')
            ->namespace($this->namespace)
            ->group(base_path('routes/api.php'));
    }

    /**
     * Add the directive for blade template.
     *
     * @return void
     */
    protected function extendBlade()
    {
        Blade::directive(
            'expose_route',
            function ($expression) {
                return "<?php expose_route({$expression}); ?>";
            },
        );

        Blade::directive(
            'expose_instance_route',
            function ($expression) {
                return "<?php expose_instance_route({$expression}); ?>";
            },
        );
    }
}
