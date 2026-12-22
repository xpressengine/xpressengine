<?php

/**
 * Class RouteServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Xpressengine\Routing\RouteCollection;

/**
 * Class RouteServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class RouteServiceProvider extends ServiceProvider
{
    private const string WEB_ROUTES_PATH = 'routes/web.php';

    private const string API_ROUTES_PATH = 'routes/api.php';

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
    public function boot(): void
    {
        parent::boot();

        $this->extendBlade();
    }

    /**
     * Define the routes for the application.
     *
     * @return void
     */
    public function map(): void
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
            $router = $this->app->make('router');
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
    protected function mapWebRoutes(): void
    {
        Route::middleware('web')->group(base_path(path: self::WEB_ROUTES_PATH));
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     *
     * @return void
     */
    protected function mapApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware('api')
            ->namespace($this->namespace)
            ->group(base_path(path: self::API_ROUTES_PATH));
    }

    /**
     * Add the directive for blade template.
     *
     * @return void
     */
    protected function extendBlade(): void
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
