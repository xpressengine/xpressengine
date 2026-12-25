<?php

/**
 * Class AbstractThemeTest
 *
 * @category    Theme
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AbstractThemeTest extends TestCase
{
    public function test_get_title(): void
    {
        $theme = new TestTheme();

        $this->assertEquals('Test Theme', $theme->getTitle());
    }

    public function test_get_screenshot(): void
    {
        $theme = new TestTheme();

        $this->assertEquals('screenshot', $theme->getScreenshot());
    }

    public function test_get_edit_files(): void
    {
        $theme = new TestTheme();

        $this->assertEquals(['foo'], $theme->getEditFiles());
    }
}
