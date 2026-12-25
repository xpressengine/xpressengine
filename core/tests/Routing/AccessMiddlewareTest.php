<?php

/**
 * Class AccessMiddlewareTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Routing;

use Illuminate\Contracts\Auth\Access\Gate;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Http\Request;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Routing\Middlewares\AccessMiddleware;

/**
 * Class AccessMiddlewareTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AccessMiddlewareTest extends TestCase
{
    public function test_missing_menu_rejects_request_before_next_handler(): void
    {
        InstanceConfig::instance()->reset();

        $middleware = new AccessMiddleware($this->createStub(Gate::class));

        $this->expectException(NotFoundHttpException::class);

        $middleware->handle(Request::create('/'), static function () {
            self::fail('A missing menu must never bypass its access gate.');
        });
    }
}
