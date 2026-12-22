<?php

namespace Xpressengine\Tests\Routing;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Http\Request;
use Xpressengine\Routing\AccessMiddleware;

class AccessMiddlewareTest extends TestCase
{
    public function testMissingMenuDeniesTheRequestBeforeAuthenticationOrTheNextHandler(): void
    {
        $middleware = new class extends AccessMiddleware {
            public function __construct()
            {
            }

            protected function getMenuItem()
            {
                return null;
            }
        };
        $this->expectException(NotFoundHttpException::class);
        $middleware->handle(Request::create('/'), static function () {
            self::fail('A missing menu must never bypass its access gate.');
        });
    }
}
