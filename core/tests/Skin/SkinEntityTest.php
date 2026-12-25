<?php

/**
 * Class SkinEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Skin;

use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\SkinEntity;

/**
 * Class SkinEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinEntityTest extends TestCase
{
    public function test_getters(): void
    {
        $entity = new SkinEntity(new TestSkin());

        $this->assertNull($entity->getTitle());
        $this->assertNull($entity->getDescription());
        $this->assertEquals('screenshot', $entity->getScreenshot());
        $this->assertEquals('http://foo.bar', $entity->getSettingsURI());
    }

    public function test_supports(): void
    {
        $entity = new SkinEntity(new TestSkin());

        $this->assertTrue($entity->supportDesktop());
        $this->assertTrue($entity->supportMobile());
        $this->assertTrue($entity->support('desktop'));
        $this->assertTrue($entity->support('mobile'));
    }

    public function test_get_skin_preserves_runtime_state(): void
    {
        $entity = new SkinEntity(new TestSkin());

        $entity->setting(['label' => 'Changed']);

        $this->assertSame(['label' => 'Changed'], $entity->getSkin()->setting());
    }

    public function test_to_array(): void
    {
        $entity = new SkinEntity(new TestSkin());

        $this->assertEquals(
            [
                'id' => 'test.skin',
                'title' => null,
                'class' => 'Xpressengine\Tests\Skin\TestSkin',
                'description' => null,
                'screenshot' => 'screenshot',
            ],
            $entity->toArray(),
        );
    }
}
