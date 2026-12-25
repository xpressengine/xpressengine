<?php

/**
 * Class HistoricalDetailTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Log
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Log;

use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application as ApplicationContract;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Xpressengine\Foundation\Application;
use Xpressengine\Log\Enums\LoggerGroupKey;
use Xpressengine\Log\Loggers\Concerns\AbstractRequestLogger;
use Xpressengine\Log\Models\Log;
use Xpressengine\Log\Providers\LogServiceProvider;
use Xpressengine\Register\Container as Register;

/**
 * Class HistoricalDetailTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Log
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HistoricalDetailTest extends TestCase
{
    public function test_details_support_removed_and_registered_loggers(): void
    {
        $previous = Container::getInstance();
        $previousFacade = Facade::getFacadeApplication();

        try {
            $app = new Application();

            Facade::setFacadeApplication($app);
            Facade::clearResolvedInstances();

            $register = new Register(Arr::class);

            $register->push(
                LoggerGroupKey::ADMIN->value,
                'active-detail',
                ActiveDetailLogger::class,
            );

            $app->instance(Register::class, $register);

            (new LogServiceProvider($app))->register();

            $removed = new Log([
                'type' => 'removed-plugin',
                'summary' => 'Retained historical row',
            ]);

            $active = new Log([
                'type' => 'active-detail',
                'summary' => 'Visible detail',
            ]);

            self::assertNull($removed->detail);
            self::assertSame('Retained historical row', $removed->summary);
            self::assertSame('Visible detail', $active->detail);
        } finally {
            Facade::setFacadeApplication($previousFacade);
            Facade::clearResolvedInstances();
            Container::setInstance($previous);
        }
    }
}

/**
 * Class ActiveDetailLogger
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Log
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ActiveDetailLogger extends AbstractRequestLogger
{
    public static function getLoggerId(): string
    {
        return 'active-detail';
    }

    public static function getLoggerTitle(): string
    {
        return 'Detail';
    }

    public function initLogger(ApplicationContract $app): void
    {
    }

    public function renderDetail(Log $log): ?string
    {
        return $log->summary;
    }
}
