<?php

/**
 * Class SkinTargetTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Skin;

use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Values\SkinTarget;

final class SkinTargetTest extends TestCase
{
    public function testFromTargetStringTarget()
    {
        $target = SkinTarget::fromTarget('module/a');

        $this->assertSame('module/a', $target->primary());
        $this->assertSame('module/a', $target->storeKey());
    }

    public function testFromTargetArrayTarget()
    {
        $target = SkinTarget::fromTarget(['module/a', 'notice']);

        $this->assertSame('module/a', $target->primary());
        $this->assertSame('module/a:notice', $target->storeKey());
    }

    public function testFromTargetKeepsExistingInstanceMergeRule()
    {
        $target = SkinTarget::fromTarget(['module/a', null], 'notice');

        $this->assertSame('module/a', $target->primary());
        $this->assertSame('module/a:notice', $target->storeKey());
    }

    public function testBuildStoreKey()
    {
        $this->assertSame('module/a', SkinTarget::buildStoreKey('module/a'));
        $this->assertSame('module/a:notice', SkinTarget::buildStoreKey(['module/a', 'notice']));
        $this->assertSame(
            'module/a:notice',
            SkinTarget::buildStoreKey(['module/a', null], 'notice'),
        );
    }
}
