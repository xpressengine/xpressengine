<?php

/**
 * Class SkinFactoryTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use stdClass;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\Exceptions\InvalidSkinClassException;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinFactory;

/**
 * Class SkinFactoryTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinFactoryTest extends TestCase
{
    public function test_make_skin_component(): void
    {
        $factory = new SkinFactory(new Container());

        $skin = $factory->make(SkinFactoryTestSkin::class, ['foo' => 'bar']);

        $this->assertInstanceOf(SkinFactoryTestSkin::class, $skin);
        $this->assertSame(['foo' => 'bar'], $skin->setting());
    }

    public function test_make_rejects_invalid_skin_class(): void
    {
        $factory = new SkinFactory(new Container());

        $this->expectException(InvalidSkinClassException::class);

        $factory->make(stdClass::class);
    }

    public function test_skin_entity_factory_wraps_skin_component(): void
    {
        $factory = new SkinEntityFactory(
            new SkinFactory(new Container()),
        );

        $skinEntity = $factory->make(SkinFactoryTestSkin::class, ['foo' => 'bar']);

        $this->assertSame('module/a/skin/test', $skinEntity->getId());
        $this->assertSame(SkinFactoryTestSkin::class, $skinEntity->getClass());
        $this->assertSame(['foo' => 'bar'], $skinEntity->setting());
    }

    public function test_skin_entity_factory_makes_many_entities(): void
    {
        $factory = new SkinEntityFactory(
            new SkinFactory(new Container()),
        );

        $skins = $factory->makeMany([
            'module/a/skin/test' => SkinFactoryTestSkin::class,
        ]);

        $this->assertCount(1, $skins);
        $this->assertArrayHasKey('module/a/skin/test', $skins);
        $this->assertSame(
            SkinFactoryTestSkin::class,
            $skins['module/a/skin/test']->getClass(),
        );
    }
}

/**
 * Class SkinFactoryTestSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinFactoryTestSkin extends AbstractSkin
{
    protected static $id = 'module/a/skin/test';

    protected static bool $supportDesktop = true;

    protected static bool $supportMobile = true;
}
