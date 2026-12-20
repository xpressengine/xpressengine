<?php

/**
 * Class AbstractThemeTest
 *
 * @category    Theme
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Theme\Constructs;

require_once 'TestTheme.php';

function asset($value)
{
    return $value;
}

namespace Xpressengine\Tests\Theme;

use PHPUnit\Framework\TestCase;

/**
 * Class AbstractThemeTest
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AbstractThemeTest extends TestCase
{
    public function testGetTitle(): void
    {
        $theme = new TestTheme;

        $this->assertEquals('Test Theme', $theme->getTitle());
    }

    public function testGetScreenshot(): void
    {
        $theme = new TestTheme;

        $this->assertEquals('screenshot', $theme->getScreenshot());
    }

    public function testGetEditFiles(): void
    {
        $theme = new TestTheme;

        $this->assertEquals(['foo'], $theme->getEditFiles());
    }
}
