<?php

/**
 * Class StretchCommandTest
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
use Xpressengine\Media\Commands\StretchCommand;
use Xpressengine\Media\Coordinators\Dimension;

/**
 * Class StretchCommandTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StretchCommandTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_name(): void
    {
        $instance = new StretchCommand();

        $this->assertEquals('stretch', $instance->getName());
    }

    public function test_get_method(): void
    {
        $instance = new StretchCommand();

        $this->assertEquals('resize', $instance->getMethod());
    }

    public function test_get_exec_args(): void
    {
        $instance = new StretchCommand();

        /** @var Dimension&MockInterface $dimension */
        $dimension = m::mock('Xpressengine\Media\Coordinators\Dimension');
        $dimension->shouldReceive('getWidth')->andReturn(150);
        $dimension->shouldReceive('getHeight')->andReturn(150);

        $instance->setDimension($dimension);

        $this->assertEquals(
            [
                150,
                150,
            ],
            $instance->getExecArgs(),
        );
    }
}
