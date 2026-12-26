<?php

/**
 * Class DefaultSkinStoreTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Skin;

use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Stores\DefaultSkinStore;

/**
 * Class DefaultSkinStoreTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DefaultSkinStoreTest extends TestCase
{
    public function test_get_skin()
    {
        $store = new DefaultSkinStore([
            'module/a' => 'module/a/skin/default',
        ]);

        $this->assertSame('module/a/skin/default', $store->getSkin('module/a'));
        $this->assertNull($store->getSkin('module/b'));
    }

    public function test_set_skin()
    {
        $store = new DefaultSkinStore();

        $store->setSkin('module/a', 'module/a/skin/default');

        $this->assertSame('module/a/skin/default', $store->getSkin('module/a'));
    }

    public function test_get_settings_skin()
    {
        $store = new DefaultSkinStore(
            [],
            [
                'module/a' => 'module/a/settingsSkin/default',
            ],
        );

        $this->assertSame(
            'module/a/settingsSkin/default',
            $store->getSettingsSkin('module/a'),
        );
        $this->assertNull($store->getSettingsSkin('module/b'));
    }

    public function test_set_settings_skin()
    {
        $store = new DefaultSkinStore();

        $store->setSettingsSkin('module/a', 'module/a/settingsSkin/default');

        $this->assertSame(
            'module/a/settingsSkin/default',
            $store->getSettingsSkin('module/a'),
        );
    }
}
