<?php

namespace Xpressengine\Device\Enums;

enum DeviceMode: string
{
    case DESKTOP = 'desktop';
    case MOBILE = 'mobile';

    public static function isDesktop(self|string $mode): bool
    {
        return $mode === self::DESKTOP || $mode === self::DESKTOP->value;
    }

    public static function isMobile(self|string $mode): bool
    {
        return $mode === self::MOBILE || $mode === self::MOBILE->value;
    }

    public static function getAll(): array
    {
        return [self::DESKTOP->value, self::MOBILE->value];
    }

    public static function isValid(string $mode): bool
    {
        return self::tryFrom($mode) !== null;
    }
}
