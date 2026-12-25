<?php

/**
 * Class SkinSectionTest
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

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Skin\HttpSections\SkinSection as CoreSkinSection;
use Xpressengine\Skin\SkinHandler;

/**
 * Class SkinSectionTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinSectionTest extends TestCase
{
    public function test_legacy_app_wrapper_alias_is_available(): void
    {
        $legacyClass = 'App\\Http\\Sections\\SkinSection';

        $this->assertTrue(class_exists($legacyClass));
        $this->assertSame(
            CoreSkinSection::class,
            (new ReflectionClass($legacyClass))->getName(),
        );
    }

    public function test_legacy_constructor_accepts_target_and_instance_id(): void
    {
        $section = new CoreSkinSection(
            target: 'module/board',
            instanceId: 'board-1',
            skinHandler: $this->createStub(SkinHandler::class),
            frontend: $this->createStub(FrontendHandler::class),
        );

        $this->assertInstanceOf(CoreSkinSection::class, $section);
    }
}
