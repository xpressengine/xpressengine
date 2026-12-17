<?php

namespace Xpressengine\Mobile\Providers;

use Illuminate\Contracts\Cookie\QueueingFactory;
use Illuminate\Support\ServiceProvider;
use Jenssegers\Agent\Agent;
use Xpressengine\Mobile\MobileDetector;

class MobileServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MobileDetector::class, fn ($app) => new MobileDetector(
            new Agent,
            $app->make(QueueingFactory::class),
        ));
        $this->app->alias(MobileDetector::class, 'xe.mobile');
    }
}
