<?php

/**
 * Class HttpExceptionRenderingTest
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
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\ExceptionRenderingTestCase;

/**
 * Class HttpExceptionRenderingTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HttpExceptionRenderingTest extends ExceptionRenderingTestCase
{
    public static function debugHtmlCases(): array
    {
        return [
            'debug 404' => [
                true,
                404,
                true,
            ],
            'debug 500' => [
                true,
                500,
                true,
            ],
            'maintenance stays themed' => [
                true,
                503,
                false,
            ],
            'production 404' => [
                false,
                404,
                false,
            ],
            'production 500' => [
                false,
                500,
                false,
            ],
            'string true is not debug' => [
                'true',
                500,
                false,
            ],
        ];
    }

    #[DataProvider('debugHtmlCases')]
    public function test_strict_debug_is_hidden_during_maintenance(
        bool|string $debug,
        int $status,
        bool $hasTrace,
    ): void {
        config([
            'app.debug' => $debug,
            'view.error.theme' => false,
        ]);

        Route::get('/common-http-exception', function () use ($status) {
            throw new HttpException(
                $status,
                'private-rendering-detail',
                headers: ['X-Exception-Test' => 'preserved'],
            );
        });

        $response = $this->get('/common-http-exception');

        $response->assertStatus($status)
            ->assertHeader('X-Exception-Test', 'preserved');

        $this->assertSame(
            $hasTrace,
            str_contains($response->getContent(), 'HttpExceptionRenderingTest.php'),
        );

        if ($status >= 500 && $debug !== true) {
            $response->assertDontSee('private-rendering-detail');
        }
    }

    public static function jsonDebugModes(): array
    {
        return [
            'debug' => [
                true,
            ],
            'production' => [
                false,
            ],
        ];
    }

    #[DataProvider('jsonDebugModes')]
    public function test_errors_keep_json_negotiation_and_headers(bool $debug): void
    {
        config(['app.debug' => $debug]);

        Route::get('/common-json-exception', function () {
            throw new HttpException(
                500,
                'private-json-detail',
                headers: ['X-Exception-Test' => 'preserved'],
            );
        });

        $response = $this->getJson('/common-json-exception');

        $response
            ->assertStatus(500)
            ->assertHeader('X-Exception-Test', 'preserved')
            ->assertJsonStructure(['message']);

        if (! $debug) {
            $response->assertDontSee('private-json-detail');
        }
    }

    public static function previousPages(): array
    {
        return [
            'no referer' => [
                null,
                true,
            ],
            'same path with another query' => [
                '/common-error-back?attempt=1',
                true,
            ],
            'different path' => [
                '/recovery?one=1&two=2',
                false,
            ],
            'invalid URL' => [
                'http://example.test:99999/bad',
                true,
            ],
        ];
    }

    #[DataProvider('previousPages')]
    public function test_back_navigation_compares_paths_not_queries(
        ?string $previous,
        bool $goHome,
    ): void {
        config([
            'app.debug' => false,
            'view.error.theme' => false,
        ]);

        Route::get('/common-error-back', function () {
            throw new HttpException(404, 'page not found');
        });

        $origin = rtrim(config('app.url'), '/');
        $referer = $previous !== null && str_starts_with(
            $previous,
            '/',
        ) ? $origin.$previous : $previous;

        $headers = $referer === null ? [] : ['Referer' => $referer];
        $response = $this->get($origin.'/common-error-back?attempt=2', $headers);
        $expected = $goHome ? url('/') : $referer;

        $response->assertStatus(404)->assertSee(
            'href="'.e($expected).'"',
            escape: false,
        );

        $response->assertSee(xe_trans($goHome ? 'xe::goToHome' : 'xe::back'));
    }
}
