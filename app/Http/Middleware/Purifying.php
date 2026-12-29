<?php

/**
 * Class Purifying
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
use Symfony\Component\HttpFoundation\InputBag;
use Xpressengine\Http\Request;

/**
 * Class Purifying
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Purifying
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (! $request->isManageRequest()) {
            // Keep query, body and files separate regardless of the accessor used downstream.
            $this->purifyBag($request->query);
            $this->purifyBag($request->request);

            if ($request->isJson() && $request->json() !== $request->request) {
                $this->purifyBag($request->json());
            }
        }

        return $next($request);
    }

    /**
     * Run the purifier for a given inputs.
     *
     * @param mixed $input inputs
     *
     * @return mixed
     */
    protected function execute($input)
    {
        if (is_array($input) === true) {
            return array_map(function ($item) {
                return $this->execute($item);
            }, $input);
        }

        return is_string($input) && $input !== strip_tags($input) ? app('purifier')->purify($input) : $input;
    }

    private function purifyBag(InputBag $bag): void
    {
        foreach ($bag as $key => $value) {
            if ($key === '_token') {
                continue;
            }

            $clean = $this->execute($value);

            if ($clean !== $value) {
                $bag->set($key, $clean);
            }
        }
    }
}
