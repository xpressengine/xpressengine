<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Captcha;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\CaptchaManager;

class CaptchaManagerTest extends TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testCreateGoogleDriver()
    {
        $app = $this->getContainer();
        $app->instance('request', m::mock('Illuminate\Http\Request'));
        $app->instance('xe.frontend', m::mock('Xpressengine\Presenter\Html\FrontendHandler'));
        $instance = new CaptchaManager($app);

        $driver = $instance->createGoogleDriver();

        $this->assertInstanceOf('Xpressengine\Captcha\Services\GoogleRecaptcha', $driver);
    }

    public function testGetAndSetDefaultDriver()
    {
        $instance = new CaptchaManager($this->getContainer());

        $this->assertEquals('google', $instance->getDefaultDriver());

        $instance->setDefaultDriver('another');

        $this->assertEquals('another', $instance->getDefaultDriver());
    }

    public function testBuiltinDriverListDoesNotExposeTheManagerFactory()
    {
        $instance = new CaptchaManager($this->getContainer());
        $this->assertSame(['google', 'local', 'naver'], $instance->supportedDriverNames());
        $this->assertFalse($instance->supportsDriver(''));
    }

    public function testMissingConfigurationIsUnavailableButDebugExposesIt()
    {
        $app = $this->getContainer();
        $instance = new CaptchaManager($app);
        $this->assertFalse($instance->available('naver'));
        $app->make('config')->set('app.debug', true);
        $this->expectException(\Xpressengine\Captcha\Exceptions\ConfigurationNotExistsException::class);
        $instance->available('naver');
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
                        'secret' => 'secret_str',
                    ],
                ],
            ],
        ]));

        return $app;
    }
}
