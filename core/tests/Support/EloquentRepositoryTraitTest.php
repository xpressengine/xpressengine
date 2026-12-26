<?php

declare(strict_types=1);

namespace Xpressengine\Tests\Support;

use LogicException;
use PHPUnit\Framework\TestCase;
use Xpressengine\Support\EloquentRepositoryTrait;

final class EloquentRepositoryTraitTest extends TestCase
{
    public function test_unconfigured_repository_identifies_which_model_binding_is_missing(): void
    {
        $repository = new class
        {
            use EloquentRepositoryTrait;
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($repository::class);
        $repository->createModel();
    }
}
