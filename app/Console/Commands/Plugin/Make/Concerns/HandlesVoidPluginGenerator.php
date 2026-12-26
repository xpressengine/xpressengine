<?php

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Make\Concerns;

trait HandlesVoidPluginGenerator
{
    use ResolvesPluginTarget;

    public function handle(): void
    {
        $this->preparePluginTarget();

        parent::handle();
    }
}
