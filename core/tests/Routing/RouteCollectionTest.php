<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Routing;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\UrlGenerator;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Routing\RouteCollection;

/**
 * Class RouteCollectionTest
 *
 * @package Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class RouteCollectionTest extends TestCase
{
    /**
     * @var
     */
    protected $route;

    /**
     * @var
     */
    protected $routeCollection;

    /**
     * tearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        m::close();
    }

    /**
     * testRouteAddLookup
     *
     * @return void
     */
    public function testRouteAddLookup()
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

        $collection = new RouteCollection;

        $collection->add($route);

        $sourceRoute = $collection->getByModule('module/pluginB@page');
        $settingMenuRoutes = $collection->getSettingsMenuRoutes();

        $this->assertEquals('http://xe3.dev', $sourceRoute->getDomain());
        $this->assertEquals('/', $sourceRoute->uri());
        $this->assertEquals(['get'], $sourceRoute->methods());

        $this->assertEquals(1, sizeof($settingMenuRoutes));
        $this->assertEquals($route, $settingMenuRoutes[0]);

        m::close();
    }

    /**
     * testRouteAddLookupNoSource
     *
     * @return void
     */
    public function testRouteAddLookupNoSource()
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

        $collection = new RouteCollection;

        $collection->add($route);

        $sourceRoute = $collection->getByName('test.root.match');

        $this->assertEquals('http://xe3.dev', $sourceRoute->getDomain());
        $this->assertEquals('/', $sourceRoute->uri());
        $this->assertEquals(['get'], $sourceRoute->methods());

        m::close();
    }

    public function testFirstNameAndControllerSurviveLookupRefresh(): void
    {
        $routes = new RouteCollection;

        $first = $routes->add(new Route('GET', 'users', [
            'as' => 'users',
            'uses' => 'UserController@index',
            'controller' => 'UserController@index',
        ]));

        $routes->add(new Route('POST', 'users/search', [
            'as' => 'users',
            'uses' => 'UserController@index',
            'controller' => '\\UserController@index',
        ]));

        $this->assertSame($first, $routes->getByName('users'));
        $this->assertSame($first, $routes->getByAction('UserController@index'));

        $routes->refreshNameLookups();
        $routes->refreshActionLookups();

        $this->assertSame($first, $routes->getByName('users'));
        $this->assertSame($first, $routes->getByAction('UserController@index'));
    }

    public function testModuleNamesStayScopedAcrossRefreshAndFluentNaming(): void
    {
        $routes = new RouteCollection;
        $urls = new UrlGenerator($routes, Request::create('https://xe.test'));

        $board = $routes->add(new Route('GET', '{instanceGroup1}/posts', [
            'module' => 'board',
            'as' => 'index',
            'uses' => 'BoardController@index',
        ]));

        $routes->add(new Route('GET', '{instanceGroup2}/pages', [
            'module' => 'page',
            'uses' => 'PageController@index',
        ]))->name('index');
        $routes->add(new Route('POST', '{instanceGroup1}/posts', [
            'module' => 'board',
            'as' => 'index',
            'uses' => 'BoardController@store',
        ]));

        $this->assertSame($board, $routes->getByName('board.index'));
        $routes->refreshNameLookups();

        $this->assertNull($routes->getByName('index'));
        $this->assertSame($board, $routes->getByName('board.index'));
        $this->assertSame('/news/posts', $urls->route('board.index', ['news'], false));
        $this->assertSame('/about/pages', $urls->route('page.index', ['about'], false));
    }

    public function testDomainRoutesSurviveLookupRefreshAndSharedCache(): void
    {
        $routes = new RouteCollection;
        $fallback = $routes->add(new Route('GET', 'settings', [
            'as' => 'settings',
            'uses' => 'DashboardController@index',
        ]));
        $admin = $routes->add((new Route('GET', 'settings', [
            'as' => 'dashboard',
            'uses' => 'AdminController@index',
            'module' => 'admin',
            'settings_menu' => 'dashboard',
        ]))->domain('admin.xe.test'));

        $routes->refreshNameLookups();
        $routes->snapshotCacheableRoutes();

        $this->assertSame($admin, $routes->match(Request::create('https://admin.xe.test/settings')));
        $this->assertSame($fallback, $routes->match(Request::create('https://xe.test/settings')));
        $this->assertSame($admin, $routes->getByName('admin.dashboard'));
        $this->assertSame($admin, $routes->getByModule('admin'));
        $this->assertSame([$admin], $routes->getSettingsMenuRoutes());
        $this->assertSame('admin.xe.test', $routes->compile()['attributes']['dashboard']['action']['domain']);
    }

    public function testSharedCacheExcludesSiteSpecificPluginRoutes(): void
    {
        $routes = new RouteCollection;
        $routes->add(new Route('GET', 'settings', [
            'as' => 'settings',
            'uses' => 'DashboardController@index',
        ]));
        $routes->snapshotCacheableRoutes();
        $routes->add(new Route('GET', '{instanceGroup1}', [
            'module' => 'page',
            'as' => 'index',
            'uses' => 'PageController@index',
        ]));
        $routes->add(new Route('GET', '{instanceGroup2}', [
            'module' => 'board',
            'as' => 'index',
            'uses' => 'BoardController@index',
        ]));

        $this->assertSame(['settings'], array_keys($routes->compile()['attributes']));
        $this->assertSame('{instanceGroup2}', $routes->getByName('board.index')->uri());
    }

    /**
     * setUp
     *
     * @return void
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
