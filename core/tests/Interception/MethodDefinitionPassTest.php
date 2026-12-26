<?php

/**
 * Class MethodDefinitionPassTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Interception;

use ArrayObject;
use Closure;
use Countable;
use Illuminate\Container\Container;
use IteratorAggregate;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyGenerator;

/**
 * Class MethodDefinitionPassTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MethodDefinitionPassTest extends TestCase
{
    public function test_overrides_keep_types_and_visibility(): void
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
            [
                'filters' => [
                    'active',
                ],
            ],
            $options->getDefaultValue(),
        );

        $this->assertTrue((new ReflectionMethod($class, 'resolve'))->isProtected());
        $this->assertSame(
            MethodPipeTarget::class,
            (new ReflectionMethod($class, 'locked'))->getDeclaringClass()->getName(),
        );
        $this->assertFalse(method_exists($class, 'hidden'));
    }

    public function test_advice_keeps_inherited_and_compound_types(): void
    {
        $previous = Container::getInstance();
        $container = new Container();

        $handler = new InterceptionHandler(
            new AdvisorRegistry(),
            new ProxyGenerator(
                new EvalLoader(),
                [new ClassPipe(), new MethodDefinitionPipe()],
            ),
        );

        $container->instance(InterceptionHandler::class, $handler);
        Container::setInstance($container);

        try {
            $class = $handler->proxy(MethodPipeDerivedTarget::class);
            $proxy = new $class();
            $peer = new MethodPipeDeclaringTarget();
            $fallback = new MethodPipeBase();

            self::assertSame($fallback, $proxy->choose($peer, $fallback));
            self::assertSame($peer, $proxy->choose($peer, $fallback, new ArrayObject([1])));
            self::assertSame($proxy, $proxy->fluent());

            $handler->addAdvisor(
                MethodPipeDerivedTarget::class.'@choose',
                'prefer-peer',
                static fn ($next, $peer, $fallback, $items = null) => $next(
                    $peer,
                    $fallback,
                    $items ?? new ArrayObject([1]),
                ),
            );

            self::assertSame($peer, $proxy->choose($peer, $fallback));
            self::assertSame($fallback, $proxy->choose($peer, $fallback, new ArrayObject()));
        } finally {
            Container::setInstance($previous);
        }
    }
}

/**
 * Class MethodPipeTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MethodPipeTarget
{
    public function apply(
        Closure $callback,
        array $options = [
            'filters' => [
                'active',
            ],
        ],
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

/**
 * Class MethodPipeBase
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MethodPipeBase
{
}

/**
 * Class MethodPipeDeclaringTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MethodPipeDeclaringTarget extends MethodPipeBase
{
    public function choose(self $peer, parent $fallback, (Countable&IteratorAggregate)|null $items = null): parent
    {
        return $items !== null && count($items) > 0 ? $peer : $fallback;
    }

    public function fluent(): static
    {
        return $this;
    }
}

/**
 * Class MethodPipeDerivedTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MethodPipeDerivedTarget extends MethodPipeDeclaringTarget
{
}
