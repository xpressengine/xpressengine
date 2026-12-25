<?php

/**
 * Class MobileDetector
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Mobile;

use Detection\MobileDetect;
use Illuminate\Http\Request;
use Throwable;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Mobile\Stores\MobileModeCookieStore;

/**
 * Class MobileDetector
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileDetector
{
    private const string MODE_QUERY_PARAMETER = '_m';

    public function __construct(
        private readonly MobileDetect $mobileDetect,
        private readonly MobileModeCookieStore $cookieStore,
    ) {
    }

    public function detect(Request $request, bool $forceUserAgent = false): bool
    {
        if ($forceUserAgent) {
            return $this->detectByUserAgent($request);
        }

        $isMobile = $this->resolveFromModeParameter($request);

        if ($isMobile !== null) {
            $this->cookieStore->queue($isMobile);

            return $isMobile;
        }

        return $this->cookieStore->resolve($request) ?? false;
    }

    public function detectDeviceMode(Request $request, bool $forceUserAgent = false): DeviceMode
    {
        return $this->detect($request, $forceUserAgent) ? DeviceMode::MOBILE : DeviceMode::DESKTOP;
    }

    private function detectByUserAgent(Request $request): bool
    {
        try {
            $this->syncDetectorState($request);

            return $this->mobileDetect->isMobile() || $this->mobileDetect->isTablet();
        } catch (Throwable) {
            return false;
        }
    }

    private function syncDetectorState(Request $request): void
    {
        $this->mobileDetect->setHttpHeaders($request->server->all());
        $this->mobileDetect->setUserAgent($request->userAgent() ?? '');
    }

    private function resolveFromModeParameter(Request $request): ?bool
    {
        return $this->parseModeValue($request->input(key: self::MODE_QUERY_PARAMETER));
    }

    private function parseModeValue(mixed $value): ?bool
    {
        if (! is_scalar($value)) {
            return null;
        }

        return match ((string) $value) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }
}
