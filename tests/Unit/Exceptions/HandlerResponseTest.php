<?php

/**
 * Class HandlerResponseTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Exceptions\Handler;
use Illuminate\Http\Request;
use stdClass;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Tests\ExceptionRenderingTestCase;
use Xpressengine\Settings\SettingsMiddleware;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Models\Guest;

/**
 * Class HandlerResponseTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HandlerResponseTest extends ExceptionRenderingTestCase
{
    public function test_guest_settings_redirect_includes_alert(): void
    {
        $request = Request::create(
            uri: route('settings.user.index'),
            method: 'GET',
        );

        $route = app('router')->getRoutes()->match($request);
        $request->setRouteResolver(static fn () => $route);
        $request->setUserResolver(static fn () => new Guest);
        app()->instance('request', $request);
        app('url')->setRequest($request);

        $response = app(SettingsMiddleware::class)->handle(
            $request,
            static fn () => response('unexpected'),
        );

        self::assertSame(302, $response->getStatusCode());
        self::assertSame(route('login'), $response->headers->get('Location'));
        self::assertSame(
            $request->fullUrl(),
            app('session.store')->get('url.intended'),
        );

        self::assertSame(
            [
                'type' => 'warning',
                'message' => '로그인이 필요한 서비스입니다. 로그인 후 이용해주세요.',
            ],
            app('session.store')->get('alert'),
        );
    }

    public function test_denied_members_see_xe_error_page(): void
    {
        $request = Request::create(
            uri: '/settings/restricted',
            method: 'GET',
        );

        $request->setUserResolver(
            static fn (): stdClass => new stdClass,
        );

        $response = app(Handler::class)->render(
            $request,
            new AccessDeniedHttpException,
        );

        self::assertSame(401, $response->getStatusCode());

        self::assertStringContainsString(
            'login-header error-401',
            (string) $response->getContent(),
        );
    }

    public function test_debug_500_shows_exception_and_trace(): void
    {
        config(['app.debug' => true]);

        $message = 'debug-http-500-regression';

        $response = app(Handler::class)->render(
            Request::create(
                uri: '/failure',
                method: 'GET',
            ),
            new HttpException(500, $message),
        );

        self::assertSame(500, $response->getStatusCode());

        $content = (string) $response->getContent();

        self::assertStringContainsString('HttpXpressengineException', $content);
        self::assertStringContainsString($message, $content);
        self::assertStringContainsString(__FUNCTION__, $content);
    }

    public function test_debug_500_preserves_json_response(): void
    {
        config(['app.debug' => true]);

        $response = app(Handler::class)->render(
            Request::create(
                uri: '/failure',
                method: 'GET',
                server: ['HTTP_ACCEPT' => 'application/json'],
            ),
            new HttpException(500, 'debug-http-500-json-regression'),
        );

        self::assertSame(500, $response->getStatusCode());

        self::assertStringContainsString(
            'application/json',
            (string) $response->headers->get('Content-Type'),
        );

        self::assertJson((string) $response->getContent());
    }

    public function test_debug_http_404_renders_exception_details(): void
    {
        config(['app.debug' => true]);

        $response = app(Handler::class)->render(
            Request::create(
                uri: '/missing',
                method: 'GET',
            ),
            new NotFoundHttpException,
        );

        self::assertSame(404, $response->getStatusCode());

        $content = (string) $response->getContent();

        self::assertStringContainsString('HttpXpressengineException', $content);
        self::assertStringContainsString(__FUNCTION__, $content);
    }

    public function test_debug_disabled_http_500_uses_xe_error_page(): void
    {
        config(['app.debug' => false]);

        $response = app(Handler::class)->render(
            Request::create(
                uri: '/failure',
                method: 'GET',
            ),
            new HttpException(500, 'hidden-production-error-detail'),
        );

        self::assertSame(500, $response->getStatusCode());

        $content = (string) $response->getContent();

        self::assertStringContainsString('login-header error-500', $content);
        self::assertStringNotContainsString(__FUNCTION__, $content);
    }

    public function test_debug_http_503_keeps_xe_maintenance_page(): void
    {
        config(['app.debug' => true]);

        $response = app(Handler::class)->render(
            Request::create(
                uri: '/maintenance',
                method: 'GET',
            ),
            new ServiceUnavailableHttpException,
        );

        self::assertSame(503, $response->getStatusCode());
        self::assertStringContainsString(
            'login-header error-503',
            (string) $response->getContent(),
        );
    }
}
