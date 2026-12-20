<?php

/**
 * Class ModuleValidatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Routing;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Routing\InstanceRoute;
use Xpressengine\Routing\ModuleValidator;
use Xpressengine\Routing\RouteRepository;
use Xpressengine\Site\SiteHandler;

/**
 * Class ModuleValidatorTest
 *
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 *
 * @link        https://www.xpressengine.com/
 */
final class ModuleValidatorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * testHomeStaticRouteUri
     *
     * @return void
     */
    public function testHomeStaticRouteUri()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator;
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')->with(1)->andReturn('home');

        $route->shouldReceive('uri')->andReturn('');
        $route->shouldReceive('getAction')->andReturn([]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * testRootNotMatchUri
     *
     * @return void
     */
    public function testRootUriMismatch()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator;
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')->with(1)->andReturn(null);

        $route->shouldReceive('uri')->andReturn('{instanceGroup}');
        $route->shouldReceive('getAction')->andReturn([
            'module' => 'module/pluginB@page',
        ]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(false, $result);
    }

    /**
     * testRootMatchUri
     *
     * @return void
     */
    public function testRootMatchUri()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator;
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')->with(1)->andReturn(null);

        $route->shouldReceive('uri')->andReturn('{instanceGroup}');
        $route->shouldReceive('getAction')->andReturn([
            'as' => 'test.root.match',
            'module' => 'module/xpressengine@board',
        ]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertTrue($result);
    }

    /**
     * testAboutUsNotMatchUri
     *
     * @return void
     */
    public function testAboutUsUriMismatch()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator;
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')->with(1)->andReturn('aboutus');

        $route->shouldReceive('uri')->andReturn('{module_pluginB_page}');
        $route->shouldReceive('getAction')->andReturn([
            'module' => 'module/pluginB@page',
        ]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * testAboutUsNotMatchUriNoModuleAttr
     *
     * @return void
     */
    public function testAboutUsUriMismatchWithoutModule()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator;
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')->with(1)->andReturn('home');

        $route->shouldReceive('uri')->andReturn('{module_pluginB_page}');
        $route->shouldReceive('getAction')->andReturn([]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * testBoardMatchUri
     *
     * @return void
     */
    public function testBoardMatchUri()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator;
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')->with(1)->andReturn('board');

        $route->shouldReceive('getAction')->andReturn([
            'as' => 'test.root.match',
            'module' => 'module/pluginB@page',
        ]);

        $route->shouldReceive('uri')->andReturn('freeboard');
        $route->shouldReceive('setAction')->andReturn($route);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    private function getMocks()
    {
        /** @var SiteHandler&MockInterface $siteHandler */
        $siteHandler = m::mock(SiteHandler::class);
        $siteHandler->shouldReceive('getCurrentSiteKey')
            ->andReturn('default');
        $siteHandler->shouldReceive('getHomeInstanceId')
            ->andReturn('home');

        $homeRoute = new InstanceRoute;
        $homeRoute->setRawAttributes([
            'site_key' => 'default',
            'module' => 'module/xpressengine@board',
        ]);

        /** @var RouteRepository&MockInterface $routeRepo */
        $routeRepo = m::mock(RouteRepository::class);
        $routeRepo->shouldReceive('findByInstanceId')
            ->with('home')
            ->andReturn($homeRoute);

        return [
            $routeRepo,
            $siteHandler,
            m::mock('Illuminate\Routing\Route'),
            m::mock('Illuminate\Http\Request'),
        ];
    }
}
