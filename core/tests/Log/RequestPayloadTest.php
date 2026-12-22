<?php

namespace Xpressengine\Tests\Log;

use Illuminate\Container\Container as ApplicationContainer;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Arr;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Log\AbstractLogger;
use Xpressengine\Log\LogHandler;
use Xpressengine\Log\Repositories\LogRepository;
use Xpressengine\Register\Container as Register;
use Xpressengine\Log\Models\Log;

class RequestPayloadTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    #[DataProvider('proxyContexts')]
    public function testPersistenceKeepsTrustedClientIpAndSeparatesRawNetworkContext(array $proxies, string $expectedIp): void
    {
        $previousContainer = ApplicationContainer::getInstance();
        $previousProxies = Request::getTrustedProxies();
        $previousHeaders = Request::getTrustedHeaderSet();
        $previousForwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null;
        Request::setTrustedProxies($proxies, Request::HEADER_X_FORWARDED_FOR);
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.99';
        $request = Request::create('http://example.test/settings/users', 'POST', ['password' => 'private'], [], [], [
            'REMOTE_ADDR' => '192.0.2.10',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.20',
        ]);
        $container = new ApplicationContainer;
        $container->instance('request', $request);
        ApplicationContainer::setInstance($container);
        $record = null;
        $repository = Mockery::mock(LogRepository::class);
        $repository->shouldReceive('create')->once()->andReturnUsing(function (array $data) use (&$record) {
            $record = $data;
            return new Log;
        });

        try {
            $payload = $this->logger()->capture($request);
            $payload['data']['route'] = 'settings.users';
            $payload['data']['subject'] = 'account';
            $payload['ipaddress'] = '203.0.113.101';
            (new LogHandler(new Register(Arr::class), $repository))->log($payload);

            $this->assertSame($expectedIp, $record['ipaddress']);
            $this->assertSame('settings.users', $record['data']['route']);
            $this->assertSame('account', $record['data']['subject']);
            $this->assertSame([
                'remote_addr' => '192.0.2.10',
                'http_x_forwarded_for' => '198.51.100.20',
            ], $record['data']['_security_context']);
            $this->assertSame('[REDACTED]', $record['parameters']['password']);
        } finally {
            ApplicationContainer::setInstance($previousContainer);
            Request::setTrustedProxies($previousProxies, $previousHeaders);
            if ($previousForwarded === null) {
                unset($_SERVER['HTTP_X_FORWARDED_FOR']);
            } else {
                $_SERVER['HTTP_X_FORWARDED_FOR'] = $previousForwarded;
            }
        }
    }

    public static function proxyContexts(): array
    {
        return [
            'untrusted forwarded header' => [[], '192.0.2.10'],
            'explicitly trusted proxy' => [['192.0.2.10'], '198.51.100.20'],
        ];
    }

    public function testNestedSecretsAreMaskedEvenWithoutAnAuthenticatedUserOrRoute(): void
    {
        $request = Request::create('/', 'POST', [
            'profile' => ['Password' => 'secret', 'name' => 'Visible'],
            'TOKEN' => ['nested' => 'secret'],
        ]);
        $payload = $this->logger()->capture($request);
        $this->assertSame('[REDACTED]', $payload['parameters']['profile']['Password']);
        $this->assertSame('[REDACTED]', $payload['parameters']['TOKEN']);
        $this->assertSame('Visible', $payload['parameters']['profile']['name']);
        $this->assertNull($payload['user_id']);
        $this->assertNull($payload['data']['route']);
    }

    public function testOversizedOrUnencodableParametersDoNotReachTheLogColumn(): void
    {
        foreach ([['large' => str_repeat('한', 30000)], ['invalid' => "\xff"], [str_repeat('key', 30000) => 'value']] as $parameters) {
            $payload = $this->logger()->capture(Request::create('/', 'POST', $parameters));
            $this->assertTrue($payload['parameters']['__system_truncated__']);
            $this->assertLessThanOrEqual(65535, strlen(json_encode($payload['parameters'], JSON_THROW_ON_ERROR)));
        }
    }

    private function logger()
    {
        return new class extends AbstractLogger {
            public function __construct() {}
            public function initLogger(Application $app) {}
            public function renderDetail(Log $log) {}
            public function capture(Request $request): array
            {
                return $this->loadRequest($request);
            }
        };
    }
}
