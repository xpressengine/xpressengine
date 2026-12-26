<?php

/**
 * Class Admin
 *
 * @category    User
 * @package     Xpressengine\User\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Guard;
use Xpressengine\Http\Request;
use Xpressengine\User\Guard as UserGuard;

/**
 * Class Admin
 *
 * 관리자 2단계 인증 미들웨어
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Admin
{
    /**
     * The Guard implementation.
     *
     * @var UserGuard
     */
    protected $auth;

    /**
     * Create a new middleware instance.
     *
     * @param UserGuard $auth authmanager
     *
     * @return void
     */
    public function __construct(Guard $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Handle an incoming request.
     *
     * @param Request $request request
     * @param Closure $next next middleware caller
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (! $this->auth->check()) {
            if ($request->ajax()) {
                return response('Unauthorized.', 401);
            } else {
                return redirect()->guest('auth/login');
            }
        }

        if (! $this->auth->checkAdminAuth(true)) {
            if ($request->ajax()) {
                return response('Unauthorized.', 401);
            } else {
                if ($request->isManageRequest() == true) {
                    return redirect()->route(
                        'settings.auth.admin',
                        ['redirectUrl' => $request->fullUrl()],
                    );
                } else {
                    return redirect()->route('auth.admin', ['redirectUrl' => $request->fullUrl()]);
                }
            }
        }

        return $next($request);
    }
}
