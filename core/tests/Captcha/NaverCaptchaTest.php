<?php

namespace Xpressengine\Tests\Captcha;

use Illuminate\Http\Request;
use Illuminate\View\Factory;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\Services\NaverCaptcha;
use Xpressengine\Presenter\Html\FrontendHandler;

class NaverCaptchaTest extends TestCase
{
    protected function tearDown(): void
    {
        m::close();
    }

    public function testArrayTokenFailsBeforeAnyHttpRequest(): void
    {
        $request = Request::create('/', 'POST', ['naver_recaptcha_response' => ['bad'], 'key' => 'valid']);
        $driver = m::mock(NaverCaptcha::class, [
            'client', 'secret', $request, m::mock(FrontendHandler::class), m::mock(Factory::class),
        ])->makePartial()->shouldAllowMockingProtectedMethods();
        $driver->shouldNotReceive('createClient');

        self::assertFalse($driver->verify());
        self::assertSame('https://openapi.naver.com/v1/captcha/ncaptcha.bin?key=a%26b', $driver->getImgSrc('a&b'));
    }
}
