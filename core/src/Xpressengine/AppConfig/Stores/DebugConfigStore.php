<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\AppConfig\Stores;

use Illuminate\Contracts\Config\Repository;

final readonly class DebugConfigStore
{
    public function __construct(private Repository $configRepository)
    {
    }

    public function isDebugEnabled(): bool
    {
        return $this->configRepository->get('app.debug', false) === true;
    }
}
