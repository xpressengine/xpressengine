<?php

/**
 * Class ProxyTraceFilterTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use Error;
use Exception;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use Throwable;
use Xpressengine\Interception\Debug\ProxyTraceFilter;

/**
 * Class ProxyTraceFilterTest
 *
 * @category    Unit
 * @package     Tests\Unit\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProxyTraceFilterTest extends TestCase
{
    public function test_filter_keeps_application_frames(): void
    {
        $exception = new RuntimeException('failed');

        $this->replaceTrace(
            $exception,
            [
                [
                    'file' => $this->proxyFile('Proxy_Xpressengine_Storage_Storage.php'),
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
            ],
        );

        (new ProxyTraceFilter())->filter($exception);

        self::assertSame(
            [
                [
                    'file' => '/example/core/src/Xpressengine/Storage/Storage.php',
                    'line' => 123,
                    'function' => 'upload',
                    'class' => 'Xpressengine\\Storage\\Storage',
                    'type' => '->',
                ],
            ],
            $exception->getTrace(),
        );
    }

    public function test_keeps_cause_without_internal_frames(): void
    {
        $cause = new Error('Upload failed');
        $exception = new RuntimeException('Could not save the file', previous: $cause);

        $publicFrame = [
            'file' => '/example/app/Upload.php',
            'line' => 12,
            'function' => 'upload',
            'class' => 'App\\Upload',
            'type' => '->',
        ];

        $this->replaceTrace(
            $cause,
            [
                [
                    'file' => $this->proxyFile('Proxy_Upload.php'),
                    'line' => 9,
                    'function' => '_proxyTargetCall',
                ],
                $publicFrame,
            ],
        );

        (new ProxyTraceFilter())->filter($exception);

        self::assertSame($cause, $exception->getPrevious());
        self::assertSame([$publicFrame], $cause->getTrace());
        self::assertStringContainsString('App\\Upload->upload', $cause->getTraceAsString());
        self::assertStringNotContainsString('_proxyTargetCall', (string) $exception);
    }

    private function proxyFile(string $filename): string
    {
        $storage = method_exists(app(), 'storagePath') ? storage_path() : '/example/storage';

        return $storage.'/app/interception/'.$filename;
    }

    private function replaceTrace(Throwable $exception, array $trace): void
    {
        $traceProperty = new ReflectionProperty(
            $exception instanceof Error ? Error::class : Exception::class,
            'trace',
        );

        $traceProperty->setValue($exception, $trace);
    }
}
