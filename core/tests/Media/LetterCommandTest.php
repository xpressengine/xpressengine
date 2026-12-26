<?php

/**
 * Class LetterCommandTest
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
use Xpressengine\Media\Commands\LetterCommand;
use Xpressengine\Media\Coordinators\Dimension;

/**
 * Class LetterCommandTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LetterCommandTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_name(): void
    {
        $instance = new LetterCommand();

        $this->assertEquals('letter', $instance->getName());
    }

    public function test_get_method(): void
    {
        $instance = new LetterCommand();

        $this->assertEquals('resize', $instance->getMethod());
    }

    public function test_get_exec_args(): void
    {
        $instance = new LetterCommand();

        /** @var Dimension&MockInterface $dimension */
        $dimension = m::mock('Xpressengine\Media\Coordinators\Dimension');
        $dimension->shouldReceive('getWidth')->andReturn(150);
        $dimension->shouldReceive('getHeight')->andReturn(150);

        /** @var Dimension&MockInterface $oriDimension */
        $oriDimension = m::mock('Xpressengine\Media\Coordinators\Dimension');
        $oriDimension->shouldReceive('getWidth')->andReturn(100);
        $oriDimension->shouldReceive('getHeight')->andReturn(200);

        $instance->setDimension($dimension);
        $instance->setOriginDimension($oriDimension);

        $this->assertEquals(
            [
                75,
                150,
            ],
            $instance->getExecArgs(),
        );
    }
}
