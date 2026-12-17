<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Routing;

use Illuminate\Database\ConnectionResolverInterface;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Routing\InstanceRoute;

/**
 * Class InstanceRouteTest
 *
 * @package Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class InstanceRouteTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testInstanceRoute()
    {
        $resolver = m::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection->getSchemaBuilder->getColumnListing')
            ->once()->with('instance_route')
            ->andReturn([
                'id',
                'url',
                'module',
                'instance_id',
                'menu_id',
                'site_key',
            ]);
        InstanceRoute::setConnectionResolver($resolver);

        $instanceRoute = new InstanceRoute([
            'id' => 1,
            'instance_id' => 'board',
            'module' => 'module/xpressengine@board',
            'url' => 'freeboard',
            'menu_id' => 'basic',
            'site_key' => 'default',
        ]);

        $this->assertEquals('freeboard', $instanceRoute->url);
        $this->assertEquals('module/xpressengine@board', $instanceRoute->module);
        $this->assertEquals('board', $instanceRoute->instance_id);
        $this->assertEquals('basic', $instanceRoute->menu_id);
        $this->assertEquals('default', $instanceRoute->site_key);
        $this->assertArrayNotHasKey('id', $instanceRoute->getAttributes());
    }
}
