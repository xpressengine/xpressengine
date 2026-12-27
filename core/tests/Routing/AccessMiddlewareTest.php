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
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Http\Request;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Routing\Middlewares\AccessMiddleware;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Models\User;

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
    public function test_user_without_a_rating_cannot_bypass_menu_permissions(): void
    {
        $menu = new MenuItem;
        $menu->activated = 1;
        $user = $this->createStub(User::class);
        $user->method('getRating')->willReturn(null);
        $guard = $this->createStub(Guard::class);
        $guard->method('user')->willReturn($user);
        $gate = $this->createMock(Gate::class);
        $gate->expects($this->once())->method('denies')->with('access', $menu)->willReturn(true);

        $previous = Auth::getFacadeRoot();
        Auth::swap($guard);
        InstanceConfig::instance()->setMenuItem($menu);

        try {
            $this->expectException(AccessDeniedHttpException::class);
            (new AccessMiddleware($gate))->handle(Request::create('/'), static function () {
                self::fail('An unrated user must not bypass the gate.');
            });
        } finally {
            InstanceConfig::instance()->reset();
            Auth::swap($previous);
        }
    }

    public function test_missing_menu_stops_request(): void
    {
        InstanceConfig::instance()->reset();

        $middleware = new AccessMiddleware($this->createStub(Gate::class));

        $this->expectException(NotFoundHttpException::class);

        $middleware->handle(Request::create('/'), static function () {
            self::fail('A missing menu must never bypass its access gate.');
        });
    }
}
