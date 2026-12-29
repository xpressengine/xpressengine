<?php

/**
 * Class DatabaseRouteRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Routing;

use Exception;
use Illuminate\Contracts\Config\Repository;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use ReflectionClass;
use Xpressengine\Routing\InstanceRoute;
use Xpressengine\Routing\Repositories\DatabaseRouteRepository;

/**
 * Class DatabaseRouteRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DatabaseRouteRepositoryTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_list_routes()
    {
        [$configs, $model] = $this->getMocks();

        $instance = $this->getMockBuilder(DatabaseRouteRepository::class)
            ->onlyMethods(['createModel'])
            ->setConstructorArgs([$configs, $model])
            ->getMock();

        /** @var stdClass&MockInterface $mockModel */
        $mockModel = m::mock('stdClass');
        $mockModel->shouldReceive('newQuery')->andReturnSelf();
        $mockModel->shouldReceive('get')
            ->once()
            ->andReturn(['route1', 'route2']);

        $instance->expects($this->once())
            ->method('createModel')
            ->willReturn($mockModel);

        $routes = $instance->all();

        $this->assertEquals(2, count($routes));
    }

    public function test_find_by_url_and_site_key()
    {
        [$configs, $model] = $this->getMocks();

        $instance = $this->getMockBuilder(DatabaseRouteRepository::class)
            ->onlyMethods(['createModel'])
            ->setConstructorArgs([$configs, $model])
            ->getMock();

        /** @var stdClass&MockInterface $mockModel */
        $mockModel = m::mock('stdClass');
        $mockModel->shouldReceive('newQuery')->andReturnSelf();
        $mockModel->shouldReceive('where')
            ->once()
            ->with('url', 'board')
            ->andReturnSelf();
        $mockModel->shouldReceive('where')
            ->once()
            ->with('site_key', 'default')
            ->andReturnSelf();
        $mockModel->shouldReceive('first')
            ->once()
            ->andReturn('route');

        $instance->expects($this->once())
            ->method('createModel')
            ->willReturn($mockModel);

        $route = $instance->findByUrlAndSiteKey('board', 'default');

        $this->assertEquals('route', $route);
    }

    public function test_find_by_instance_id()
    {
        [$configs, $model] = $this->getMocks();

        $instance = $this->getMockBuilder(DatabaseRouteRepository::class)
            ->onlyMethods(['createModel'])
            ->setConstructorArgs([$configs, $model])
            ->getMock();

        /** @var stdClass&MockInterface $mockModel */
        $mockModel = m::mock('stdClass');
        $mockModel->shouldReceive('newQuery')->andReturnSelf();
        $mockModel->shouldReceive('where')
            ->once()
            ->with('instance_id', 'abcdefg')
            ->andReturnSelf();
        $mockModel->shouldReceive('first')
            ->once()
            ->andReturn('route');

        $instance->expects($this->once())
            ->method('createModel')
            ->willReturn($mockModel);

        $route = $instance->findByInstanceId('abcdefg');

        $this->assertEquals('route', $route);
    }

    public function test_fetch_by_site_key()
    {
        [$configs, $model] = $this->getMocks();

        $instance = $this->getMockBuilder(DatabaseRouteRepository::class)
            ->onlyMethods(['createModel'])
            ->setConstructorArgs([$configs, $model])
            ->getMock();

        /** @var stdClass&MockInterface $mockModel */
        $mockModel = m::mock('stdClass');
        $mockModel->shouldReceive('newQuery')->andReturnSelf();
        $mockModel->shouldReceive('where')
            ->once()
            ->with('site_key', 'default')
            ->andReturnSelf();
        $mockModel->shouldReceive('get')
            ->once()
            ->andReturn(['route1', 'route2']);

        $instance->expects($this->once())
            ->method('createModel')
            ->willReturn($mockModel);

        $routes = $instance->fetchBySiteKey('default');

        $this->assertEquals(2, count($routes));
    }

    public function test_fetch_by_module()
    {
        [$configs, $model] = $this->getMocks();

        $instance = $this->getMockBuilder(DatabaseRouteRepository::class)
            ->onlyMethods(['createModel'])
            ->setConstructorArgs([$configs, $model])
            ->getMock();

        /** @var stdClass&MockInterface $mockModel */
        $mockModel = m::mock('stdClass');
        $mockModel->shouldReceive('newQuery')->andReturnSelf();
        $mockModel->shouldReceive('where')
            ->once()
            ->with('module', 'module/xe@some')
            ->andReturnSelf();
        $mockModel->shouldReceive('get')
            ->once()
            ->andReturn(['route1', 'route2']);

        $instance->expects($this->once())
            ->method('createModel')
            ->willReturn($mockModel);

        $routes = $instance->fetchByModule('module/xe@some');

        $this->assertEquals(2, count($routes));
    }

    public function test_put_route()
    {
        [$configs, $model] = $this->getMocks();

        $instance = $this->getMockBuilder(DatabaseRouteRepository::class)
            ->onlyMethods(['validateUrl'])
            ->setConstructorArgs([$configs, $model])
            ->getMock();

        /** @var InstanceRoute&MockInterface $mockRoute */
        $mockRoute = m::mock('Xpressengine\Routing\InstanceRoute');
        $mockRoute->shouldReceive('hasMacro')->andReturn(false);
        $mockRoute->shouldReceive('getAttribute')
            ->with('site_key')
            ->andReturn('default');
        $mockRoute->shouldReceive('getAttribute')
            ->with('url')
            ->andReturn('board');
        $mockRoute->shouldReceive('getAttribute')
            ->with('exists')
            ->andReturn(false);
        $mockRoute->shouldReceive('save')->once();

        $instance->expects($this->once())
            ->method('validateUrl')
            ->willReturn(true);

        $instance->put($mockRoute);
    }

    public function test_put_rejects_unusable_route()
    {
        [$configs, $model] = $this->getMocks();

        $instance = $this->getMockBuilder(DatabaseRouteRepository::class)
            ->onlyMethods(['validateUrl'])
            ->setConstructorArgs([$configs, $model])
            ->getMock();

        /** @var InstanceRoute&MockInterface $mockRoute */
        $mockRoute = m::mock('Xpressengine\Routing\InstanceRoute');
        $mockRoute->shouldReceive('hasMacro')->andReturn(false);
        $mockRoute->shouldReceive('getAttribute')
            ->with('site_key')
            ->andReturn('default');
        $mockRoute->shouldReceive('getAttribute')
            ->with('url')
            ->andReturn('board');
        $mockRoute->shouldReceive('getAttribute')
            ->with('exists')
            ->andReturn(false);

        $instance->expects($this->once())
            ->method('validateUrl')
            ->willReturn(false);

        try {
            $instance->put($mockRoute);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Routing\Exceptions\UnusableUrlException',
                $e,
            );
        }
    }

    public function test_validate_url()
    {
        [$configs, $model] = $this->getMocks();

        $instance = $this->getMockBuilder(DatabaseRouteRepository::class)
            ->onlyMethods(['findByUrlAndSiteKey'])
            ->setConstructorArgs([$configs, $model])
            ->getMock();

        $configs->shouldReceive('get')
            ->once()
            ->with('xe.routing')
            ->andReturn([
                'settingsPrefix' => 'settings',
                'fixedPrefix' => 'plugin',
            ]);

        $instance->expects($this->once())
            ->method('findByUrlAndSiteKey')
            ->with('board', 'default')
            ->willReturn(null);

        $result = $this->invokedMethod(
            $instance,
            'validateUrl',
            [
                'default',
                'board',
                true,
            ],
        );

        $this->assertTrue($result);
    }

    /**
     * @return array{
     *     0: Repository&MockInterface,
     *     1: class-string<InstanceRoute>
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Illuminate\Contracts\Config\Repository'),
            'Xpressengine\Routing\InstanceRoute',
        ];
    }

    private function invokedMethod($object, $methodName, $parameters = [])
    {
        $rfc = new ReflectionClass($object);
        $method = $rfc->getMethod($methodName);

        return $method->invokeArgs($object, $parameters);
    }
}
