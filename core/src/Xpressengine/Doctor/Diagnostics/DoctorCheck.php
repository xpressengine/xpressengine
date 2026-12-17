<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\Doctor\Diagnostics;

final readonly class DoctorCheck
{
    public function __construct(
        public string $name,
        public DoctorStatus $status,
        public string $detail,
        public ?string $recommendation = null,
        public array $context = [],
    ) {
    }

    public function failed(): bool
    {
        return $this->status === DoctorStatus::Error;
    }

    public function warned(): bool
    {
        return $this->status === DoctorStatus::Warning;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'status' => $this->status->value,
            'detail' => $this->detail,
            'recommendation' => $this->recommendation,
            'context' => $this->context,
        ];
    }
}
