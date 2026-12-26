<?php

/**
 * Class CaptchaManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Captcha;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Contracts\CaptchaDriver;
use Xpressengine\Captcha\Drivers\GoogleRecaptcha;
use Xpressengine\Captcha\Exceptions\InvalidDriverException;
use Xpressengine\Captcha\Exceptions\MissingConfigurationException;
use Xpressengine\Captcha\Providers\CaptchaRuntimeServiceProvider;
use Xpressengine\Captcha\Stores\CaptchaRuntimeConfigStore;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Presenter\Html\FrontendHandler;

/**
 * Class CaptchaManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaManagerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_create_google_driver(): void
    {
        $app = $this->getContainer();
        $app->instance('request', m::mock('Illuminate\Http\Request'));
        $app->instance(
            FrontendHandler::class,
            m::mock('Xpressengine\Presenter\Html\FrontendHandler'),
        );

        $instance = new CaptchaManager($app);

        $driver = $instance->createGoogleDriver();

        $this->assertInstanceOf(GoogleRecaptcha::class, $driver);
    }

    public function test_get_and_set_default_driver(): void
    {
        $instance = new CaptchaManager($this->getContainer());

        $this->assertEquals('google', $instance->getDefaultDriver());

        $instance->extend('another', static fn () => m::mock(CaptchaDriver::class));
        $instance->setDefaultDriver('another');

        $this->assertEquals('another', $instance->getDefaultDriver());
    }

    public function test_updates_only_the_active_namespace(): void
    {
        foreach (['captcha', 'captcha.xe'] as $key) {
            $config = new Repository();
            $config->set('captcha.driver', 'gd');
            $config->set($key.'.apis', []);

            $store = new CaptchaRuntimeConfigStore($config);

            self::assertNull($store->defaultDriverName());

            $store->setDefaultDriverName('google');

            $store->mergeDriverConfigs([
                'google' => [
                    'siteKey' => 'public',
                ],
                'broken' => 1,
                0 => [],
            ]);

            $saved = $store->load();

            self::assertSame(
                [
                    'driver' => 'google',
                    'apis' => [
                        'google' => [
                            'siteKey' => 'public',
                        ],
                    ],
                ],
                $saved,
            );

            self::assertSame($saved['driver'], $config->get($key.'.driver'));
            self::assertSame($saved['apis'], $config->get($key.'.apis'));

            if ($key === 'captcha.xe') {
                self::assertSame('gd', $config->get('captcha.driver'));
            }
        }
    }

    public function test_builtin_drivers_exclude_manager_factory(): void
    {
        $instance = new CaptchaManager($this->getContainer());

        $this->assertSame(
            [
                'google',
            ],
            $instance->supportedDriverNames(),
        );

        $this->assertFalse($instance->supportsDriver('local'));
        $this->assertFalse($instance->supportsDriver('naver'));
        $this->assertFalse($instance->supportsDriver(''));
    }

    public function test_missing_config_throws_only_in_debug(): void
    {
        $app = $this->getContainer();
        $instance = new CaptchaManager($app);

        $app->make('config')->set('captcha.apis.google', []);

        $this->assertFalse($instance->available('google'));

        $app->make('config')->set('app.debug', 'false');

        $this->assertFalse($instance->available('google'));

        $app->make('config')->set('app.debug', true);

        $this->expectException(MissingConfigurationException::class);

        $instance->available('google');
    }

    public function test_unknown_driver_keeps_default(): void
    {
        $manager = new CaptchaManager($this->getContainer());

        self::assertFalse($manager->available('unknown'));
        $this->expectException(InvalidDriverException::class);

        $manager->setDefaultDriver('unknown');
    }

    public function test_boot_loads_only_registered_saved_drivers(): void
    {
        $app = $this->getContainer();

        $stored = [
            'driver' => 'unregistered',
            'apis' => [
                'google' => [
                    'siteKey' => 'persisted-site',
                ],
                'unregistered' => [
                    'secret' => 'must-not-be-loaded',
                ],
            ],
        ];

        $entity = new ConfigEntity([
            'name' => 'captcha',
            'vars' => json_encode($stored),
        ]);

        /** @var ConfigManager&MockInterface $configs */
        $configs = m::mock(ConfigManager::class);
        $configs->shouldReceive('getOrNew')
            ->with('captcha')
            ->andReturn($entity);

        $app->instance(ConfigManager::class, $configs);
        $app->instance('request', new Request());

        /** @var FrontendHandler&MockInterface $frontend */
        $frontend = m::mock(FrontendHandler::class);
        $frontend->shouldReceive('js->appendTo->load');
        $app->instance(FrontendHandler::class, $frontend);
        $captcha = new CaptchaManager($app);
        $app->instance(CaptchaManager::class, $captcha);
        (new CaptchaRuntimeServiceProvider($app))->boot();

        $this->assertFalse($app->make('config')->has('captcha.apis.unregistered'));

        $this->assertSame('google', $captcha->getDefaultDriver());
        $this->assertTrue($captcha->available());
        $this->assertStringContainsString(
            'data-sitekey="persisted-site"',
            $captcha->render(),
        );
    }

    private function getContainer()
    {
        $app = new Container();
        $app->instance('config', new Repository([
            'captcha' => [
                'driver' => 'google',
                'apis' => [
                    'google' => [
                        'siteKey' => 'site_key',
                        'secretKey' => 'secret_str',
                    ],
                ],
            ],
        ]));

        $app->alias('config', \Illuminate\Contracts\Config\Repository::class);

        return $app;
    }
}
