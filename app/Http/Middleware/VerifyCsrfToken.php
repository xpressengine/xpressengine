<?php

/**
 * Class VerifyCsrfToken
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;
use Illuminate\Http\Exceptions\OriginMismatchException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class VerifyCsrfToken
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [];

    /**
     * Excepted routes
     *
     * @var array
     */
    protected static $additionalExcept = [];

    /**
     * Handle an incoming request.
     *
     * @param Request $request request
     * @param Closure $next to be called next
     *
     * @return Response
     *
     * @throws OriginMismatchException
     * @throws TokenMismatchException
     */
    public function handle($request, Closure $next)
    {
        $originalExcept = $this->except;

        $this->except = array_values(array_unique(array_merge(
            $originalExcept,
            static::$additionalExcept,
        )));

        try {
            return parent::handle($request, $next);
        } finally {
            $this->except = $originalExcept;
        }
    }

    /**
     * Register the route for excepted.
     *
     * @param string $path route path
     *
     * @return void
     */
    public static function setExcept($path)
    {
        if (empty($path)) {
            return;
        }

        static::$additionalExcept = array_values(array_unique(array_merge(
            static::$additionalExcept,
            [$path],
        )));
    }

    /**
     * Unregister the route for excepted.
     *
     * @param string $path route path
     *
     * @return void
     */
    public static function unsetExcept($path)
    {
        static::$additionalExcept = array_values(array_filter(
            static::$additionalExcept,
            function ($exceptPath) use ($path) {
                return $exceptPath !== $path;
            },
        ));
    }
}
