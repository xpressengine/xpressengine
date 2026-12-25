<?php

/**
 * Class ConfigStoresTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\AppConfig\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\AppConfig\Stores;

use Illuminate\Config\Repository;
use PHPUnit\Framework\TestCase;
use Xpressengine\AppConfig\Stores\DebugConfigStore;
use Xpressengine\AppConfig\Stores\SmtpConfigStore;

/**
 * Class ConfigStoresTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\AppConfig\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfigStoresTest extends TestCase
{
    public function test_smtp_readiness_supports_modern_and_legacy_config(): void
    {
        $repository = new Repository([
            'mail' => [
                'default' => 'smtp',
                'mailers' => [
                    'smtp' => [
                        'host' => 'smtp.mailgun.org',
                    ],
                ],
            ],
        ]);

        $store = new SmtpConfigStore($repository);

        $this->assertFalse($store->isSmtpRegistered());

        $repository->set('mail.mailers.smtp.host', 'smtp.example.test');

        $this->assertTrue($store->isSmtpRegistered());

        $repository->set('mail.mailers.smtp.host', 'smtp.mailgun.org');
        $repository->set('mail.username', 'legacy-user');

        $this->assertTrue($store->isSmtpRegistered());
    }

    public function test_debug_requires_boolean_true(): void
    {
        $repository = new Repository([
            'app' => [
                'debug' => 'false',
            ],
        ]);

        $store = new DebugConfigStore($repository);

        $this->assertFalse($store->isDebugEnabled());

        $repository->set('app.debug', true);

        $this->assertTrue($store->isDebugEnabled());
    }
}
