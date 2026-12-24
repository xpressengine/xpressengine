<?php

/**
 * Class ProxyTraceFilterTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use Exception;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use Xpressengine\Interception\Debug\ProxyTraceFilter;

/**
 * Class ProxyTraceFilterTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class ProxyTraceFilterTest extends TestCase
{
    public function test_filter_keeps_application_frames(): void
    {
        $exception = new RuntimeException('failed');
        $this->replaceTrace($exception, [
            [
                'file' => '/example/storage/app/interception/Proxy_Xpressengine_Storage_Storage.php',
                'line' => 99,
                'function' => '_proxyTargetCall',
                'class' => 'Proxy_Xpressengine_Storage_Storage',
                'type' => '->',
            ],
            [
                'file' => '/example/core/src/Xpressengine/Interception/AdvisorChainExecutor.php',
                'line' => 69,
                'function' => '__invoke',
                'class' => 'Xpressengine\\Interception\\AdvisorChainExecutor',
                'type' => '->',
            ],
            [
                'file' => '/example/core/src/Xpressengine/Storage/Storage.php',
                'line' => 123,
                'function' => 'upload',
                'class' => 'Xpressengine\\Storage\\Storage',
                'type' => '->',
            ],
        ]);

        (new ProxyTraceFilter())->filter($exception);

        self::assertSame([
            [
                'file' => '/example/core/src/Xpressengine/Storage/Storage.php',
                'line' => 123,
                'function' => 'upload',
                'class' => 'Xpressengine\\Storage\\Storage',
                'type' => '->',
            ],
        ], $exception->getTrace());
    }

    private function replaceTrace(RuntimeException $exception, array $trace): void
    {
        $traceProperty = new ReflectionProperty(Exception::class, 'trace');
        $traceProperty->setValue($exception, $trace);
    }
}
