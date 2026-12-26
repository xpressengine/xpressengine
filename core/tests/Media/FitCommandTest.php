<?php

/**
 * Class FitCommandTest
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
use Xpressengine\Media\Commands\FitCommand;
use Xpressengine\Media\Coordinators\Dimension;

/**
 * Class FitCommandTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FitCommandTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_name(): void
    {
        $instance = new FitCommand();

        $this->assertEquals('fit', $instance->getName());
    }

    public function test_get_method(): void
    {
        $instance = new FitCommand();

        $this->assertEquals('fit', $instance->getMethod());
    }

    public function test_get_exec_args(): void
    {
        $instance = new FitCommand();

        /** @var Dimension&MockInterface $dimension */
        $dimension = m::mock('Xpressengine\Media\Coordinators\Dimension');
        $dimension->shouldReceive('getWidth')->andReturn(100);
        $dimension->shouldReceive('getHeight')->andReturn(200);

        /** @var Dimension&MockInterface $oriDimension */
        $oriDimension = m::mock('Xpressengine\Media\Coordinators\Dimension');
        $oriDimension->shouldReceive('getWidth')->andReturn(150);
        $oriDimension->shouldReceive('getHeight')->andReturn(150);

        $instance->setDimension($dimension);
        $instance->setOriginDimension($oriDimension);
        $instance->setPosition('left');

        $this->assertEquals(
            [
                100,
                150,
                null,
                'left',
            ],
            $instance->getExecArgs(),
        );
    }
}
