<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\AppConfig\Stores;

use Illuminate\Contracts\Config\Repository;

final readonly class SmtpConfigStore
{
    public function __construct(private Repository $configRepository)
    {
    }

    public function isSmtpRegistered(): bool
    {
        $config = $this->configRepository;
        $mailer = $config->get('mail.default', $config->get('mail.driver'));
        $host = $config->get('mail.mailers.smtp.host');

        return $mailer !== 'smtp'
            || (filled($host) && $host !== 'smtp.mailgun.org')
            || filled($config->get('mail.mailers.smtp.username'))
            || filled($config->get('mail.username'));
    }
}
