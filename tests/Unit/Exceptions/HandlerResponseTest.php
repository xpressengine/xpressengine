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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use stdClass;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Tests\TestCase;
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
final class HandlerResponseTest extends TestCase
{
    // XE 테스트 부트스트랩은 앱 시작 중 site DB를 조회한다.
    // SQLite fixture 설정 전에 production 모드로 부팅한다.
    public function createApplication()
    {
        $previous = [
            'process' => getenv('APP_ENV'),
            'environment' => $_ENV['APP_ENV'] ?? null,
            'server' => $_SERVER['APP_ENV'] ?? null,
            'hasEnvironment' => array_key_exists('APP_ENV', $_ENV),
            'hasServer' => array_key_exists('APP_ENV', $_SERVER),
        ];

        putenv('APP_ENV=production');

        $_ENV['APP_ENV'] = 'production';
        $_SERVER['APP_ENV'] = 'production';

        try {
            return parent::createApplication();
        } finally {
            putenv(
                $previous['process'] === false
                    ? 'APP_ENV'
                    : 'APP_ENV='.$previous['process'],
            );

            if ($previous['hasEnvironment']) {
                $_ENV['APP_ENV'] = $previous['environment'];
            } else {
                unset($_ENV['APP_ENV']);
            }

            if ($previous['hasServer']) {
                $_SERVER['APP_ENV'] = $previous['server'];
            } else {
                unset($_SERVER['APP_ENV']);
            }
        }
    }

    public function test_guest_settings_access_redirects_to_login_with_alert(): void
    {
        $request = Request::create(
            uri: route('settings.user.index'),
            method: 'GET',
        );

        $route = app('router')->getRoutes()->match($request);
        $request->setRouteResolver(static fn () => $route);
        $request->setUserResolver(static fn () => new Guest());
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
        self::assertSame([
            'type' => 'warning',
            'message' => '로그인이 필요한 서비스입니다. 로그인 후 이용해주세요.',
        ], app('session.store')->get('alert'));
    }

    public function test_non_guest_access_denial_stays_on_xe_error_page(): void
    {
        $request = Request::create(
            uri: '/settings/restricted',
            method: 'GET',
        );

        $request->setUserResolver(
            static fn (): stdClass => new stdClass(),
        );

        $response = app(Handler::class)->render(
            $request,
            new AccessDeniedHttpException(),
        );

        self::assertSame(401, $response->getStatusCode());

        self::assertStringContainsString(
            'login-header error-401',
            (string) $response->getContent(),
        );
    }

    public function test_debug_http_500_renders_exception_details_and_trace(): void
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

    public function test_debug_http_500_json_request_keeps_json_response(): void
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
            new NotFoundHttpException(),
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
            new ServiceUnavailableHttpException(),
        );

        self::assertSame(503, $response->getStatusCode());
        self::assertStringContainsString(
            'login-header error-503',
            (string) $response->getContent(),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
            'session.driver' => 'array',
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('config', static function ($table): void {
            $table->string('site_key', 50)->default('default');
            $table->string('name', 255);
            $table->longText('vars')->default('');
            $table->primary([
                'site_key',
                'name',
            ]);
        });
    }
}
