<?php

/**
 * Class AppConfigServiceProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\AppConfig
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Tests\AppConfig;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\AppConfig\Providers\AppConfigServiceProvider;
use Xpressengine\AppConfig\Services\SmtpConfigService;
use Xpressengine\AppConfig\Stores\DebugConfigStore;

/**
 * Class AppConfigServiceProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\AppConfig
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AppConfigServiceProviderTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_facade_and_service_read_updated_application_settings(): void
    {
        $previous = Container::getInstance();
        $facadeApp = Facade::getFacadeApplication();

        try {
            $app = new Application();
            Facade::setFacadeApplication($app);
            Facade::clearResolvedInstance(DebugConfigStore::class);

            $config = new Repository([
                'mail' => [
                    'driver' => 'smtp',
                    'username' => ' ',
                    'mailers' => [
                        'smtp' => [
                            'host' => '  ',
                            'username' => "\t",
                        ],
                    ],
                ],
            ]);
            $app->instance('config', $config);
            $app->register(AppConfigServiceProvider::class);
            $smtp = $app->make(SmtpConfigService::class);

            self::assertFalse(DebugConfig::isDebugEnabled());
            self::assertFalse($smtp->isSmtpRegistered());

            $config->set('app.debug', 'false');

            self::assertFalse(DebugConfig::isDebugEnabled());

            $config->set('app.debug', true);
            $config->set('mail.mailers.smtp.username', 'smtp-user');

            self::assertTrue(DebugConfig::isDebugEnabled());
            self::assertTrue($smtp->isSmtpRegistered());

            $config->set('app.debug', false);

            self::assertFalse(DebugConfig::isDebugEnabled());
        } finally {
            Facade::clearResolvedInstance(DebugConfigStore::class);
            Facade::setFacadeApplication($facadeApp);
            Container::setInstance($previous);
        }
    }
}
