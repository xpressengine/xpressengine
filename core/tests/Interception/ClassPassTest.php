<?php

/**
 * Class ClassPassTest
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
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\ProxyGenerator;

final class ClassPassTest extends TestCase
{
    public function test_leading_backslash_resolves_to_the_same_global_proxy(): void
    {
        $generator = new ProxyGenerator(new EvalLoader(), [new ClassPipe()]);
        $proxy = $generator->generate('\\'.ClassPipeTarget::class);

        $this->assertSame('Proxy_Xpressengine_Tests_Interception_ClassPipeTarget', $proxy);
        $this->assertSame($proxy, $generator->generate(ClassPipeTarget::class));
        $this->assertInstanceOf(ClassPipeTarget::class, new $proxy());
    }
}

class ClassPipeTarget
{
}
