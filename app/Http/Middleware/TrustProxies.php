<?php

/**
 * Class TrustProxies
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

/**
 * Class TrustProxies
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TrustProxies extends Middleware
{
    public function configure(Request $request): void
    {
        $request::setTrustedProxies([], $this->getTrustedHeaderNames());
        $this->setTrustedProxyIpAddresses($request);
    }

    /**
     * Laravel's fallback for combined masks would also trust X-Forwarded-Prefix.
     */
    protected function getTrustedHeaderNames(): int
    {
        $headers = config('trustedproxy.headers', Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO);

        return is_int($headers) ? $headers : 0;
    }

    /**
     * Only trust explicitly configured proxies, never a request's host suffix.
     */
    protected function setTrustedProxyIpAddresses(Request $request): void
    {
        if (! $this->proxies() && config('trustedproxy.proxies') === null) {
            return;
        }

        parent::setTrustedProxyIpAddresses($request);

        if (
            ! $request->isFromTrustedProxy()
            || ! ($request::getTrustedHeaderSet() & Request::HEADER_X_FORWARDED_PROTO)
            || $request->headers->has('X-Forwarded-Proto')
        ) {
            return;
        }

        // Older load balancers use vendor-specific headers instead of X-Forwarded-Proto.
        $headers = $request->headers;

        if (
            in_array(strtolower($headers->get('X-Forwarded-Ssl', '')), [
                '1',
                'on',
            ], true)
            || strtolower($headers->get('CloudFront-Forwarded-Proto', '')) === 'https'
            || strtoupper($headers->get('X-Proto', '')) === 'SSL'
            || (
                $headers->has('CF-Visitor')
                && (json_decode(
                    $headers->get('CF-Visitor'),
                    true,
                )['scheme'] ?? null) === 'https'
            )
        ) {
            $request->server->set('HTTPS', 'on');
        }
    }
}
