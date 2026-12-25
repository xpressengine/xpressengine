<?php

/**
 * Class AppSkinLegacyTest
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

/**
 * Class AppSkinLegacyTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AppSkinLegacyTest extends TestCase
{
    public function test_app_skins_extend_constructs_generic_skin(): void
    {
        $this->assertTrue(
            is_subclass_of(
                \App\Skins\Plugin\PluginSettingsSkin::class,
                \Xpressengine\Skin\Constructs\GenericSkin::class,
            ),
        );
        $this->assertTrue(
            is_subclass_of(
                \App\Skins\User\AuthSkin::class,
                \Xpressengine\Skin\Constructs\GenericSkin::class,
            ),
        );
        $this->assertTrue(
            is_subclass_of(
                \App\Skins\User\ProfileSkin::class,
                \Xpressengine\Skin\Constructs\GenericSkin::class,
            ),
        );
        $this->assertTrue(
            is_subclass_of(
                \App\Skins\User\SettingsSkin::class,
                \Xpressengine\Skin\Constructs\GenericSkin::class,
            ),
        );
    }
}
