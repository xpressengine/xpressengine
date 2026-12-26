<?php

/**
 * Class RouteCollectionTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Routing;

use App\Providers\RoutingServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Foundation\Application;
use Xpressengine\Routing\RouteCollection;

/**
 * Class RouteCollectionTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RouteCollectionTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_route_add_lookup(): void
    {
        /**
         * @var RouteCollection $collection;
         */
        $route = m::mock('Illuminate\Routing\Route');

        $route->shouldReceive('getDomain')->andReturn('http://xe3.dev');
        $route->shouldReceive('uri')->andReturn('/');
        $route->shouldReceive('methods')->andReturn(['get']);

        $route->shouldReceive('getAction')->andReturn([
            'as' => 'test.root.match',
            'module' => 'module/pluginB@page',
            'controller' => 'UserController@index',
            'settings_menu' => 'setting_1',
        ]);

        $collection = new RouteCollection();

        $collection->add($route);

        $sourceRoute = $collection->getByModule('module/pluginB@page');
        $settingMenuRoutes = $collection->getSettingsMenuRoutes();

        $this->assertEquals('http://xe3.dev', $sourceRoute->getDomain());
        $this->assertEquals('/', $sourceRoute->uri());
        $this->assertEquals(['get'], $sourceRoute->methods());

        $this->assertEquals(1, sizeof($settingMenuRoutes));
        $this->assertEquals($route, $settingMenuRoutes[0]);
    }

    public function test_route_add_lookup_no_source(): void
    {
        /**
         * @var RouteCollection $collection;
         */
        $route = m::mock('Illuminate\Routing\Route');

        $route->shouldReceive('getDomain')->andReturn('http://xe3.dev');
        $route->shouldReceive('uri')->andReturn('/');
        $route->shouldReceive('methods')->andReturn(['get']);

        $route->shouldReceive('getAction')->andReturn([
            'as' => 'test.root.match',
            'controller' => 'UserController@index',
        ]);

        $collection = new RouteCollection();

        $collection->add($route);

        $sourceRoute = $collection->getByName('test.root.match');

        $this->assertEquals('http://xe3.dev', $sourceRoute->getDomain());
        $this->assertEquals('/', $sourceRoute->uri());
        $this->assertEquals(['get'], $sourceRoute->methods());
    }

    public function test_refresh_keeps_first_name_and_action_match(): void
    {
        $routes = new RouteCollection();

        $first = $routes->add(new Route(
            'GET',
            'users',
            [
                'as' => 'users',
                'uses' => 'UserController@index',
                'controller' => 'UserController@index',
            ],
        ));

        $routes->add(new Route(
            'POST',
            'users/search',
            [
                'as' => 'users',
                'uses' => 'UserController@index',
                'controller' => '\\UserController@index',
            ],
        ));

        $this->assertSame($first, $routes->getByName('users'));
        $this->assertSame($first, $routes->getByAction('UserController@index'));

        $routes->refreshNameLookups();
        $routes->refreshActionLookups();

        $this->assertSame($first, $routes->getByName('users'));
        $this->assertSame($first, $routes->getByAction('UserController@index'));
    }

    public function test_fluent_names_keep_module_scope_on_refresh(): void
    {
        $routes = new RouteCollection();
        $urls = new UrlGenerator($routes, Request::create('https://xe.test'));

        $board = $routes->add(new Route(
            'GET',
            '{instanceGroup1}/posts',
            [
                'module' => 'board',
                'as' => 'index',
                'uses' => 'BoardController@index',
            ],
        ));

        $routes->add(new Route(
            'GET',
            '{instanceGroup2}/pages',
            [
                'module' => 'page',
                'uses' => 'PageController@index',
            ],
        ))->name('index');

        $routes->add(new Route(
            'POST',
            '{instanceGroup1}/posts',
            [
                'module' => 'board',
                'as' => 'index',
                'uses' => 'BoardController@store',
            ],
        ));

        $this->assertSame($board, $routes->getByName('board.index'));

        $routes->refreshNameLookups();

        $this->assertNull($routes->getByName('index'));
        $this->assertSame($board, $routes->getByName('board.index'));
        $this->assertSame('/news/posts', $urls->route('board.index', ['news'], false));
        $this->assertSame('/about/pages', $urls->route('page.index', ['about'], false));
    }

    public function test_instance_names_match_module_lookups(): void
    {
        $previous = Container::getInstance();

        try {
            $app = new Application();
            $events = $app->make('events');
            $router = new class ($events, $app) extends Router {
                protected static $macros = [];
            };

            $router->setRoutes($routes = new RouteCollection());
            (new RoutingServiceProvider($app))->registerMacro($router);

            foreach (['board', 'page'] as $module) {
                $router->instance($module, static function (Router $router) {
                    $router->get(
                        '/',
                        [
                            'as' => 'index',
                            'uses' => 'PostsController@index',
                        ],
                    );

                    $router->get('preview', 'PostsController@preview')
                        ->name('preview');
                });
            }

            $events->dispatch('booted.plugins');

            $routes->refreshNameLookups();

            $this->assertSame('board.index', $routes->getByName('board.index')->getName());
            $this->assertTrue($routes->getByName('page.preview')->named('page.*'));
            $this->assertNull($routes->getByName('index'));
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_domain_routes_survive_refresh_and_cache(): void
    {
        $routes = new RouteCollection();
        $fallback = $routes->add(new Route(
            'GET',
            'settings',
            [
                'as' => 'settings',
                'uses' => 'DashboardController@index',
            ],
        ));

        $admin = $routes->add((new Route(
            'GET',
            'settings',
            [
                'as' => 'dashboard',
                'uses' => 'AdminController@index',
                'module' => 'admin',
                'settings_menu' => 'dashboard',
            ],
        ))->domain('admin.xe.test'));

        $routes->refreshNameLookups();
        $routes->snapshotCacheableRoutes();

        $this->assertSame(
            $admin,
            $routes->match(Request::create('https://admin.xe.test/settings')),
        );
        $this->assertSame(
            $fallback,
            $routes->match(Request::create('https://xe.test/settings')),
        );
        $this->assertSame($admin, $routes->getByName('admin.dashboard'));
        $this->assertSame($admin, $routes->getByModule('admin'));
        $this->assertSame([$admin], $routes->getSettingsMenuRoutes());
        $this->assertSame(
            'admin.xe.test',
            $routes->compile()['attributes']['dashboard']['action']['domain'],
        );
    }

    public function test_shared_cache_omits_site_plugin_routes(): void
    {
        $routes = new RouteCollection();
        $routes->add(new Route(
            'GET',
            'settings',
            [
                'as' => 'settings',
                'uses' => 'DashboardController@index',
            ],
        ));

        $routes->snapshotCacheableRoutes();
        $routes->add(new Route(
            'GET',
            '{instanceGroup1}',
            [
                'module' => 'page',
                'as' => 'index',
                'uses' => 'PageController@index',
            ],
        ));

        $routes->add(new Route(
            'GET',
            '{instanceGroup2}',
            [
                'module' => 'board',
                'as' => 'index',
                'uses' => 'BoardController@index',
            ],
        ));

        $this->assertSame(['settings'], array_keys($routes->compile()['attributes']));
        $this->assertSame('{instanceGroup2}', $routes->getByName('board.index')->uri());
    }

    /**
     * setUp
     */
    protected function setUp(): void
    {
        /**
         * @var Route $route
         * @var Request $request
         */
        parent::setUp();
    }
}
