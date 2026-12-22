<?php

/**
 * Class NaverCaptchaTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Captcha;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request as ApiRequest;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Request;
use Illuminate\View\Factory;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\Drivers\NaverCaptcha;

/**
 * Class NaverCaptchaTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class NaverCaptchaTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testArrayTokenFailsBeforeAnyHttpRequest(): void
    {
        $request = Request::create('/', 'POST', [
            'naver_recaptcha_response' => ['bad'],
            'key' => 'valid',
        ]);
        /** @var NaverCaptcha&MockInterface $driver */
        $client = m::mock(Client::class);
        $client->shouldNotReceive('request');
        $driver = new NaverCaptcha('client', 'secret', $request, m::mock(Factory::class), $client);

        self::assertFalse($driver->verify());
        self::assertSame('https://openapi.naver.com/v1/captcha/ncaptcha.bin?key=a%26b', $driver->getImageUrl('a&b'));
    }

    public function testUnrelatedErrorPayloadIsNotExposedAsCaptchaErrors(): void
    {
        $request = Request::create('/', 'POST', ['naver_recaptcha_response' => 'answer', 'key' => 'key']);
        $client = m::mock(Client::class);
        $client->shouldReceive('request')->once()->andThrow(new RequestException(
            'Rejected',
            new ApiRequest('GET', 'https://example.test'),
            new Response(400, [], '{"message":"internal detail"}'),
        ));
        $driver = new NaverCaptcha('client', 'secret', $request, m::mock(Factory::class), $client);

        self::assertFalse($driver->verify());
        self::assertSame([], $driver->errors());
    }
}
