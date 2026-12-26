<?php

/**
 * Class ExceptionResponseTest
 *
 * @category    Unit
 * @package     Tests\Unit
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit;

use App\Exceptions\Handler;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Support\Exceptions\HttpXpressengineException;

/**
 * Class ExceptionResponseTest
 *
 * @category    Unit
 * @package     Tests\Unit
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ExceptionResponseTest extends TestCase
{
    public function test_early_json_keeps_headers_but_hides_errors(): void
    {
        $handler = new Handler(new Container());
        $request = Request::create(
            '/',
            'GET',
            server: ['HTTP_ACCEPT' => 'application/json'],
        );

        $error = new HttpException(
            503,
            'private detail',
            headers: ['Retry-After' => '30'],
        );

        $response = $handler->render(
            $request,
            new RuntimeException('outer detail', 0, $error),
        );

        $this->assertSame(503, $response->getStatusCode());
        $this->assertSame('30', $response->headers->get('Retry-After'));
        $this->assertJsonStringEqualsJsonString(
            '{"message":"Service Unavailable"}',
            $response->getContent(),
        );
    }

    public function test_prepare_events_receive_both_exceptions(): void
    {
        $container = new Container();
        $container->instance('events', $events = new Dispatcher($container));
        $handler = new Handler($container);
        $seen = [];

        foreach ([
            'before',
            'after',
        ] as $phase) {
            $events->listen("exception.handler:prepare.{$phase}", function ($error) use (
                $phase,
                &$seen
            ) {
                $seen[] = [
                    $phase,
                    $error,
                ];
            });
        }

        $error = new HttpException(503, 'private detail');
        $request = Request::create(
            '/',
            'GET',
            server: ['HTTP_ACCEPT' => 'application/json'],
        );

        /** @var JsonResponse $response */
        $response = $handler->render($request, $error);

        $this->assertInstanceOf(HttpXpressengineException::class, $response->exception);
        $this->assertSame($error, $response->exception->getPrevious());

        $this->assertSame(
            [
                [
                    'before',
                    $error,
                ],
                [
                    'after',
                    $response->exception,
                ],
            ],
            $seen,
        );
    }

    public function test_listener_errors_preserve_original_response(): void
    {
        $container = new Container();
        $container->instance('events', $events = new Dispatcher($container));
        $handler = new Handler($container);
        $request = Request::create(
            '/',
            'GET',
            server: ['HTTP_ACCEPT' => 'application/json'],
        );

        $seen = [];

        $events->listen('exception.handler:prepare.before', function () use (
            $handler,
            $request,
            &$seen
        ) {
            $seen[] = 'before';

            if (count($seen) === 1) {
                $handler->render($request, new RuntimeException('nested'));
            }

            throw new RuntimeException('listener failed');
        });

        $events->listen('exception.handler:prepare.after', function () use (&$seen) {
            $seen[] = 'after';

            throw new RuntimeException('listener failed');
        });

        $response = $handler->render($request, new HttpException(503, 'private detail'));

        $this->assertSame(
            [
                'before',
                'after',
            ],
            $seen,
        );

        $this->assertSame(503, $response->getStatusCode());
        $this->assertJsonStringEqualsJsonString(
            '{"message":"Service Unavailable"}',
            $response->getContent(),
        );
    }

    public function test_head_omits_error_body_outside_router(): void
    {
        $handler = new Handler(new Container());
        $error = new HttpResponseException(new Response('body', 405, ['Allow' => 'POST']));

        $response = $handler->render(Request::create('/', 'HEAD'), $error);

        $this->assertSame(405, $response->getStatusCode());
        $this->assertSame('POST', $response->headers->get('Allow'));
        $this->assertSame('', $response->getContent());
    }
}
