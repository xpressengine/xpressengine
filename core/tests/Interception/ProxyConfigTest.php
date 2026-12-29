<?php

/**
 * Class ProxyConfigTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Interception;

use PHPUnit\Framework\TestCase;
use Xpressengine\Interception\Proxy\ProxyConfig;
use Xpressengine\Tests\ProxyConfigTest\TestTargetClass;

/**
 * Class ProxyConfigTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProxyConfigTest extends TestCase
{
    public function test_get_target_methods(): void
    {
        $config = new ProxyConfig(TestTargetClass::class);

        $methods = array_column($config->getTargetMethods(), null, 'name');

        self::assertEqualsCanonicalizing(['funcA', 'funcB', 'funC'], array_keys($methods));
        self::assertTrue($methods['funcA']->isPublic());
        self::assertTrue($methods['funC']->isProtected());
    }

    public function test_get_target_name(): void
    {
        $config = new ProxyConfig('\\'.TestTargetClass::class);

        self::assertSame(TestTargetClass::class, $config->getTargetName());
    }

    public function test_get_proxy_name(): void
    {
        $config = new ProxyConfig('\\'.TestTargetClass::class);

        self::assertSame(
            'Proxy_Xpressengine_Tests_ProxyConfigTest_TestTargetClass',
            $config->getProxyName(),
        );
    }

    public function test_get_target_path(): void
    {
        $config = new ProxyConfig(TestTargetClass::class);

        self::assertSame(__FILE__, $config->getTargetPath());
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TestTargetClass
{
    public function funcA(array $a): string
    {
        return 'funcA';
    }

    public function funcB(Closure $b): string
    {
        return 'funcB';
    }

    protected function funC(): string
    {
        return $this->hidden();
    }

    private function hidden(): string
    {
        return 'funcC';
    }
}
