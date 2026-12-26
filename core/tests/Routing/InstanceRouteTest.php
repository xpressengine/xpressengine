<?php

/**
 * Class InstanceRouteTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Routing;

use PHPUnit\Framework\TestCase;
use Xpressengine\Routing\InstanceRoute;

/**
 * Class InstanceRouteTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstanceRouteTest extends TestCase
{
    /**
     * @return void
     */
    public function test_instance_route()
    {
        $instanceRoute = new InstanceRoute();

        $instanceRoute->setRawAttributes(
            [
                'instance_id' => 'board',
                'module' => 'module/xpressengine@board',
                'url' => 'freeboard',
                'menu_id' => 'basic',
                'site_key' => 'default',
            ],
        );

        $this->assertEquals('freeboard', $instanceRoute->url);
        $this->assertEquals('module/xpressengine@board', $instanceRoute->module);
        $this->assertEquals('board', $instanceRoute->instance_id);
        $this->assertEquals('basic', $instanceRoute->menu_id);
        $this->assertEquals('default', $instanceRoute->site_key);
    }
}
