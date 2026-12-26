<?php

/**
 * Class ShareLocalizeSession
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
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;

/**
 * Class ShareLocalizeSession
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ShareLocalizeSession
{
    /**
     * Application instance
     *
     * @var Application
     */
    private $app;

    /**
     * LangPreprocessor constructor.
     *
     * @param Application $app Application instance
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Handle an incoming request.
     *
     * @param Request $request request
     * @param Closure $next to be called next
     *
     * @return mixed
     *
     * @throws BindingResolutionException
     * @throws DecryptException
     */
    public function handle($request, Closure $next)
    {
        if ($id = $this->getShareSessionId($request)) {
            $this->app->make('session')->flush();
            $this->app->make('session')->setId($id);
            $this->app->make('session')->start();
        }

        if ($request->method() === 'GET' && array_has($queries = $request->query->all(), '_s')) {
            $queries = array_except($queries, '_s');

            return redirect($request->url().(filled($queries) ? '?'.http_build_query($queries) : ''));
        }

        return $next($request);
    }

    /**
     * Get the session id for shared
     *
     * @param Request $request request
     *
     * @return null|string
     *
     * @throws BindingResolutionException
     * @throws DecryptException
     */
    protected function getShareSessionId($request)
    {
        if (! $this->isShouldSessionBeShared($request)) {
            return null;
        }

        return $this->app->make('session')->isValidId($id = decrypt($request->query('_s'))) ? $id : null;
    }

    /**
     * Determine if the session id should be shared
     *
     * @param Request $request request
     *
     * @return bool
     *
     * @throws BindingResolutionException
     */
    protected function isShouldSessionBeShared($request)
    {
        return $this->app->make('config')['xe.lang.locale_type'] === 'domain'
            && $request->method() === 'GET'
            && $request->query('_s');
    }
}
