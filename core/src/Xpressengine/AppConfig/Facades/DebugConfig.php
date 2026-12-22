<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\AppConfig\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\AppConfig\Stores\DebugConfigStore;

final class DebugConfig extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DebugConfigStore::class;
    }
}
