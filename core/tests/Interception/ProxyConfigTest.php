<?php

/**
 * Class ProxyConfigTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Interception;

use PHPUnit\Framework\TestCase;
use Xpressengine\Interception\Proxy\ProxyConfig;

/**
 * Class ProxyConfigTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProxyConfigTest extends TestCase
{
    public function test_get_target_methods(): void
    {
        $config = new ProxyConfig('\Xpressengine\Tests\ProxyConfigTest\TestTargetClass');
        $methods = $config->getTargetMethods();

        $methods = array_column($methods, null, 'name');

        $this->assertArrayHasKey('funcA', $methods);
        $this->assertArrayHasKey('funC', $methods);
        $this->assertTrue($methods['funcA']->isPublic());
        $this->assertTrue($methods['funC']->isProtected());
    }

    public function test_get_target_name(): void
    {
        $config = new ProxyConfig('\Xpressengine\Tests\ProxyConfigTest\TestTargetClass');
        $name = $config->getTargetName();

        $this->assertEquals('Xpressengine\Tests\ProxyConfigTest\TestTargetClass', $name);
    }

    public function test_get_proxy_name(): void
    {
        $config = new ProxyConfig('\Xpressengine\Tests\ProxyConfigTest\TestTargetClass');
        $name = $config->getProxyName();

        $this->assertEquals('Proxy_Xpressengine_Tests_ProxyConfigTest_TestTargetClass', $name);
    }

    public function test_get_target_path(): void
    {
        $config = new ProxyConfig('\Xpressengine\Tests\ProxyConfigTest\TestTargetClass');
        $path = $config->getTargetPath();

        $this->assertEquals(__FILE__, $path);
    }
}

namespace Xpressengine\Tests\ProxyConfigTest;

use Closure;

/**
 * Class TestTargetClass
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TestTargetClass
{
    public function funcA(array $a)
    {
        return 'funcA';
    }

    public function funcB(Closure $b)
    {
        return 'funcB';
    }

    protected function funC()
    {
        return 'funcC';
    }
}
