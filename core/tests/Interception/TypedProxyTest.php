<?php

/**
 * Class TypedProxyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Interception;

use ArrayAccess;
use Attribute;
use DomainException;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use SensitiveParameter;
use SensitiveParameterValue;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigVO;
use Xpressengine\Foundation\Application;
use Xpressengine\Http\Request;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Providers\InterceptionServiceProvider;
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Loaders\FileLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyConfig;
use Xpressengine\Interception\Proxy\ProxyGenerator;
use Xpressengine\Permission\Permission;
use Xpressengine\Settings\SettingsMenu;
use Xpressengine\User\Guard;
use Xpressengine\User\Models\User;

/**
 * Class TypedProxyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TypedProxyTest extends TestCase
{
    private $previousContainer;

    private $handler;

    public function test_provider_alias_advice_reaches_fqcn_proxy(): void
    {
        $previous = Container::getInstance();

        $root = sys_get_temp_dir().'/xe-configured-alias-'.bin2hex(random_bytes(8));
        $files = new Filesystem();

        $files->makeDirectory($root.'/storage/app/interception', 0700, true);

        try {
            $app = new Application($root);
            $app->instance('config', new Repository([
                'app' => [
                    'debug' => false,
                ],
                'xe' => [
                    'interception' => [
                        'aliases' => [
                            'ConfiguredAlias' => ConfiguredAliasTarget::class,
                            'invalid' => 12,
                        ],
                    ],
                ],
            ]));

            $config = new ProxyConfig(ConfiguredAliasTarget::class);
            $proxyName = $config->getProxyName();

            $path = (new FileLoader($app->proxiesPath()))->getProxyPath($proxyName);

            file_put_contents(
                $path,
                '<?php class '.$proxyName.' { public function value() { return "stale"; } }',
            );

            chmod($path, 0600);

            touch($path, filemtime($config->getTargetPath()) - 1);

            (new InterceptionServiceProvider($app))->register();

            $handler = $app->make(InterceptionHandler::class);

            $handler->addAdvisor(
                'ConfiguredAlias@value',
                'configured-alias',
                static fn ($next) => 'intercepted-'.$next(),
            );

            $class = $handler->proxy(ConfiguredAliasTarget::class);

            $this->assertSame('intercepted-original', (new $class())->value());
        } finally {
            Container::setInstance($previous);

            $files->deleteDirectory($root);
        }
    }

    public function test_config_offsets_restore_inherited_values(): void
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

    public function test_inherited_grants_stay_readonly(): void
    {
        $child = new Permission([
            'name' => 'site.board',
            'grants' => '{"edit":{"rating":"manager"}}',
        ]);

        $child->addParent(new Permission([
            'name' => 'site',
            'grants' => '{"read":{"rating":"guest"}}',
        ]));

        $class = $this->handler->proxy(PermissionOffsets::class);
        $permission = new $class($child);

        $permission['edit'] = ['rating' => 'guest'];

        unset($permission['edit']);

        $this->assertTrue(isset($permission['edit']));
        $this->assertSame(['rating' => 'manager'], $permission['edit']);
        $this->assertTrue(isset($permission['read']));
        $this->assertSame(['rating' => 'guest'], $permission['read']);
        $this->assertNull($permission['delete']);
    }

    public function test_config_json_omits_closures(): void
    {
        $class = $this->handler->proxy(ConfigVO::class);

        $config = new $class([
            'enabled' => false,
            'computed' => fn () => 'dynamic',
        ]);

        $this->assertSame(['enabled' => false], json_decode(json_encode($config), true));
    }

    public function test_json_keeps_child_keys_and_parent_ids(): void
    {
        $class = $this->handler->proxy(SettingsMenu::class);

        $menu = new $class(['id' => 'site']);
        $menu->addChild(new $class(['id' => 'site.board']));

        $this->assertSame(
            [
                'id' => 'site',
                'items' => [
                    'site.board' => [
                        'id' => 'site.board',
                        'parentId' => 'site',
                        'items' => [],
                    ],
                ],
            ],
            json_decode(json_encode($menu), true),
        );
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_traces_hide_sensitive_arguments(): void
    {
        ini_set('zend.exception_ignore_args', '0');
        $secret = bin2hex(random_bytes(24));

        $class = $this->handler->proxy(CredentialTarget::class);
        $proxy = new $class();

        $parameters = (new ReflectionMethod($class, 'authenticate'))->getParameters();

        self::assertSame([], $parameters[0]->getAttributes());

        foreach ([new CredentialTarget(), $proxy, $proxy] as $index => $target) {
            if ($index === 2) {
                $this->handler->addAdvisor(
                    CredentialTarget::class.'@authenticate',
                    'forward',
                    static fn ($next, $label, #[SensitiveParameter] $credentials) => $next($label, $credentials),
                );
            }

            try {
                $target->authenticate('public-label', ['password' => $secret]);

                self::fail('Expected an authentication exception.');
            } catch (DomainException $e) {
                $calls = $this->protectedCalls($e, $secret, 'authenticate');

                self::assertCount($index === 0 ? 1 : 2, $calls);

                foreach ($calls as $args) {
                    self::assertSame('public-label', $args[0]);
                    self::assertInstanceOf(SensitiveParameterValue::class, $args[1]);
                }

                self::assertSame(
                    $index === 2,
                    in_array('callProxy', array_column($e->getTrace(), 'function'), true),
                );
            }
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_nested_guard_failure_hides_admin_credentials(): void
    {
        ini_set('zend.exception_ignore_args', '0');

        $secret = bin2hex(random_bytes(24));
        $class = $this->handler->proxy(Guard::class);

        $guard = new $class(
            'xe',
            new EloquentUserProvider(new BcryptHasher(), User::class),
            new Store('xe', new ArraySessionHandler(10)),
            [
                'session' => 'auth.admin',
                'expire' => 10,
                'password' => $secret,
            ],
        );

        self::assertFalse(
            $guard->attemptAdminAuth(['password' => 'invalid']),
        );

        $this->handler->addAdvisor(
            Guard::class.'@checkAdminAuth',
            'session-failure',
            static fn () => throw new DomainException('Admin session unavailable.'),
        );

        try {
            $guard->attemptAdminAuth(['password' => $secret]);

            self::fail('Expected the session check to fail.');
        } catch (DomainException $e) {
            $calls = $this->protectedCalls($e, $secret, 'attemptAdminAuth');

            self::assertCount(2, $calls);

            foreach ($calls as $args) {
                self::assertInstanceOf(SensitiveParameterValue::class, $args[0]);
            }
        }
    }

    private function protectedCalls(DomainException $exception, string $secret, string $method): array
    {
        $calls = [];

        foreach ($exception->getTrace() as $frame) {
            $args = $frame['args'] ?? [];

            array_walk_recursive($args, static function ($value) use ($secret): void {
                self::assertNotSame($secret, $value);
            });

            if ($frame['function'] === $method) {
                $calls[] = $args;
            }
        }

        return $calls;
    }

    public function test_sensitive_parameters_keep_call_semantics(): void
    {
        $class = $this->handler->proxy(CredentialTarget::class);

        $proxy = new $class();
        $parameters = (new ReflectionMethod($class, 'rotate'))->getParameters();

        foreach ($parameters as $parameter) {
            self::assertCount(1, $parameter->getAttributes(SensitiveParameter::class));
        }

        $first = 'one';
        $second = 'two';

        self::assertSame('default', $proxy->rotate());
        self::assertSame(
            'prefix',
            $proxy->rotate(
                'prefix',
                $first,
                second: $second,
            ),
        );
        self::assertSame(['prefix-one', 'prefix-two'], [$first, $second]);
    }

    public function test_variadics_keep_keys_and_defaults(): void
    {
        $class = $this->handler->proxy(VariadicTarget::class);

        $original = new VariadicTarget();
        $proxy = new $class();

        foreach (
            [
                [],
                [
                    'news',
                    'one',
                    'two',
                ],
                [
                    'pattern' => 'news/*',
                ],
                [
                    'news',
                    'one',
                    'pattern' => 'news/*',
                ],
            ] as $args
        ) {
            $this->assertSame($original->collect(...$args), $proxy->collect(...$args));
        }

        $this->assertSame(
            $original->missing(
                'one',
                pattern: 'news/*',
            ),
            $proxy->missing(
                'one',
                pattern: 'news/*',
            ),
        );
    }

    public function test_advice_forwards_mixed_keys_and_magic_calls(): void
    {
        $seen = [];

        $this->handler->addAdvisor(
            [
                VariadicTarget::class.'@collect',
                VariadicTarget::class.'@missing',
            ],
            'capture',
            function ($next, ...$args) use (&$seen) {
                $seen[] = $args;

                return $next(...$args);
            },
        );

        $class = $this->handler->proxy(VariadicTarget::class);
        $proxy = new $class();
        $original = new VariadicTarget();

        $args = [
            'news',
            'one',
            'pattern' => 'news/*',
            'method' => 'POST',
            'other' => null,
        ];

        $this->assertSame($original->collect(...$args), $proxy->collect(...$args));
        $this->assertSame($original->missing(...$args), $proxy->missing(...$args));

        $this->assertSame(
            [
                $args,
                [
                    $args,
                ],
            ],
            $seen,
        );
    }

    public function test_void_magic_calls_forward_name_and_arguments(): void
    {
        $this->handler->addAdvisor(
            VoidMagicTarget::class.'@record',
            'record',
            static fn ($next, $args) => $next($args),
        );

        $class = $this->handler->proxy(VoidMagicTarget::class);
        $proxy = new $class();
        $proxy->record(method: 'POST');

        $this->assertSame(
            [
                'record',
                [
                    'method' => 'POST',
                ],
            ],
            $proxy->lastCall,
        );
    }

    public function test_fixed_and_variadic_references_propagate(): void
    {
        $class = $this->handler->proxy(VariadicTarget::class);
        $proxy = new $class();
        $first = $second = $third = 0;

        $proxy->increment(
            $first,
            $second,
            last: $third,
        );

        $this->assertSame(
            [
                1,
                1,
                1,
            ],
            [
                $first,
                $second,
                $third,
            ],
        );
    }

    public function test_never_method_accepts_named_arguments(): void
    {
        $class = $this->handler->proxy(VariadicTarget::class);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('offline');

        (new $class())->fail(reason: 'offline');
    }

    public function test_advice_updates_references_around_target(): void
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
        $proxy = new $class();
        $first = $second = $third = 0;

        $proxy->increment(
            $first,
            $second,
            last: $third,
        );

        $this->assertSame(
            [
                3,
                1,
                3,
            ],
            [
                $first,
                $second,
                $third,
            ],
        );
    }

    public function test_advisor_changes_refresh_chains_and_aliases(): void
    {
        $class = $this->handler->proxy(ReadonlyTarget::class, 'ReadonlyAlias');

        $this->handler->addAdvisor(
            'ReadonlyAlias@answer',
            'first',
            static fn ($next) => $next() + 1,
        );

        $proxy = new $class(21);

        $this->assertSame(22, $proxy->read());

        $this->handler->addAdvisor(
            ReadonlyTarget::class.'@answer',
            'second',
            static fn ($next) => $next() * 2,
        );

        $this->assertSame(43, $proxy->read());

        $this->handler->removeAdvisorByName('first');

        $this->assertSame(42, $proxy->read());

        $this->handler->removeAdvisorByPointcut('ReadonlyAlias@answer');

        $this->assertSame(21, $proxy->read());
    }

    public function test_readonly_proxy_keeps_methods_protected(): void
    {
        $this->handler->addAdvisor(
            ReadonlyTarget::class.'@answer',
            'double-protected-answer',
            static fn ($next) => $next() * 2,
        );

        $class = $this->handler->proxy(ReadonlyTarget::class);
        $proxy = new $class(21);

        $this->assertSame(42, $proxy->read());
        $this->assertTrue((new ReflectionClass($class))->isReadOnly());
        $this->assertTrue((new ReflectionMethod($class, 'answer'))->isProtected());
    }

    public function test_locale_requires_an_enabled_segment(): void
    {
        $class = $this->handler->proxy(Request::class);
        $request = $class::create('/ko/news/42');

        $this->assertSame($request->getDefaultLocale(), $request->getLocale());

        $request->enableLocaleSegment();

        $this->assertSame('ko', $request->getLocale());
        $this->assertTrue($request->is('admin/*', 'news/*'));
        $this->assertTrue($request->is(pattern: 'news/*'));
        $this->assertTrue(
            $request->is(
                'admin/*',
                pattern: 'news/*',
            ),
        );

        $root = $class::create('/');
        $root->enableLocaleSegment();

        $this->assertSame($root->getDefaultLocale(), $root->getLocale());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();

        $generator = new ProxyGenerator(
            new EvalLoader(),
            [
                new ClassPipe(),
                new MethodDefinitionPipe(),
            ],
        );

        $this->handler = new InterceptionHandler(new AdvisorRegistry(), $generator);
        $container = new Container();
        $container->instance(InterceptionHandler::class, $this->handler);
        $container->alias(InterceptionHandler::class, 'xe.interception');
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }
}

/**
 * Class ConfiguredAliasTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ConfiguredAliasTarget
{
    public function value(): string
    {
        return 'original';
    }
}

/**
 * Class ProxyParameterMarker
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class ProxyParameterMarker
{
}

/**
 * Class CredentialTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CredentialTarget
{
    public function authenticate(
        #[ProxyParameterMarker] string $label,
        #[SensitiveParameter] array $credentials,
    ): never {
        throw new DomainException('Authentication rejected.');
    }

    public function rotate(
        #[SensitiveParameter]
        string $prefix = 'default',
        #[SensitiveParameter]
        string &...$tokens,
    ): string {
        foreach ($tokens as &$token) {
            $token = $prefix.'-'.$token;
        }

        return $prefix;
    }
}

/**
 * Class PermissionOffsets
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @implements ArrayAccess<string, mixed>
 */
readonly class PermissionOffsets implements ArrayAccess
{
    public function __construct(private Permission $permission)
    {
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->permission[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->permission[$offset];
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->permission[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->permission[$offset]);
    }
}

/**
 * Class ReadonlyTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class ReadonlyTarget
{
    public function __construct(
        private int $value,
    ) {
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

/**
 * Class VoidMagicTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class VoidMagicTarget
{
    public array $lastCall;

    public function __call(string $argv, array $arguments): void
    {
        $this->lastCall = [$argv, $arguments];
    }
}

/**
 * Class VariadicTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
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
