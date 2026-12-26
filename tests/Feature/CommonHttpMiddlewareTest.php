<?php

/**
 * Class CommonHttpMiddlewareTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

use function Illuminate\Support\defer;

/**
 * Class CommonHttpMiddlewareTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CommonHttpMiddlewareTest extends TestCase
{
    public function test_cors_preflight_allows_only_configured_origin(): void
    {
        config([
            'cors.paths' => [
                'api/*',
            ],
            'cors.allowed_origins' => [
                'https://allowed.example.test',
            ],
            'cors.allowed_methods' => [
                'GET',
            ],
            'cors.allowed_headers' => [
                'X-Requested-With',
            ],
            'cors.supports_credentials' => false,
        ]);

        $this->options(
            '/api/common-cors',
            [],
            [
                'Origin' => 'https://allowed.example.test',
                'Access-Control-Request-Method' => 'GET',
            ],
        )
            ->assertStatus(204)
            ->assertHeader('Access-Control-Allow-Origin', 'https://allowed.example.test');

        $denied = $this->options(
            '/api/common-cors',
            [],
            [
                'Origin' => 'https://other.example.test',
                'Access-Control-Request-Method' => 'GET',
            ],
        );

        $this->assertNotContains(
            $denied->headers->get('Access-Control-Allow-Origin'),
            [
                'https://other.example.test',
                '*',
            ],
        );
    }

    public static function deferredResponses(): array
    {
        return [
            'successful response' => [
                200,
                false,
                [
                    'executed',
                ],
            ],
            'failed response' => [
                500,
                false,
                [],
            ],
            'explicit always callback' => [
                500,
                true,
                [
                    'executed',
                ],
            ],
        ];
    }

    #[DataProvider('deferredResponses')]
    public function test_callbacks_follow_the_http_response(
        int $status,
        bool $always,
        array $expected,
    ): void {
        $executed = [];
        Route::get('/common-deferred', function () use (&$executed, $status, $always) {
            defer(
                function () use (&$executed) {
                    $executed[] = 'executed';
                },
                always: $always,
            );

            return response('queued', $status);
        });

        $this->get('/common-deferred')->assertStatus($status);

        $this->assertSame($expected, $executed);
    }
}
