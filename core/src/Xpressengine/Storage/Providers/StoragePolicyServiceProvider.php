<?php

declare(strict_types=1);

namespace Xpressengine\Storage\Providers;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Policies\FilePolicy;

final class StoragePolicyServiceProvider extends ServiceProvider
{
    public function boot(Gate $gate): void
    {
        $gate->policy(File::class, FilePolicy::class);
    }
}
