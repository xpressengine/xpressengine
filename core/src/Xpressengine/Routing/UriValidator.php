<?php

/**
 * Class UriValidator
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Routing;

use Illuminate\Http\Request;
use Illuminate\Routing\Matching\ValidatorInterface;
use Illuminate\Routing\Route;

/**
 * Class UriValidator
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UriValidator implements ValidatorInterface
{
    use InstanceRouteChecker;

    /**
     * Validate a given rule against a route and request.
     *
     * @param Route $route illuminate route
     * @param Request $request illuminate request
     */
    public function matches(Route $route, Request $request): bool
    {
        if ($request->is('/') && $this->isInstance($route)) {
            return $route->uri() === $route->getPrefix();
        }

        $path = $request->decodedPath() == '/' ? '/' : '/'.$request->decodedPath();

        return preg_match($route->getCompiled()->getRegex(), $path);
    }
}
