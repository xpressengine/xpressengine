<?php

/**
 * Enum DeviceMode
 *
 * @category    Device
 * @package     Xpressengine\Device\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Device\Enums;

/**
 * Enum DeviceMode
 *
 * Shared rendering mode contract; request detection belongs to Mobile.
 *
 * @category    Device
 * @package     Xpressengine\Device\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
enum DeviceMode: string
{
    case DESKTOP = 'desktop';
    case MOBILE = 'mobile';

    public static function isDesktop(self|string $deviceMode): bool
    {
        return self::normalize($deviceMode) === self::DESKTOP;
    }

    public static function isMobile(self|string $deviceMode): bool
    {
        return self::normalize($deviceMode) === self::MOBILE;
    }

    public static function getAll(): array
    {
        return [
            self::DESKTOP->value,
            self::MOBILE->value,
        ];
    }

    public static function isValid(string $mode): bool
    {
        return self::tryFrom($mode) instanceof self;
    }

    private static function normalize(self|string $deviceMode): ?self
    {
        if ($deviceMode instanceof self) {
            return $deviceMode;
        }

        return self::tryFrom($deviceMode);
    }
}
