<?php

/**
 * Class CaptchaManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Captcha;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\View\Factory;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Contracts\CaptchaDriver;
use Xpressengine\Captcha\Drivers\GoogleRecaptcha;
use Xpressengine\Captcha\Drivers\NaverCaptcha;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CaptchaManagerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testCreateGoogleDriver(): void
    {
        $app = $this->getContainer();
        $app->instance('request', m::mock('Illuminate\Http\Request'));
        $app->instance(FrontendHandler::class, m::mock('Xpressengine\Presenter\Html\FrontendHandler'));
        $instance = new CaptchaManager($app);

        $driver = $instance->createGoogleDriver();

        $this->assertInstanceOf(GoogleRecaptcha::class, $driver);
    }

    public function testGetAndSetDefaultDriver(): void
    {
        $instance = new CaptchaManager($this->getContainer());

        $this->assertEquals('google', $instance->getDefaultDriver());

        $instance->extend('another', static fn () => m::mock(CaptchaDriver::class));
        $instance->setDefaultDriver('another');

        $this->assertEquals('another', $instance->getDefaultDriver());
    }

    public function testRuntimeConfigUpdatesTargetOnlyTheActiveNamespace(): void
    {
        foreach (['captcha', 'captcha.xe'] as $key) {
            $config = new Repository;
            $config->set('captcha.driver', 'gd');
            $config->set($key.'.apis', []);
            $store = new CaptchaRuntimeConfigStore($config);

            self::assertNull($store->defaultDriverName());
            $store->setDefaultDriverName('local');
            $store->mergeDriverConfigs(['local' => ['input' => 'challenge'], 'broken' => 1, 0 => []]);
            $saved = $store->load();

            self::assertSame(['driver' => 'local', 'apis' => ['local' => ['input' => 'challenge']]], $saved);
            self::assertSame($saved['driver'], $config->get($key.'.driver'));
            self::assertSame($saved['apis'], $config->get($key.'.apis'));

            if ($key === 'captcha.xe') {
                self::assertSame('gd', $config->get('captcha.driver'));
            }
        }
    }

    public function testNestedXeSettingsDoNotOverwriteTheImageDriver(): void
    {
        $app = $this->getContainer();
        $config = $app->make('config');
        $config->set('captcha.driver', 'gd');
        $config->set('captcha.xe', [
            'driver' => 'local',
            'apis' => ['local' => ['config' => 'mini']],
        ]);

        $manager = new CaptchaManager($app);
        $store = new CaptchaRuntimeConfigStore($config);

        $this->assertSame('local', $manager->getDefaultDriver());
        $this->assertSame(['config' => 'mini'], $store->resolveDriverConfig('local'));
        $manager->setDefaultDriver('naver');
        $store->mergeDriverConfigs(['naver' => ['clientId' => 'xe-client']]);

        $this->assertSame('naver', $config->get('captcha.xe.driver'));
        $this->assertSame('xe-client', $config->get('captcha.xe.apis.naver.clientId'));
        $this->assertSame('gd', $config->get('captcha.driver'));
        $this->assertArrayNotHasKey('naver', $config->get('captcha.apis'));
    }

    public function testBuiltinDriversExcludeManagerFactory(): void
    {
        $instance = new CaptchaManager($this->getContainer());

        $this->assertSame([
            'google',
            'local',
            'naver',
        ], $instance->supportedDriverNames());
        $this->assertTrue($instance->supportsDriver('local'));
        $this->assertFalse($instance->supportsDriver(''));
    }

    public function testMissingConfigThrowsOnlyInDebug(): void
    {
        $app = $this->getContainer();
        $instance = new CaptchaManager($app);

        $this->assertFalse($instance->available('naver'));
        $app->make('config')->set('app.debug', 'false');

        $this->assertFalse($instance->available('naver'));
        $app->make('config')->set('app.debug', true);
        $this->expectException(MissingConfigurationException::class);
        $instance->available('naver');
    }

    public function testUnknownDriverCannotReplaceValidDefault(): void
    {
        $manager = new CaptchaManager($this->getContainer());

        self::assertFalse($manager->available('unknown'));
        $this->expectException(InvalidDriverException::class);
        $manager->setDefaultDriver('unknown');
    }

    public function testNaverDriverResolvesFromCanonicalConfig(): void
    {
        $app = $this->getContainer();
        $app->instance('request', new Request);
        $app->instance(\Illuminate\Contracts\View\Factory::class, m::mock(Factory::class));
        $app->make('config')->set('captcha.apis.naver', ['clientId' => 'id', 'clientSecret' => 'secret']);
        $driver = (new CaptchaManager($app))->driver('naver');

        self::assertInstanceOf(NaverCaptcha::class, $driver);
        self::assertTrue($driver->available());
    }

    public function testBootMergesOnlyRegisteredPersistedDriversIntoRuntimeConfig(): void
    {
        $app = $this->getContainer();
        $stored = [
            'driver' => 'unregistered',
            'apis' => [
                'google' => ['siteKey' => 'persisted-site'],
                'unregistered' => ['secret' => 'must-not-be-loaded'],
            ],
        ];
        $entity = new ConfigEntity([
            'name' => 'captcha',
            'vars' => json_encode($stored),
        ]);
        /** @var ConfigManager&MockInterface $configs */
        $configs = m::mock(ConfigManager::class);
        $configs->shouldReceive('getOrNew')->with('captcha')->andReturn($entity);
        $app->instance(ConfigManager::class, $configs);
        $app->instance('request', new Request);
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
        $this->assertStringContainsString('data-sitekey="persisted-site"', $captcha->render());
    }

    private function getContainer()
    {
        $app = new Container;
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
