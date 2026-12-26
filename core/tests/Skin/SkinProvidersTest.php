<?php

/**
 * Class SkinProvidersTest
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

use Detection\MobileDetect;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Cookie\CookieJar;
use Illuminate\Support\Facades\Facade;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Foundation\Application;
use Xpressengine\Media\MediaManager;
use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Mobile\Stores\MobileModeCookieStore;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Skin\Actions\RenderSettingsSkinAction;
use Xpressengine\Skin\Actions\RenderSkinAction;
use Xpressengine\Skin\Actions\SkinErrorResponseAction;
use Xpressengine\Skin\Actions\SkinSettingFileAction;
use Xpressengine\Skin\Actions\SkinSettingsAction;
use Xpressengine\Skin\Components\UIObjects\SkinSelectUIObject;
use Xpressengine\Skin\Providers\SkinBindServiceProvider;
use Xpressengine\Skin\Providers\SkinComponentServiceProvider;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinFactory;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Skin\Stores\DefaultSkinStore;
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinErrorDisplayRatingStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;

/**
 * Class SkinProvidersTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinProvidersTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_bind_provider_registers_skin_handler_alias(): void
    {
        $app = new Application(dirname(__DIR__, 3));
        $interception = new FakeInterception();

        $app->instance('xe.interception', $interception);
        $app->instance(
            SkinComponentStore::class,
            new SkinComponentStore(new PluginRegister(new RegisterContainer())),
        );

        $app->instance(
            SkinEntityFactory::class,
            new SkinEntityFactory(new SkinFactory($app)),
        );

        /** @var ConfigRepository&MockInterface $configRepository */
        $configRepository = m::mock(ConfigRepository::class);

        $configRepository->shouldReceive('get')
            ->withArgs([
                'skin',
                [],
            ])
            ->andReturn([
                'defaultSkins' => [
                    'user/auth' => 'user/auth/skin/xpressengine@default',
                    'user/profile' => 'user/profile/skin/xpressengine@default',
                    'user/settings' => 'user/settings/skin/xpressengine@default',
                ],
                'defaultSettingsSkins' => [],
                'storage' => [
                    'disk' => 'local',
                    'path' => 'public/skin/',
                ],
            ]);

        $configRepository->shouldReceive('get')
            ->withArgs([
                'xe.skin.error.display_ratings',
                [],
            ])
            ->andReturn([]);
        $app->instance(ConfigRepository::class, $configRepository);
        $app->instance(ConfigManager::class, m::mock(ConfigManager::class));
        $app->instance('xe.register', new RegisterContainer());

        /** @var AuthFactory&MockInterface $auth */
        $auth = m::mock(AuthFactory::class);
        $auth->shouldReceive('guard')->andReturn(m::mock(Guard::class));
        $app->instance('auth', $auth);
        $app->instance(ExceptionHandler::class, m::mock(ExceptionHandler::class));
        $app->instance('view', m::mock(ViewFactory::class));
        $app->instance(
            MobileDetector::class,
            new MobileDetector(
                new MobileDetect(),
                new MobileModeCookieStore(new CookieJar()),
            ),
        );

        $provider = new SkinBindServiceProvider($app);
        $provider->register();

        $this->assertTrue($app->bound(SkinHandler::class));
        $this->assertSame(
            'user/auth/skin/xpressengine@default',
            $app->make(DefaultSkinStore::class)->getSkin('user/auth'),
        );
        $this->assertSame(
            $app->make(SkinInstanceStore::class),
            $app->make(SkinInstanceStore::class),
        );

        $app->instance(
            SkinSettingsAction::class,
            new SkinSettingsAction(
                $app->make(SkinInstanceStore::class),
                new SkinSettingFileAction(
                    $app->make(\Xpressengine\Skin\Stores\SkinConfigStore::class),
                    $this->createStub(FileRepository::class),
                    $this->createStub(Storage::class),
                    $this->createStub(MediaManager::class),
                ),
            ),
        );

        $method = new ReflectionMethod(SkinBindServiceProvider::class, 'makeSkinHandler');

        $handler = $method->invoke($provider);

        $this->assertSame(SkinHandler::class, $interception->proxyClass);
        $this->assertInstanceOf(SkinHandler::class, $handler);
    }

    public function test_skin_error_services_are_singletons(): void
    {
        $app = new Application(dirname(__DIR__, 3));
        $register = new RegisterContainer();

        /** @var ConfigRepository&MockInterface $configRepository */
        $configRepository = m::mock(ConfigRepository::class);

        $configRepository->shouldReceive('get')
            ->withArgs([
                'skin',
                [],
            ])
            ->andReturn([
                'defaultSkins' => [],
                'defaultSettingsSkins' => [],
            ]);

        $configRepository->shouldReceive('get')
            ->withArgs([
                'xe.skin.error.display_ratings',
                [],
            ])
            ->andReturn(['user']);

        /** @var AuthFactory&MockInterface $auth */
        $auth = m::mock(AuthFactory::class);
        $auth->shouldReceive('guard')->andReturn(m::mock(Guard::class));

        $app->instance(ConfigRepository::class, $configRepository);
        $app->instance(ConfigManager::class, m::mock(ConfigManager::class));
        $app->instance('xe.register', $register);
        $app->instance('xe.pluginRegister', new PluginRegister($register));
        $app->instance('auth', $auth);
        $app->instance(ExceptionHandler::class, m::mock(ExceptionHandler::class));
        $app->instance('view', m::mock(ViewFactory::class));
        $app->instance(
            SkinEntityFactory::class,
            new SkinEntityFactory(new SkinFactory($app)),
        );

        $provider = new SkinBindServiceProvider($app);
        $provider->register();

        $this->assertSame(
            $app->make(SkinErrorDisplayRatingStore::class),
            $app->make(SkinErrorDisplayRatingStore::class),
        );
        $this->assertSame(
            $app->make(SkinErrorResponseAction::class),
            $app->make(SkinErrorResponseAction::class),
        );
        $this->assertSame(
            $app->make(RenderSkinAction::class),
            $app->make(RenderSkinAction::class),
        );
        $this->assertSame(
            $app->make(RenderSettingsSkinAction::class),
            $app->make(RenderSettingsSkinAction::class),
        );
        $this->assertSame(
            ['super', 'manager', 'user'],
            $app->make(SkinErrorDisplayRatingStore::class)->resolveDisplayRatings(),
        );
    }

    public function test_component_provider_registers_skin_select(): void
    {
        $app = new Application(dirname(__DIR__, 3));
        $pluginRegister = new PluginRegister(new RegisterContainer());

        $app->instance(PluginRegister::class, $pluginRegister);
        $provider = new SkinComponentServiceProvider($app);
        $provider->register();

        $method = new ReflectionMethod(
            SkinComponentServiceProvider::class,
            'registerComponents',
        );

        $method->invoke($provider, $pluginRegister);

        $this->assertSame(
            SkinSelectUIObject::class,
            $pluginRegister->get(SkinSelectUIObject::getId()),
        );
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }
}

/**
 * Class FakeInterception
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FakeInterception
{
    public string $proxyClass = '';

    public function proxy(string $class, string $name): string
    {
        $this->proxyClass = $class;

        return $class;
    }
}
