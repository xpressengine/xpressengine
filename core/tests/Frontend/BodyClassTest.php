<?php

/**
 * Class BodyClassTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\TestCase;
use ReflectionObject;
use Xpressengine\Presenter\Html\Tags\BodyClass;

/**
 * Class BodyClassTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BodyClassTest extends TestCase
{
    public function test_constructor_stores_the_body_class()
    {
        $tag = new BodyClass('sm');

        $refl = new ReflectionObject($tag);
        $class = $refl->getProperty('class');

        $this->assertEquals('sm', $class->getValue($tag));

        return $tag;
    }

    #[Depends('test_constructor_stores_the_body_class')]
    public function test_output_simple(BodyClass $tag): void
    {
        $output = BodyClass::output();

        $this->assertEquals('sm', $output);
    }

    public function test_unload(): void
    {
        new BodyClass('sm');

        $tag2 = new BodyClass('md');

        $output = BodyClass::output();

        $this->assertEquals('sm md', $output);

        $tag2->unload();

        $output = BodyClass::output();

        $this->assertEquals('sm', $output);
    }
}
