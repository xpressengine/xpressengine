<?php

/**
 * Class CropCommandTest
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
use Xpressengine\Media\Commands\CropCommand;
use Xpressengine\Media\Coordinators\Dimension;
use Xpressengine\Media\Coordinators\Position;

/**
 * Class CropCommandTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CropCommandTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_name(): void
    {
        $instance = new CropCommand();

        $this->assertEquals('crop', $instance->getName());
    }

    public function test_get_method(): void
    {
        $instance = new CropCommand();

        $this->assertEquals('crop', $instance->getMethod());
    }

    public function test_get_exec_args(): void
    {
        $instance = new CropCommand();

        /** @var Dimension&MockInterface $dimension */
        $dimension = m::mock('Xpressengine\Media\Coordinators\Dimension');
        $dimension->shouldReceive('getWidth')->andReturn(100);
        $dimension->shouldReceive('getHeight')->andReturn(200);

        /** @var Position&MockInterface $position */
        $position = m::mock('Xpressengine\Media\Coordinators\Position');
        $position->shouldReceive('getLeft')->andReturn(10);
        $position->shouldReceive('getTop')->andReturn(20);

        $instance->setDimension($dimension);
        $instance->setPosition($position);

        $this->assertEquals(
            [
                100,
                200,
                10,
                20,
            ],
            $instance->getExecArgs(),
        );
    }
}
