<?php

/**
 * Class SupportInfoTraitTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\SupportInfoTrait;

/**
 * Class SupportInfoTraitTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SupportInfoTraitTest extends TestCase
{
    public function test_declared_metadata_needs_no_file_and_remains_isolated(): void
    {
        $this->assertSame('First', FirstDeclaredInfo::info('name'));
        $this->assertSame('Second', SecondDeclaredInfo::info('name'));
        $this->assertSame('First', FirstDeclaredInfo::info('name'));
        $this->assertSame('fallback', FirstDeclaredInfo::info('missing', 'fallback'));
        $this->assertTrue(FirstDeclaredInfo::supportDesktop());
        $this->assertFalse(FirstDeclaredInfo::supportMobile());
    }
}

/**
 * Class DeclaredInfoBase
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DeclaredInfoBase
{
    use SupportInfoTrait;
}

/**
 * Class FirstDeclaredInfo
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FirstDeclaredInfo extends DeclaredInfoBase
{
    protected static $info = [
        'name' => 'First',
        'support' => [
            'desktop' => true,
        ],
    ];
}

/**
 * Class SecondDeclaredInfo
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SecondDeclaredInfo extends DeclaredInfoBase
{
    protected static $info = ['name' => 'Second'];
}
