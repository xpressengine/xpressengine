<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\AppConfig\Providers;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\ServiceProvider;
use Xpressengine\AppConfig\Services\SmtpConfigService;
use Xpressengine\AppConfig\Stores\DebugConfigStore;
use Xpressengine\AppConfig\Stores\SmtpConfigStore;

final class AppConfigBindServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DebugConfigStore::class, static fn ($app) => new DebugConfigStore($app->make(Repository::class)));
        $this->app->singleton(SmtpConfigStore::class, static fn ($app) => new SmtpConfigStore($app->make(Repository::class)));
        $this->app->singleton(SmtpConfigService::class, static fn ($app) => new SmtpConfigService($app->make(SmtpConfigStore::class)));
    }
}
