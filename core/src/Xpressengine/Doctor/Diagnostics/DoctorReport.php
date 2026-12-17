<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\Doctor\Diagnostics;

final readonly class DoctorReport
{
    /** @param list<DoctorCheck> $checks */
    public function __construct(private array $checks)
    {
    }

    public function checks(): array
    {
        return $this->checks;
    }

    public function hasErrors(): bool
    {
        foreach ($this->checks as $check) {
            if ($check->failed()) {
                return true;
            }
        }

        return false;
    }

    public function hasWarnings(): bool
    {
        foreach ($this->checks as $check) {
            if ($check->warned()) {
                return true;
            }
        }

        return false;
    }

    public function summary(): array
    {
        $summary = ['ok' => 0, 'warning' => 0, 'error' => 0, 'skipped' => 0];
        foreach ($this->checks as $check) {
            $summary[$check->status->value]++;
        }

        return $summary;
    }

    public function toArray(): array
    {
        return [
            'summary' => $this->summary(),
            'checks' => array_map(static fn (DoctorCheck $check): array => $check->toArray(), $this->checks),
        ];
    }
}
