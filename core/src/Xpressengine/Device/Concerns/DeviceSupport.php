<?php

/**
 * Trait DeviceSupport
 *
 * @category    Device
 * @package     Xpressengine\Device\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Device\Concerns;

use Xpressengine\Device\Enums\DeviceMode;

/**
 * Trait DeviceSupport
 *
 * Component support metadata, independent of request detection.
 *
 * @category    Device
 * @package     Xpressengine\Device\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait DeviceSupport
{
    protected static $supportDesktop = true;

    protected static $supportMobile = false;

    public function supportAll(): array
    {
        return [
            DeviceMode::DESKTOP->value => static::supportDesktop(),
            DeviceMode::MOBILE->value => static::supportMobile(),
        ];
    }

    public static function supportDesktop(): bool
    {
        return static::$supportDesktop;
    }

    public static function supportMobile(): bool
    {
        return static::$supportMobile;
    }

    public static function supportsDeviceMode(mixed $deviceMode): ?bool
    {
        if (! $deviceMode instanceof DeviceMode && ! is_string($deviceMode)) {
            return null;
        }

        if (DeviceMode::isDesktop($deviceMode)) {
            return static::supportDesktop();
        }

        if (DeviceMode::isMobile($deviceMode)) {
            return static::supportMobile();
        }

        return null;
    }
}
