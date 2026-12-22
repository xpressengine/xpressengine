<?php

namespace Xpressengine\Tests\Captcha;

use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\Support\LocalCaptchaVerifier;

class LocalCaptchaTest extends TestCase
{
    public function testInvalidShapesCannotReachTheLocalVerifierAndValidFormsUseTheirBackend(): void
    {
        $previous = Container::getInstance();
        $app = new Container;
        $engine = m::mock();
        $engine->shouldReceive('check')->once()->with('wrong')->andReturn(false);
        $engine->shouldReceive('check_api')->once()->with('answer', 'api-key', 'flat')->andReturn(true);
        $app->instance('captcha', $engine);
        Container::setInstance($app);

        try {
            $verifier = new LocalCaptchaVerifier;
            self::assertTrue($verifier->available());
            self::assertFalse($verifier->verify(Request::create('/'), 'captcha', 'default'));
            self::assertFalse($verifier->verify(Request::create('/', 'POST', ['captcha' => ['bad']]), 'captcha', 'default'));
            self::assertFalse($verifier->verify(Request::create('/', 'POST', ['captcha' => 'wrong']), 'captcha', 'default'));
            self::assertTrue($verifier->verify(Request::create('/', 'POST', ['captcha' => 'answer', 'key' => 'api-key']), 'captcha', 'flat'));
        } finally {
            Container::setInstance($previous);
            m::close();
        }
    }
}
