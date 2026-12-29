<?php

namespace Xpressengine\Plugin\Dependencies;

final readonly class PluginDeactivationResult
{
    /**
     * @param list<string> $completed
     * @param list<string> $pending Unattempted plugins, in execution order for a valid plan.
     * @param list<string> $skipped
     */
    public function __construct(
        public array $completed = [],
        public ?string $failed = null,
        public array $pending = [],
        public array $skipped = [],
        public ?string $error = null,
    ) {
    }

    public function succeeded(): bool
    {
        return $this->error === null;
    }

    public function message(): string
    {
        $lines = [];

        if ($this->completed !== []) {
            $lines[] = PluginDependencyMessage::translate(
                'pluginDeactivationCompleted',
                'Deactivation completed',
            ).': '.implode(', ', $this->completed);
        }

        if ($this->error !== null) {
            $lines[] = $this->error;
        }

        if ($this->pending !== []) {
            $lines[] = PluginDependencyMessage::translate(
                'pluginDeactivationPending',
                'Not run',
            ).': '.implode(', ', $this->pending);
        }

        if ($this->skipped !== []) {
            $lines[] = PluginDependencyMessage::translate(
                'pluginDeactivationSkipped',
                'Skipped (already deactivated)',
            ).': '.implode(', ', $this->skipped);
        }

        return implode("\n", $lines);
    }
}
