<?php

/**
 * Class RenderSettingsSkinActionTest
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
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Skin\Actions\RenderSettingsSkinAction;
use Xpressengine\Skin\Actions\SkinErrorResponseAction;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinFactory;
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinErrorDisplayRatingStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class RenderSettingsSkinActionTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderSettingsSkinActionTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_settings_form_uses_skin_config(): void
    {
        $skinId = 'module/a/skin/test';
        $skinInstanceId = 'module-a-instance';

        $action = $this->makeAction(
            skinId: $skinId,
            skinClass: RenderSettingsSkinActionSkin::class,
            skinInstanceId: $skinInstanceId,
            skinConfig: ['headline' => 'Stored'],
        );

        $this->assertSame(
            'Stored',
            $action->renderSetting($skinId, $skinInstanceId),
        );
    }

    public function test_reports_and_shows_errors_to_managers(): void
    {
        $skinId = 'module/a/skin/failing';
        $skinInstanceId = 'module-a-instance';

        /** @var ExceptionHandler&MockInterface $exceptions */
        $exceptions = Mockery::mock(ExceptionHandler::class);
        $exceptions->shouldReceive('report')
            ->withArgs(
                static fn (RuntimeException $exception): bool => $exception->getMessage() === 'skin setting render failed',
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
            skinId: $skinId,
            skinClass: RenderSettingsSkinActionFailingSkin::class,
            skinInstanceId: $skinInstanceId,
            skinConfig: [],
            guard: $this->guardForRating(Rating::MANAGER),
            exceptions: $exceptions,
            viewFactory: $viewFactory,
        );

        $this->assertSame(
            'skin error occur!',
            $action->renderSetting($skinId, $skinInstanceId),
        );
    }

    public function test_hides_settings_errors_from_guests(): void
    {
        $skinId = 'module/a/skin/failing';
        $skinInstanceId = 'module-a-instance';

        /** @var ExceptionHandler&MockInterface $exceptions */
        $exceptions = Mockery::mock(ExceptionHandler::class);
        $exceptions->shouldReceive('report')
            ->withArgs(
                static fn (RuntimeException $exception): bool => $exception->getMessage() === 'skin setting render failed',
            )
            ->andReturnNull();

        $action = $this->makeAction(
            skinId: $skinId,
            skinClass: RenderSettingsSkinActionFailingSkin::class,
            skinInstanceId: $skinInstanceId,
            skinConfig: [],
            guard: $this->guardForRating(Rating::GUEST),
            exceptions: $exceptions,
        );

        $this->assertSame(
            '',
            $action->renderSetting($skinId, $skinInstanceId),
        );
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

        parent::tearDown();
    }

    /**
     * @param class-string<AbstractSkin> $skinClass
     * @param array<string, mixed> $skinConfig
     */
    private function makeAction(
        string $skinId,
        string $skinClass,
        string $skinInstanceId,
        array $skinConfig,
        ?Guard $guard = null,
        ?ExceptionHandler $exceptions = null,
        ?ViewFactory $viewFactory = null,
    ): RenderSettingsSkinAction {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);
        $pluginRegister->shouldReceive('get')
            ->withArgs([$skinId])
            ->andReturn($skinClass);

        /** @var ConfigManager&MockInterface $configStore */
        $configStore = Mockery::mock(ConfigManager::class);
        $configStore->shouldReceive('getPureVal')
            ->withArgs([
                "skins.configs.{$skinInstanceId}.{$skinId}",
                [],
            ])
            ->andReturn($skinConfig);

        return new RenderSettingsSkinAction(
            new SkinComponentStore($pluginRegister),
            new SkinInstanceStore($configStore),
            new SkinEntityFactory(new SkinFactory(new Container())),
            new SkinErrorResponseAction(
                $exceptions ?? Mockery::mock(ExceptionHandler::class),
                $viewFactory ?? Mockery::mock(ViewFactory::class),
                new SkinErrorDisplayRatingStore(new RegisterContainer()),
            ),
            $guard ?? Mockery::mock(Guard::class),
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
 * Class RenderSettingsSkinActionSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderSettingsSkinActionSkin extends AbstractSkin
{
    protected static $id = 'module/a/skin/test';

    public function renderSetting(array $config = []): string
    {
        return (string) ($config['headline'] ?? '');
    }
}

/**
 * Class RenderSettingsSkinActionFailingSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderSettingsSkinActionFailingSkin extends AbstractSkin
{
    protected static $id = 'module/a/skin/failing';

    public function renderSetting(array $config = []): string
    {
        throw new RuntimeException('skin setting render failed');
    }
}
