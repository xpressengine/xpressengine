<?php

/**
 * Class SkinTargetTest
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
use Xpressengine\Skin\Values\SkinTarget;

/**
 * Class SkinTargetTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinTargetTest extends TestCase
{
    public function test_from_target_string_target()
    {
        $target = SkinTarget::fromTarget('module/a');

        $this->assertSame('module/a', $target->primary());
        $this->assertSame('module/a', $target->storeKey());
    }

    public function test_from_target_array_target()
    {
        $target = SkinTarget::fromTarget(['module/a', 'notice']);

        $this->assertSame('module/a', $target->primary());
        $this->assertSame('module/a:notice', $target->storeKey());
    }

    public function test_fills_missing_target_instance()
    {
        $target = SkinTarget::fromTarget(['module/a', null], 'notice');

        $this->assertSame('module/a', $target->primary());
        $this->assertSame('module/a:notice', $target->storeKey());
    }

    public function test_build_store_key()
    {
        $this->assertSame('module/a', SkinTarget::buildStoreKey('module/a'));
        $this->assertSame(
            'module/a:notice',
            SkinTarget::buildStoreKey(['module/a', 'notice']),
        );
        $this->assertSame(
            'module/a:notice',
            SkinTarget::buildStoreKey(['module/a', null], 'notice'),
        );
    }
}
