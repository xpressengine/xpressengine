<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\AppConfig\Services;

use Xpressengine\AppConfig\Stores\SmtpConfigStore;

final readonly class SmtpConfigService
{
    public function __construct(private SmtpConfigStore $smtpConfigStore)
    {
    }

    public function isSmtpRegistered(): bool
    {
        return $this->smtpConfigStore->isSmtpRegistered();
    }
}
