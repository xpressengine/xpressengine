<?php

namespace Xpressengine\Tests\Log;

use Illuminate\Contracts\Foundation\Application;
use PHPUnit\Framework\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Log\AbstractLogger;
use Xpressengine\Log\Models\Log;

class RequestPayloadTest extends TestCase
{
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

    private function logger(): AbstractLogger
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
