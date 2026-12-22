<?php

/**
 * Class XeThrottleRequests
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class XeThrottleRequests extends ThrottleRequests
{
    /**
     * Resolve request signature.
     *
     * @param Request $request
     * @return string
     * @throws RuntimeException
     */
    protected function resolveRequestSignature($request)
    {
        $userResolver = $request->getUserResolver();

        // Set custom user resolver
        $request->setUserResolver(function () use ($userResolver) {
            $user = $userResolver();

            if ($user instanceof User) {
                return $user;
            }

            return null;
        });

        $key = parent::resolveRequestSignature($request);

        // Restore user resolver
        $request->setUserResolver($userResolver);

        return $key;
    }
}
