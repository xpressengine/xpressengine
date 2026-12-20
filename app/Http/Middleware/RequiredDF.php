<?php

/**
 * Class RequiredDF
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Middleware;

use App\Facades\XeDynamicField;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Xpressengine\User\UserInterface;

/**
 * Class RequiredDF
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RequiredDF
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request request
     * @param Closure $next to be called next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (! Auth::check()) {
            return $next($request);
        }

        /** @var UserInterface&Model $user */
        $user = Auth::user();

        if (
            ! $user->isAdmin()
            && ! $request->routeIs(app('config')->get('xe.dynamicField.required.exceptRouteNames'))
        ) {
            $fields = XeDynamicField::gets('user');

            if (blank($fields)) {
                return $next($request);
            }

            $rules = Collection::make($fields)->filter(function ($field) {
                return $field->isEnabled();
            })->map(function ($field) {
                return $field->getRules();
            })->collapse()->filter(function ($rules) {
                $rules = array_map('\Illuminate\Support\Str::snake', explode('|', $rules));

                return in_array('required', $rules);
            })->map(function () {
                return 'required';
            });

            /** @var UserInterface&Model $user */
            $user = Auth::user();

            if (Validator::make($user->getAttributes(), $rules->all())->fails()) {
                return redirect()->route('auth.register.add');
            }
        }

        return $next($request);
    }
}
