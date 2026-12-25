<?php

/**
 * Class WidenCommandTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Media;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Media\Commands\WidenCommand;
use Xpressengine\Media\Coordinators\Dimension;

/**
 * Class WidenCommandTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidenCommandTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_name(): void
    {
        $instance = new WidenCommand();

        $this->assertEquals('widen', $instance->getName());
    }

    public function test_get_method(): void
    {
        $instance = new WidenCommand();

        $this->assertEquals('widen', $instance->getMethod());
    }

    public function test_get_exec_args(): void
    {
        $instance = new WidenCommand();

        /** @var Dimension&MockInterface $dimension */
        $dimension = m::mock('Xpressengine\Media\Coordinators\Dimension');
        $dimension->shouldReceive('getWidth')->andReturn(200);

        $instance->setDimension($dimension);

        $this->assertEquals([200], $instance->getExecArgs());
    }
}
