<?php

namespace Xpressengine\Device\Concerns;

use Xpressengine\Device\Enums\DeviceMode;

trait DeviceSupport
{
    protected static $supportDesktop = true;
    protected static $supportMobile = false;

    public function supportAll(): array
    {
        return [DeviceMode::DESKTOP->value => static::supportDesktop(), DeviceMode::MOBILE->value => static::supportMobile()];
    }

    public static function supportDesktop(): bool
    {
        return static::$supportDesktop;
    }

    public static function supportMobile(): bool
    {
        return static::$supportMobile;
    }

    public static function supportsDeviceMode(mixed $mode): ?bool
    {
        if (! $mode instanceof DeviceMode && ! is_string($mode)) {
            return null;
        }
        if (DeviceMode::isDesktop($mode)) {
            return static::supportDesktop();
        }
        if (DeviceMode::isMobile($mode)) {
            return static::supportMobile();
        }
        return null;
    }
}
