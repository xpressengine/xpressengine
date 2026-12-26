<?php

/**
 * Class GoogleRecaptchaTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Captcha;

use Illuminate\Http\Request;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReCaptcha\ReCaptcha;
use ReCaptcha\Response;
use RuntimeException;
use Xpressengine\Captcha\Drivers\GoogleRecaptcha;
use Xpressengine\Presenter\Html\FrontendHandler;

/**
 * Class GoogleRecaptchaTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GoogleRecaptchaTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public static function requestTransports(): array
    {
        return [
            'query' => [
                'GET',
                false,
            ],
            'form' => [
                'POST',
                false,
            ],
            'json' => [
                'POST',
                true,
            ],
        ];
    }

    #[DataProvider('requestTransports')]
    public function test_verify(string $method, bool $json): void
    {
        $request = $this->makeRequest($method, $json, 'val');
        /** @var ReCaptcha&MockInterface $client */
        $client = m::mock(ReCaptcha::class);
        $instance = new GoogleRecaptcha(
            'site',
            'secret',
            $request,
            m::mock(FrontendHandler::class),
            $client,
        );

        /** @var Response&MockInterface $mockResponse */
        $mockResponse = m::mock('ReCaptcha\Response');
        $mockResponse->shouldReceive('isSuccess')->andReturn(true);

        $client->shouldReceive('setExpectedHostname')
            ->once()
            ->with('localhost')
            ->andReturnSelf();
        $client->shouldReceive('verify')
            ->once()
            ->with('val', '0.0.0.0')
            ->andReturn($mockResponse);

        $result = $instance->verify();

        $this->assertTrue($result);
    }

    #[DataProvider('requestTransports')]
    public function test_array_response_skips_google(string $method, bool $json): void
    {
        $request = $this->makeRequest($method, $json, ['not-a-token']);
        /** @var ReCaptcha&MockInterface $client */
        $client = m::mock(ReCaptcha::class);
        $client->shouldNotReceive('verify');

        $instance = new GoogleRecaptcha(
            'site',
            'secret',
            $request,
            m::mock(FrontendHandler::class),
            $client,
        );

        $this->assertFalse($instance->verify());
        $this->assertSame([], $instance->errors());
    }

    public function test_transport_failure_hides_stale_errors(): void
    {
        /** @var ReCaptcha&MockInterface $client */
        $client = m::mock(ReCaptcha::class);
        $client->shouldReceive('setExpectedHostname')
            ->twice()
            ->with('localhost')
            ->andReturnSelf();
        $client->shouldReceive('verify')
            ->once()
            ->ordered()
            ->with('val', '0.0.0.0')
            ->andReturn(new Response(false, ['invalid-input-response']));
        $client->shouldReceive('verify')
            ->once()
            ->ordered()
            ->with('val', '0.0.0.0')
            ->andThrow(new RuntimeException('Transport failed: secret=recaptcha-fixture-secret'));

        $driver = new GoogleRecaptcha(
            'site',
            'recaptcha-fixture-secret',
            $this->makeRequest('POST', false, 'val'),
            m::mock(FrontendHandler::class),
            $client,
        );

        self::assertFalse($driver->verify());
        self::assertSame(['invalid-input-response'], $driver->errors());

        self::assertFalse($driver->verify());
        self::assertSame([], $driver->errors());
    }

    public function test_escapes_site_key_when_rendering(): void
    {
        /** @var FrontendHandler&MockInterface $frontend */
        $frontend = m::mock(FrontendHandler::class);
        $frontend->shouldReceive('js->appendTo->load');
        $driver = new GoogleRecaptcha(
            'bad" onload="value',
            'secret',
            new Request(),
            $frontend,
        );

        self::assertStringContainsString(
            'data-sitekey="bad&quot; onload=&quot;value"',
            $driver->render(),
        );
    }

    private function makeRequest(string $method, bool $json, mixed $response): Request
    {
        $input = ['g-recaptcha-response' => $response];

        $server = [
            'HTTP_HOST' => 'localhost',
            'REMOTE_ADDR' => '0.0.0.0',
        ];

        return $json
            ? Request::create(
                '/',
                $method,
                server: $server + ['CONTENT_TYPE' => 'application/json'],
                content: json_encode($input, JSON_THROW_ON_ERROR),
            )
            : Request::create(
                '/',
                $method,
                $input,
                server: $server,
            );
    }
}
