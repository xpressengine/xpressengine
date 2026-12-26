<?php

/**
 * Class RenderSkinActionTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\AppConfig\Stores\DebugConfigStore;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Skin\Actions\RenderSkinAction;
use Xpressengine\Skin\Actions\ResolveAssignedSkinAction;
use Xpressengine\Skin\Actions\SkinErrorResponseAction;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinFactory;
use Xpressengine\Skin\Stores\DefaultSkinStore;
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinErrorDisplayRatingStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class RenderSkinActionTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderSkinActionTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_renders_assigned_skin_from_store(): void
    {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);
        $pluginRegister->shouldReceive('get')
            ->withArgs(['module/a/skin/test'])
            ->andReturn(RenderSkinActionTargetSkin::class);

        /** @var ConfigManager&MockInterface $configStore */
        $configStore = Mockery::mock(ConfigManager::class);
        $configStore->shouldReceive('getPureVal')
            ->withArgs(['skins.selected.module/a:notice.desktop'])
            ->andReturn('module/a/skin/test');
        $configStore->shouldReceive('getPureVal')
            ->withArgs([
                'skins.configs.module/a:notice.module/a/skin/test',
                [],
            ])
            ->andReturn(['foo' => 'bar']);

        $action = $this->makeAction(
            pluginRegister: $pluginRegister,
            configStore: $configStore,
            defaultSkins: ['module/a' => 'module/a/skin/test'],
        );

        $rendered = $action->renderTargetSkin(['module/a', 'notice'], 'board.list');

        $this->assertSame('boardList', $rendered);
    }

    public function test_reports_and_shows_errors_to_managers(): void
    {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);
        $pluginRegister->shouldReceive('get')
            ->withArgs(['module/a/skin/test'])
            ->andReturn(RenderSkinActionFailingSkin::class);

        /** @var ConfigManager&MockInterface $configStore */
        $configStore = Mockery::mock(ConfigManager::class);
        $configStore->shouldReceive('getPureVal')
            ->withArgs(['skins.selected.module/a.desktop'])
            ->andReturn('module/a/skin/test');
        $configStore->shouldReceive('getPureVal')
            ->withArgs([
                'skins.configs.module/a.module/a/skin/test',
                [],
            ])
            ->andReturn([]);

        /** @var ExceptionHandler&MockInterface $exceptions */
        $exceptions = Mockery::mock(ExceptionHandler::class);
        $exceptions->shouldReceive('report')
            ->withArgs(
                static fn (RuntimeException $exception): bool => $exception->getMessage() === 'skin render failed',
            )
            ->andReturnNull();

        /** @var ViewFactory&MockInterface $viewFactory */
        $viewFactory = Mockery::mock(ViewFactory::class);
        $viewFactory->shouldReceive('make')
            ->withArgs(static fn (string $view, array $data): bool => $view === 'skin.error' && isset($data['message']))
            ->andReturnSelf();
        $viewFactory->shouldReceive('render')
            ->andReturn('skin error occur!');

        $action = $this->makeAction(
            pluginRegister: $pluginRegister,
            configStore: $configStore,
            defaultSkins: ['module/a' => 'module/a/skin/test'],
            guard: $this->guardForRating(Rating::SUPER),
            exceptions: $exceptions,
            viewFactory: $viewFactory,
        );

        $this->assertSame(
            'skin error occur!',
            $action->renderTargetSkin('module/a', 'board.list'),
        );
    }

    public function test_hides_render_errors_from_guests(): void
    {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);
        $pluginRegister->shouldReceive('get')
            ->withArgs(['module/a/skin/test'])
            ->andReturn(RenderSkinActionFailingSkin::class);

        /** @var ConfigManager&MockInterface $configStore */
        $configStore = Mockery::mock(ConfigManager::class);
        $configStore->shouldReceive('getPureVal')
            ->withArgs(['skins.selected.module/a.desktop'])
            ->andReturn('module/a/skin/test');
        $configStore->shouldReceive('getPureVal')
            ->withArgs([
                'skins.configs.module/a.module/a/skin/test',
                [],
            ])
            ->andReturn([]);

        /** @var ExceptionHandler&MockInterface $exceptions */
        $exceptions = Mockery::mock(ExceptionHandler::class);
        $exceptions->shouldReceive('report')
            ->withArgs(
                static fn (RuntimeException $exception): bool => $exception->getMessage() === 'skin render failed',
            )
            ->andReturnNull();

        $action = $this->makeAction(
            pluginRegister: $pluginRegister,
            configStore: $configStore,
            defaultSkins: ['module/a' => 'module/a/skin/test'],
            guard: $this->guardForRating(Rating::GUEST),
            exceptions: $exceptions,
        );

        $this->assertSame(
            '',
            $action->renderTargetSkin('module/a', 'board.list'),
        );
    }

    public function test_failed_error_view_is_empty_outside_debug(): void
    {
        $container = new \Illuminate\Foundation\Application(dirname(__DIR__, 3));
        $container->instance(
            DebugConfigStore::class,
            new DebugConfigStore(new \Illuminate\Config\Repository([
                'app' => [
                    'debug' => false,
                ],
            ])),
        );

        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);
        $pluginRegister->shouldReceive('get')
            ->withArgs(['module/a/skin/test'])
            ->andReturn(RenderSkinActionFailingSkin::class);

        /** @var ConfigManager&MockInterface $configStore */
        $configStore = Mockery::mock(ConfigManager::class);
        $configStore->shouldReceive('getPureVal')
            ->withArgs(['skins.selected.module/a.desktop'])
            ->andReturn('module/a/skin/test');
        $configStore->shouldReceive('getPureVal')
            ->withArgs([
                'skins.configs.module/a.module/a/skin/test',
                [],
            ])
            ->andReturn([]);

        /** @var ExceptionHandler&MockInterface $exceptions */
        $exceptions = Mockery::mock(ExceptionHandler::class);
        $exceptions->shouldReceive('report')
            ->withArgs(
                static fn (RuntimeException $exception): bool => $exception->getMessage() === 'skin render failed',
            )
            ->andReturnNull();

        $action = $this->makeAction(
            pluginRegister: $pluginRegister,
            configStore: $configStore,
            defaultSkins: ['module/a' => 'module/a/skin/test'],
            guard: $this->guardForRating(Rating::SUPER),
            exceptions: $exceptions,
            viewFactory: new RenderSkinActionFailingViewFactory(),
        );

        $this->assertSame(
            '',
            $action->renderTargetSkin('module/a', 'board.list'),
        );
    }

    public function test_nondefault_skin_receives_default_entity(): void
    {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);
        $pluginRegister->shouldReceive('get')
            ->withArgs(['module/a/skin/test'])
            ->andReturn(RenderSkinActionTargetSkin::class);
        $pluginRegister->shouldReceive('get')
            ->withArgs(['module/a/skin/default'])
            ->andReturn(RenderSkinActionTargetSkin::class);

        /** @var ConfigManager&MockInterface $configStore */
        $configStore = Mockery::mock(ConfigManager::class);
        $configStore->shouldReceive('getPureVal')
            ->withArgs(['skins.selected.module/a.desktop'])
            ->andReturn('module/a/skin/test');
        $configStore->shouldReceive('getPureVal')
            ->withArgs([
                'skins.configs.module/a.module/a/skin/test',
                [],
            ])
            ->andReturn([]);

        $action = $this->makeAction(
            pluginRegister: $pluginRegister,
            configStore: $configStore,
            defaultSkins: ['module/a' => 'module/a/skin/default'],
        );

        $rendered = $action->renderTargetSkin('module/a', 'board.list');

        $this->assertSame('boardList', $rendered);
        $this->assertInstanceOf(
            RenderSkinActionTargetSkin::class,
            RenderSkinActionTargetSkin::$injectedDefaultSkin,
        );
    }

    public function test_missing_default_uses_first_settings_skin(): void
    {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);

        $pluginRegister->shouldReceive('get')
            ->withArgs(['module/a/settingsSkin'])
            ->andReturn([
                'module/a/settingsSkin/test' => RenderSkinActionTargetSkin::class,
            ]);

        /** @var ConfigManager&MockInterface $configStore */
        $configStore = Mockery::mock(ConfigManager::class);

        $action = $this->makeAction(
            pluginRegister: $pluginRegister,
            configStore: $configStore,
        );

        $rendered = $action->renderTargetSettingsSkin(['module/a', 'notice'], 'board.list');

        $this->assertSame('boardList', $rendered);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $container = new \Illuminate\Container\Container();
        $container->instance(
            \Xpressengine\AppConfig\Stores\DebugConfigStore::class,
            new \Xpressengine\AppConfig\Stores\DebugConfigStore(new \Illuminate\Config\Repository([
                'app' => [
                    'debug' => true,
                ],
            ])),
        );

        \Illuminate\Support\Facades\Facade::clearResolvedInstances();
        \Illuminate\Support\Facades\Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\Facade::setFacadeApplication(null);

        RenderSkinActionTargetSkin::$injectedDefaultSkin = null;

        Facade::clearResolvedInstances();
        Container::setInstance(null);

        parent::tearDown();
    }

    /**
     * @param array<string, string> $defaultSkins
     * @param array<string, string> $defaultSettingsSkins
     */
    private function makeAction(
        PluginRegister $pluginRegister,
        ConfigManager $configStore,
        array $defaultSkins = [],
        array $defaultSettingsSkins = [],
        ?Guard $guard = null,
        ?ExceptionHandler $exceptions = null,
        ?ViewFactory $viewFactory = null,
    ): RenderSkinAction {
        $skinComponentStore = new SkinComponentStore($pluginRegister);
        $skinFactory = new SkinFactory(new Container());
        $skinEntityFactory = new SkinEntityFactory($skinFactory);
        $skinInstanceStore = new SkinInstanceStore($configStore);
        $defaultSkinStore = new DefaultSkinStore($defaultSkins, $defaultSettingsSkins);

        return new RenderSkinAction(
            resolveAssignedSkinAction: new ResolveAssignedSkinAction(
                $skinComponentStore,
                $skinEntityFactory,
                $skinFactory,
                $skinInstanceStore,
                $defaultSkinStore,
            ),
            defaultSkinStore: $defaultSkinStore,
            skinComponentStore: $skinComponentStore,
            skinEntityFactory: $skinEntityFactory,
            skinErrorResponseAction: new SkinErrorResponseAction(
                $exceptions ?? Mockery::mock(ExceptionHandler::class),
                $viewFactory ?? Mockery::mock(ViewFactory::class),
                new SkinErrorDisplayRatingStore(new RegisterContainer()),
            ),
            guard: $guard ?? Mockery::mock(Guard::class),
        );
    }

    private function guardForRating(string $rating): Guard
    {
        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $user->shouldReceive('getRating')->andReturn($rating);

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('user')->andReturn($user);

        return $guard;
    }
}

/**
 * Class RenderSkinActionTargetSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderSkinActionTargetSkin extends AbstractSkin
{
    protected static $id = 'test.skin';

    protected static bool $supportDesktop = true;

    protected static bool $supportMobile = true;

    public static ?AbstractSkin $injectedDefaultSkin = null;

    public function boardList()
    {
        return 'boardList';
    }

    public function setDefaultSkin(AbstractSkin $skin): void
    {
        self::$injectedDefaultSkin = $skin;
    }
}

/**
 * Class RenderSkinActionFailingSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderSkinActionFailingSkin extends AbstractSkin
{
    protected static $id = 'test.failing.skin';

    protected static bool $supportDesktop = true;

    protected static bool $supportMobile = true;

    public function boardList()
    {
        throw new RuntimeException('skin render failed');
    }
}

/**
 * Class RenderSkinActionFailingViewFactory
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderSkinActionFailingViewFactory implements ViewFactory
{
    public function exists($view)
    {
        return $view === 'skin.error';
    }

    public function file($path, $data = [], $mergeData = [])
    {
        throw new RuntimeException('Unexpected file view rendering.');
    }

    public function make($view, $data = [], $mergeData = [])
    {
        return new RenderSkinActionFailingView($view, is_array($data) ? $data : []);
    }

    public function share($key, $value = null)
    {
        return null;
    }

    public function composer($views, $callback)
    {
        return [];
    }

    public function creator($views, $callback)
    {
        return [];
    }

    public function addNamespace($namespace, $hints)
    {
        return $this;
    }

    public function replaceNamespace($namespace, $hints)
    {
        return $this;
    }
}

/**
 * Class RenderSkinActionFailingView
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderSkinActionFailingView implements \Illuminate\Contracts\View\View
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private readonly mixed $view,
        private readonly array $data,
    ) {
    }

    public function render()
    {
        if ($this->view !== 'skin.error' || ! isset($this->data['message'])) {
            return '';
        }

        throw new RuntimeException('view failed');
    }

    public function name()
    {
        return (string) $this->view;
    }

    public function with($key, $value = null)
    {
        return $this;
    }

    public function getData()
    {
        return $this->data;
    }
}
