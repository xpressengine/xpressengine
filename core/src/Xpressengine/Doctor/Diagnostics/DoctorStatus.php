<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\Doctor\Diagnostics;

enum DoctorStatus: string
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Error = 'error';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'OK',
            self::Warning => 'WARN',
            self::Error => 'FAIL',
            self::Skipped => 'SKIP',
        };
    }
}
