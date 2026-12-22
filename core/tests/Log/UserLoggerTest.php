<?php

/**
 * Class UserLoggerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Log
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Log;

use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Log\Actions\WriteLogAction;
use Xpressengine\Log\Loggers\UserLogger;
use Xpressengine\Log\Stores\LogStore;

final class UserLoggerTest extends TestCase
{
    public function test_resolve_route_summary_returns_null_when_request_has_no_route(): void
    {
        $logger = $this->newLogger();
        $request = Request::create('/settings/users', 'GET');

        $method = new ReflectionMethod($logger, 'resolveRouteSummary');

        self::assertNull($method->invoke($logger, $request));
    }

    public function test_resolve_target_id_returns_empty_string_when_request_has_no_route(): void
    {
        $logger = $this->newLogger();
        $request = Request::create('/settings/users', 'GET');

        $method = new ReflectionMethod($logger, 'resolveTargetId');

        self::assertSame('', $method->invoke($logger, $request));
    }

    private function newLogger(): UserLogger
    {
        return new UserLogger(
            new WriteLogAction(new LogStore),
        );
    }
}
