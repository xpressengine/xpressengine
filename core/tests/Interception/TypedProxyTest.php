<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Interception;

use DomainException;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigVO;
use Xpressengine\Http\Request;
use Xpressengine\Interception\AdvisorCollection;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loader\EvalLoader;
use Xpressengine\Interception\Proxy\Pass\ClassPass;
use Xpressengine\Interception\Proxy\Pass\MethodDefinitionPass;
use Xpressengine\Interception\Proxy\ProxyGenerator;
use Xpressengine\Permission\Permission;
use Xpressengine\Settings\SettingsMenu;

class TypedProxyTest extends TestCase
{
    private $previousContainer;

    private $handler;

    public function testConfigOffsetsCastValuesAndRevealInheritedValuesAfterRemoval()
    {
        $class = $this->handler->proxy(ConfigEntity::class);
        $config = new $class(['name' => 'site.board']);
        $config->setParent(new ConfigEntity([
            'name' => 'site',
            'vars' => '{"enabled":true}',
        ]));

        $config['enabled'] = 'false';
        $this->assertTrue(isset($config['enabled']));
        $this->assertFalse($config['enabled']);
        unset($config['enabled']);
        $this->assertTrue($config['enabled']);

        $config['title'] = 'Board';
        unset($config['title']);
        $this->assertFalse(isset($config['title']));
        $this->assertNull($config['title']);
    }

    public function testPermissionOffsetsAreReadOnlyAndLookUpInheritedGrants()
    {
        $class = $this->handler->proxy(Permission::class);

        $permission = new $class([
            'name' => 'site.board',
            'grants' => '{"edit":{"rating":"manager"}}',
        ]);

        $permission->addParent(new Permission([
            'name' => 'site',
            'grants' => '{"read":{"rating":"guest"}}',
        ]));

        $permission['edit'] = ['rating' => 'guest'];
        unset($permission['edit']);

        $this->assertTrue(isset($permission['edit']));
        $this->assertSame(['rating' => 'manager'], $permission['edit']);
        $this->assertFalse(isset($permission['read']));
        $this->assertSame(['rating' => 'guest'], $permission['read']);
        $this->assertNull($permission['delete']);
    }

    public function testConfigJsonOmitsClosures()
    {
        $class = $this->handler->proxy(ConfigVO::class);

        $config = new $class([
            'enabled' => false,
            'computed' => fn () => 'dynamic',
        ]);

        $this->assertSame(['enabled' => false], json_decode(json_encode($config), true));
    }

    public function testSettingsJsonPreservesChildKeysAndParentIds()
    {
        $class = $this->handler->proxy(SettingsMenu::class);
        $menu = new $class(['id' => 'site']);
        $menu->addChild(new $class(['id' => 'site.board']));

        $this->assertSame([
            'id' => 'site',
            'items' => [
                'site.board' => [
                    'id' => 'site.board',
                    'parentId' => 'site',
                    'items' => [],
                ],
            ],
        ], json_decode(json_encode($menu), true));
    }

    public function testVariadicKeysAndOmittedDefaultsMatchTheOriginal(): void
    {
        $class = $this->handler->proxy(VariadicTarget::class);
        $original = new VariadicTarget;
        $proxy = new $class;

        foreach ([
            [],
            [
                'news',
                'one',
                'two',
            ],
            ['pattern' => 'news/*'],
            [
                'news',
                'one',
                'pattern' => 'news/*',
            ],
        ] as $args) {
            $this->assertSame($original->collect(...$args), $proxy->collect(...$args));
        }

        $this->assertSame($original->missing('one', pattern: 'news/*'), $proxy->missing('one', pattern: 'news/*'));
    }

    public function testAdviceCanReadAndForwardMixedKeysAndMagicCalls(): void
    {
        $seen = [];

        $this->handler->addAdvisor(
            [
                VariadicTarget::class.'@collect',
                VariadicTarget::class.'@missing',
            ],
            'capture',
            function ($next, ...$args) use (&$seen) {
                $seen[$next->getTargetMethodName()] = $args;

                return $next(...$args);
            },
        );

        $class = $this->handler->proxy(VariadicTarget::class);
        $proxy = new $class;
        $original = new VariadicTarget;

        $args = [
            'news',
            'one',
            'pattern' => 'news/*',
            'other' => null,
        ];

        $this->assertSame($original->collect(...$args), $proxy->collect(...$args));
        $this->assertSame($original->missing(...$args), $proxy->missing(...$args));
        $this->assertSame([
            'collect' => $args,
            'missing' => [$args],
        ], $seen);
    }

    public function testFixedAndVariadicReferencesReachTheCaller(): void
    {
        $class = $this->handler->proxy(VariadicTarget::class);
        $proxy = new $class;
        $first = $second = $third = 0;

        $proxy->increment($first, $second, last: $third);
        $this->assertSame([
            1,
            1,
            1,
        ], [
            $first,
            $second,
            $third,
        ]);
    }

    public function testNamedArgumentReachesANeverReturningMethod(): void
    {
        $class = $this->handler->proxy(VariadicTarget::class);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('offline');
        (new $class)->fail(reason: 'offline');
    }

    public function testAdviceCanUpdateReferencesBeforeAndAfterTheTarget(): void
    {
        $this->handler->addAdvisor(
            VariadicTarget::class.'@increment',
            'increment',
            function ($next, &$first, &...$values) {
                $first += 2;
                $next($first, ...$values);
                $values['last'] *= 3;
            },
        );

        $class = $this->handler->proxy(VariadicTarget::class);
        $proxy = new $class;
        $first = $second = $third = 0;

        $proxy->increment($first, $second, last: $third);
        $this->assertSame([
            3,
            1,
            3,
        ], [
            $first,
            $second,
            $third,
        ]);
    }

    public function testAdvisorMutationsInvalidateCachedChainsAndResolveAliases(): void
    {
        $class = $this->handler->proxy(ReadonlyTarget::class, 'ReadonlyAlias');
        $this->handler->addAdvisor('ReadonlyAlias@answer', 'first', static fn ($next) => $next() + 1);
        $proxy = new $class(21);
        $this->assertSame(22, $proxy->read());

        $this->handler->addAdvisor(ReadonlyTarget::class.'@answer', 'second', static fn ($next) => $next() * 2);
        $this->assertSame(43, $proxy->read());
        $this->handler->removeAdvisorByName('first');
        $this->assertSame(42, $proxy->read());
        $this->handler->removeAdvisorByPointcut('ReadonlyAlias@answer');
        $this->assertSame(21, $proxy->read());
    }

    public function testReadonlyTargetsCanInterceptProtectedMethodsWithoutExposingThem(): void
    {
        $this->handler->addAdvisor(
            ReadonlyTarget::class.'@answer',
            'double-protected-answer',
            static fn ($next) => $next() * 2,
        );
        $class = $this->handler->proxy(ReadonlyTarget::class);
        $proxy = new $class(21);

        $this->assertSame(42, $proxy->read());
        $this->assertTrue((new \ReflectionClass($class))->isReadOnly());
        $this->assertTrue((new \ReflectionMethod($class, 'answer'))->isProtected());
    }

    public function testRequestLocaleUsesTheSegmentOnlyWhenPresentAndEnabled()
    {
        $class = $this->handler->proxy(Request::class);
        $request = $class::create('/ko/news/42');
        $this->assertSame($request->getDefaultLocale(), $request->getLocale());

        $request->enableLocaleSegment();
        $this->assertSame('ko', $request->getLocale());
        $this->assertTrue($request->is('admin/*', 'news/*'));
        $this->assertTrue($request->is(pattern: 'news/*'));
        $this->assertTrue($request->is('admin/*', pattern: 'news/*'));

        $root = $class::create('/');
        $root->enableLocaleSegment();
        $this->assertSame($root->getDefaultLocale(), $root->getLocale());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();

        $generator = new ProxyGenerator(new EvalLoader, [
            new ClassPass,
            new MethodDefinitionPass,
        ]);

        $this->handler = new InterceptionHandler(new AdvisorCollection, $generator);
        $container = new Container;
        $container->instance('xe.interception', $this->handler);
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
        parent::tearDown();
    }
}

readonly class ReadonlyTarget
{
    public function __construct(private int $value)
    {
    }

    public function read(): int
    {
        return $this->answer();
    }

    protected function answer(): int
    {
        return $this->value;
    }
}

class VariadicTarget
{
    public function __call(string $name, array $arguments): array
    {
        return [
            $name,
            $arguments,
        ];
    }

    public function collect(string $prefix = 'default', ...$argv): array
    {
        return [
            func_num_args(),
            $prefix,
            $argv,
        ];
    }

    public function fail(string ...$messages): never
    {
        throw new DomainException($messages['reason']);
    }

    public function increment(int &$first, int &...$values): void
    {
        ++$first;

        foreach ($values as &$value) {
            ++$value;
        }
    }
}
