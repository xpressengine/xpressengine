<?php

/**
 * Class XeThrottleRequests
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use RuntimeException;
use Xpressengine\User\Models\User;

/**
 * Class XeThrottleRequests
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class XeThrottleRequests extends ThrottleRequests
{
    /**
     * Resolve request signature.
     *
     * @param Request $request
     *
     * @return string
     *
     * @throws RuntimeException
     */
    protected function resolveRequestSignature($request)
    {
        $userResolver = $request->getUserResolver();
        $user = $request->user();
        $request->setUserResolver(static fn () => $user instanceof User ? $user : null);

        try {
            return parent::resolveRequestSignature($request);
        } finally {
            $request->setUserResolver($userResolver);
        }
    }
}
