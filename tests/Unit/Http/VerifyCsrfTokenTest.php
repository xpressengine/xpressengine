<?php

/**
 * Class VerifyCsrfTokenTest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Session\TokenMismatchException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class VerifyCsrfTokenTest
 *
 * @category    Unit
 * @package     Tests\Unit\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class VerifyCsrfTokenTest extends TestCase
{
    public function test_rejects_writes_without_session_csrf_token(): void
    {
        $application = $this->createStub(Application::class);
        $application->method('runningInConsole')->willReturn(false);
        $middleware = new VerifyCsrfToken($application, new Encrypter(str_repeat('x', 16)));

        $session = new Store('csrf-test', new ArraySessionHandler(1));
        $session->put('_token', 'session-token');

        $request = Request::create('/csrf-test/protected', 'POST');
        $request->setLaravelSession($session);

        $this->expectException(TokenMismatchException::class);

        $middleware->handle(
            $request,
            static fn () => self::fail('The write request reached the controller.'),
        );
    }

    public function test_matching_token_queues_xsrf_cookie(): void
    {
        $application = $this->createStub(Application::class);
        $application->method('runningInConsole')->willReturn(false);
        $middleware = new VerifyCsrfToken($application, new Encrypter(str_repeat('x', 16)));
        $session = new Store('csrf-test', new ArraySessionHandler(1));
        $session->put('_token', 'session-token');

        $request = Request::create(
            '/csrf-test/protected',
            'POST',
            ['_token' => 'session-token'],
        );

        $request->setLaravelSession($session);

        $previous = Container::getInstance();
        $container = new Container();
        $container->instance('config', new Repository([
            'session' => [
                'lifetime' => 60,
                'path' => '/',
                'domain' => null,
                'secure' => true,
            ],
        ]));

        Container::setInstance($container);

        try {
            $response = $middleware->handle(
                $request,
                static fn () => new Response('accepted'),
            );
        } finally {
            Container::setInstance($previous);
        }

        self::assertSame('accepted', $response->getContent());

        [$cookie] = $response->headers->getCookies();

        self::assertSame('XSRF-TOKEN', $cookie->getName());
        self::assertSame('session-token', $cookie->getValue());
        self::assertTrue($cookie->isSecure());
    }
}
