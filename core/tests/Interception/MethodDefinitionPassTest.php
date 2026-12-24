<?php

/**
 * Class MethodDefinitionPassTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Interception;

use Closure;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyGenerator;

final class MethodDefinitionPassTest extends TestCase
{
    public function test_generated_overrides_respect_parameter_types_and_visibility(): void
    {
        $generator = new ProxyGenerator(
            new EvalLoader(),
            [new ClassPipe(), new MethodDefinitionPipe()],
        );
        $class = $generator->generate(MethodPipeTarget::class);

        $method = new ReflectionMethod($class, 'apply');

        $this->assertSame($class, $method->getDeclaringClass()->getName());

        [$callback, $options] = $method->getParameters();

        $this->assertSame(Closure::class, (string) $callback->getType());
        $this->assertSame('array', (string) $options->getType());
        $this->assertSame(
            ['filters' => ['active']],
            $options->getDefaultValue(),
        );
        $this->assertTrue((new ReflectionMethod($class, 'resolve'))->isProtected());
        $this->assertSame(
            MethodPipeTarget::class,
            (new ReflectionMethod($class, 'locked'))->getDeclaringClass()->getName(),
        );
        $this->assertFalse(method_exists($class, 'hidden'));
    }
}

class MethodPipeTarget
{
    public function apply(
        Closure $callback,
        array $options = ['filters' => ['active']],
    ): array {
        return $callback($options);
    }

    final public function locked(): string
    {
        return $this->resolve();
    }

    protected function resolve(): string
    {
        return $this->hidden();
    }

    private function hidden(): string
    {
        return 'hidden';
    }
}
