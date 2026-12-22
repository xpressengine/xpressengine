<?php

namespace Xpressengine\Tests\AppConfig\Stores;

use Illuminate\Config\Repository;
use PHPUnit\Framework\TestCase;
use Xpressengine\AppConfig\Stores\DebugConfigStore;
use Xpressengine\AppConfig\Stores\SmtpConfigStore;

class ConfigStoresTest extends TestCase
{
    public function testSmtpReadinessRecognizesModernAndLegacyConfiguration(): void
    {
        $repository = new Repository(['mail' => [
            'default' => 'smtp', 'mailers' => ['smtp' => ['host' => 'smtp.mailgun.org']],
        ]]);
        $store = new SmtpConfigStore($repository);
        $this->assertFalse($store->isSmtpRegistered());
        $repository->set('mail.mailers.smtp.host', 'smtp.example.test');
        $this->assertTrue($store->isSmtpRegistered());
        $repository->set('mail.mailers.smtp.host', 'smtp.mailgun.org');
        $repository->set('mail.username', 'legacy-user');
        $this->assertTrue($store->isSmtpRegistered());
    }

    public function testDebugRequiresABooleanTrueRatherThanAnEnvironmentString(): void
    {
        $repository = new Repository(['app' => ['debug' => 'false']]);
        $store = new DebugConfigStore($repository);
        $this->assertFalse($store->isDebugEnabled());
        $repository->set('app.debug', true);
        $this->assertTrue($store->isDebugEnabled());
    }
}
