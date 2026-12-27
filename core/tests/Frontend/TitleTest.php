<?php

/**
 * Class TitleTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Html\Tags\Title;

/**
 * Class TitleTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TitleTest extends TestCase
{
    public function test_construct_and_output(): void
    {
        new Title('hi');

        $output = Title::output();

        $this->assertEquals('hi', $output);
    }

    public function test_renders_the_initial_title(): void
    {
        new Title('hi');

        Title::init('hello');

        $output = Title::output();

        $this->assertEquals('hello', $output);
    }
}
