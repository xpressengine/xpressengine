<?php

/**
 * Trait IpMatch
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support;

/**
 * Trait IpMatch
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait IpMatch
{
    /**
     * Checks if a given IP address matches the specified CIDR subnet/s
     *
     * @param string $ip The IP address to check
     * @param mixed $cidrs The IP subnet (string) or subnets (array) in CIDR notation
     * @param string $match optional If provided, will contain the first matched IP subnet
     *
     * @return boolean TRUE if the IP matches a given subnet or FALSE if it does not
     *
     * @see https://gist.github.com/tott/7684443
     */
    protected function match($ip, $cidrs, &$match = null)
    {
        $address = ip2long($ip);

        if ($address === false) {
            return false;
        }

        foreach ((array) $cidrs as $cidr) {
            if (! str_contains($cidr, '/')) {
                $cidr .= '/32';
            }
            [$subnet, $prefix] = explode('/', $cidr, 2);
            $network = ip2long($subnet);

            if ($network === false || ! ctype_digit($prefix) || (int) $prefix > 32) {
                continue;
            }

            $mask = -1 << (32 - (int) $prefix);

            if (($address & $mask) === ($network & $mask)) {
                $match = $cidr;

                return true;
            }
        }

        return false;
    }
}
