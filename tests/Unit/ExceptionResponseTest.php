<?php

namespace Tests\Unit;

use App\Exceptions\Handler;
use Illuminate\Container\Container;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ExceptionResponseTest extends TestCase
{
    public function testEarlyJsonResponseKeepsHttpHeadersAndHidesServerErrors(): void
    {
        $handler = new Handler(new Container());
        $request = Request::create('/', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
        $error = new HttpException(503, 'private detail', headers: ['Retry-After' => '30']);

        $response = $handler->render($request, new RuntimeException('outer detail', 0, $error));

        $this->assertSame(503, $response->getStatusCode());
        $this->assertSame('30', $response->headers->get('Retry-After'));
        $this->assertJsonStringEqualsJsonString('{"message":"Service Unavailable"}', $response->getContent());
    }

    public function testHeadAlsoSuppressesAnExceptionSuppliedResponseOutsideTheRouter(): void
    {
        $handler = new Handler(new Container());
        $error = new HttpResponseException(new Response('body', 405, ['Allow' => 'POST']));

        $response = $handler->render(Request::create('/', 'HEAD'), $error);

        $this->assertSame(405, $response->getStatusCode());
        $this->assertSame('POST', $response->headers->get('Allow'));
        $this->assertSame('', $response->getContent());
    }
}
