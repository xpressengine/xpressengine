<?php

declare(strict_types=1);

namespace Xpressengine\PHPStan;

use Xpressengine\Support\CacheableEloquentRepositoryTrait;

/** Concrete consumer for analysing the repository trait exposed to plugins. */
class CacheableRepository
{
    use CacheableEloquentRepositoryTrait;
}
