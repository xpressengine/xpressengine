<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\AppConfig\Providers;

use Illuminate\Support\ServiceProvider;

final class AppConfigServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(AppConfigBindServiceProvider::class);
    }
}
