<?php

/**
 * Class ModuleValidatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Routing;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Routing\InstanceRoute;
use Xpressengine\Routing\ModuleValidator;
use Xpressengine\Routing\RouteRepository;
use Xpressengine\Site\SiteHandler;

/**
 * Class ModuleValidatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ModuleValidatorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @return void
     */
    public function test_home_static_route_uri()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator();
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')
            ->with(1)
            ->andReturn('home');

        $route->shouldReceive('uri')->andReturn('');
        $route->shouldReceive('getAction')->andReturn([]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * @return void
     */
    public function test_root_uri_mismatch()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator();
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')
            ->with(1)
            ->andReturn(null);

        $route->shouldReceive('uri')->andReturn('{instanceGroup}');

        $route->shouldReceive('getAction')->andReturn([
            'module' => 'module/pluginB@page',
        ]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(false, $result);
    }

    /**
     * @return void
     */
    public function test_root_match_uri()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator();
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')
            ->with(1)
            ->andReturn(null);

        $route->shouldReceive('uri')->andReturn('{instanceGroup}');

        $route->shouldReceive('getAction')->andReturn([
            'as' => 'test.root.match',
            'module' => 'module/xpressengine@board',
        ]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertTrue($result);
    }

    /**
     * @return void
     */
    public function test_about_us_uri_mismatch()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator();
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')
            ->with(1)
            ->andReturn('aboutus');

        $route->shouldReceive('uri')->andReturn('{module_pluginB_page}');

        $route->shouldReceive('getAction')->andReturn([
            'module' => 'module/pluginB@page',
        ]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * @return void
     */
    public function test_about_us_uri_mismatch_without_module()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator();
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')
            ->with(1)
            ->andReturn('home');

        $route->shouldReceive('uri')->andReturn('{module_pluginB_page}');
        $route->shouldReceive('getAction')->andReturn([]);

        $result = $moduleValidator->matches($route, $request);

        $this->assertEquals(true, $result);
    }

    /**
     * @return void
     */
    public function test_board_match_uri()
    {
        [$routeRepo, $siteHandler, $route, $request] = $this->getMocks();

        $moduleValidator = new ModuleValidator();
        $moduleValidator->boot($routeRepo, $siteHandler);

        $route->shouldReceive('getCompiled')->andReturnSelf();
        $route->shouldReceive('getHostRegex')->andReturnNull();

        $request->shouldReceive('segment')
            ->with(1)
            ->andReturn('board');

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

        $homeRoute = new InstanceRoute();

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
