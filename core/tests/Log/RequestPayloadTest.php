<?php

/**
 * Class RequestPayloadTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Log
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Log;

use Illuminate\Container\Container as ApplicationContainer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Http\Request;
use Xpressengine\Log\Actions\WriteLogAction;
use Xpressengine\Log\Loggers\Concerns\AbstractRequestLogger;
use Xpressengine\Log\Loggers\UserLogger;
use Xpressengine\Log\Stores\LogStore;

/**
 * Class RequestPayloadTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Log
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RequestPayloadTest extends TestCase
{
    #[DataProvider('proxyContexts')]
    public function test_separates_trusted_ip_from_raw_context(
        array $proxies,
        string $expectedIp,
    ): void {
        $previousContainer = ApplicationContainer::getInstance();
        $previousProxies = Request::getTrustedProxies();
        $previousHeaders = Request::getTrustedHeaderSet();
        $previousForwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null;

        Request::setTrustedProxies($proxies, Request::HEADER_X_FORWARDED_FOR);

        $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.99';
        $request = Request::create(
            'http://example.test/settings/users',
            'POST',
            ['password' => 'private'],
            [],
            [],
            [
                'REMOTE_ADDR' => '192.0.2.10',
                'HTTP_X_FORWARDED_FOR' => '198.51.100.20',
            ],
        );

        $container = new ApplicationContainer;
        $container->instance('request', $request);
        ApplicationContainer::setInstance($container);

        $action = new WriteLogAction(new LogStore);

        try {
            $payload = $this->capture($request);
            $payload['data']['route'] = 'settings.users';
            $payload['data']['subject'] = 'account';
            $payload['ipaddress'] = '203.0.113.101';
            $record = (new ReflectionMethod($action, 'securityContext'))->invoke(
                $action,
                $payload,
                $request,
            );

            $record['ipaddress'] = (new ReflectionMethod($action, 'secureIp'))->invoke(
                $action,
                $request,
            );

            $this->assertSame($expectedIp, $record['ipaddress']);
            $this->assertSame('settings.users', $record['data']['route']);
            $this->assertSame('account', $record['data']['subject']);

            $this->assertSame(
                [
                    'remote_addr' => '192.0.2.10',
                    'http_x_forwarded_for' => '198.51.100.20',
                ],
                $record['data']['_security_context'],
            );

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
            'untrusted forwarded header' => [
                [],
                '192.0.2.10',
            ],
            'explicitly trusted proxy' => [
                [
                    '192.0.2.10',
                ],
                '198.51.100.20',
            ],
        ];
    }

    public function test_masks_nested_secrets_without_user_or_route(): void
    {
        $request = Request::create(
            '/',
            'POST',
            [
                'profile' => [
                    'Password' => 'secret',
                    'name' => 'Visible',
                ],
                'TOKEN' => [
                    'nested' => 'secret',
                ],
            ],
        );

        $payload = $this->capture($request);

        $this->assertSame('[REDACTED]', $payload['parameters']['profile']['Password']);
        $this->assertSame('[REDACTED]', $payload['parameters']['TOKEN']);
        $this->assertSame('Visible', $payload['parameters']['profile']['name']);
        $this->assertNull($payload['user_id']);
        $this->assertNull($payload['data']['route']);
    }

    public function test_url_omits_masked_query_parameters(): void
    {
        $request = Request::create(
            'https://example.test/settings?form[access_token]=private&tab=account',
        );

        $payload = $this->capture($request);

        self::assertSame('https://example.test/settings', $payload['url']);
        self::assertSame('[REDACTED]', $payload['parameters']['form']['access_token']);
        self::assertSame('account', $payload['parameters']['tab']);
        self::assertStringNotContainsString(
            'private',
            json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    public function test_query_drops_only_the_csrf_token(): void
    {
        $request = Request::create(
            'https://example.test/settings?_token=csrf-log-fixture&tab=account',
        );

        $payload = $this->capture($request);

        self::assertSame('https://example.test/settings', $payload['url']);
        self::assertSame(['tab' => 'account'], $payload['parameters']);
        self::assertStringNotContainsString(
            'csrf-log-fixture',
            json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    public function test_masks_large_secrets_before_truncation(): void
    {
        $secret = 'large-secret-fixture-';
        $request = Request::create(
            '/settings',
            'POST',
            [
                'token' => str_repeat($secret, 4_000),
                'tab' => 'account',
            ],
        );

        $payload = $this->capture($request);

        self::assertSame(
            ['token' => '[REDACTED]', 'tab' => 'account'],
            $payload['parameters'],
        );
        self::assertStringNotContainsString(
            $secret,
            json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    public function test_truncates_oversized_or_unencodable_input(): void
    {
        foreach ([
            [
                'large' => str_repeat(
                    '한',
                    30_000,
                ),
            ],
            [
                'invalid' => "\xff",
            ],
            [
                str_repeat(
                    'key',
                    30_000,
                ) => 'value',
            ],
        ] as $parameters) {
            $payload = $this->capture(Request::create('/', 'POST', $parameters));

            $this->assertTrue($payload['parameters']['__system_truncated__']);
            $this->assertLessThanOrEqual(
                65_535,
                strlen(json_encode($payload['parameters'], JSON_THROW_ON_ERROR)),
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function capture(Request $request): array
    {
        $logger = new UserLogger(new WriteLogAction(new LogStore));

        return (new ReflectionMethod(AbstractRequestLogger::class, 'preparePayload'))->invoke(
            $logger,
            $request,
            'Audit',
        );
    }
}
