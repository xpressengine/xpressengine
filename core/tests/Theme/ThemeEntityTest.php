<?php

/**
 * Class ThemeEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Theme;

use PHPUnit\Framework\TestCase;
use Xpressengine\Theme\ThemeEntity;

/**
 * Class ThemeEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeEntityTest extends TestCase
{
    public function test_getters(): void
    {
        $entity = new ThemeEntity(new TestTheme());

        $this->assertEquals('Test Theme', $entity->getTitle());
        $this->assertEquals('blur~~ blur~~', $entity->getDescription());
        $this->assertEquals(['foo'], $entity->getEditFiles());
        $this->assertEquals('screenshot', $entity->getScreenshot());
        $this->assertEquals('http://foo.bar', $entity->getSettingsURI());
    }

    public function test_supports(): void
    {
        $entity = new ThemeEntity(new TestTheme());

        $this->assertFalse($entity->supportsDeviceMode('desktop'));
        $this->assertTrue($entity->supportsDeviceMode('mobile'));
        $this->assertFalse($entity->supportDesktop());
        $this->assertTrue($entity->supportMobile());
    }

    public function test_get_theme(): void
    {
        $component = new TestTheme();
        $entity = new ThemeEntity($component);

        $this->assertSame($component, $entity->getTheme());
    }

    public function test_to_array(): void
    {
        $entity = new ThemeEntity(new TestTheme());

        $this->assertEquals(
            [
                'id' => 'theme/test@theme',
                'title' => 'Test Theme',
                'class' => 'Xpressengine\Tests\Theme\TestTheme',
                'description' => 'blur~~ blur~~',
                'screenshot' => 'screenshot',
            ],
            $entity->toArray(),
        );
    }
}
