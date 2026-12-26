<?php

/**
 * Class ReleaseProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Foundation;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Foundation\ReleaseProvider;

/**
 * Class ReleaseProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ReleaseProviderTest extends TestCase
{
    public function test_orders_and_deduplicates_newer_versions(): void
    {
        $provider = $this->provider("3.1.10.zip\r\n3.1.2.zip\n3.1.3.zip\n3.1.4.zip\n3.1.4.zip\n");

        $this->assertSame(
            [
                '3.1.4',
                '3.1.10',
            ],
            $provider->getUpdatableVersions(),
        );

        $this->assertSame('3.1.10', $provider->getLatestCoreVersion());
    }

    public function test_older_versions_are_listed_not_updatable(): void
    {
        $provider = $this->provider("3.1.2.zip\r3.0.10.zip\r3.0.9.zip\r3.1.2.zip\r");

        $this->assertSame(
            [
                '3.0.9',
                '3.0.10',
                '3.1.2',
            ],
            $provider->coreVersions(),
        );

        $this->assertSame('3.1.2', $provider->getLatestCoreVersion());
        $this->assertSame([], $provider->getUpdatableVersions());
    }

    public function test_prereleases_sort_before_stable_release(): void
    {
        $provider = $this->provider("3.2.0.zip\n3.2.0-RC1.zip\n3.1.3-RC2.zip\n3.2.0-beta2.zip\n");

        $this->assertSame(
            [
                '3.2.0-beta2',
                '3.2.0-RC1',
                '3.2.0',
            ],
            $provider->getUpdatableVersions(),
        );

        $this->assertSame('3.2.0', $provider->getLatestCoreVersion());
    }

    public function test_empty_index_cannot_confirm_latest(): void
    {
        $provider = $this->provider("\r\n \n");

        $this->assertSame([], $provider->getUpdatableVersions());
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('released core version information is empty');

        $provider->getLatestCoreVersion();
    }

    public function test_invalid_release_creates_no_directory(): void
    {
        $dir = sys_get_temp_dir().'/xe-release-'.bin2hex(random_bytes(8));

        try {
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('invalid release version [3.1.4/../changed.zip]');

            $this->provider('')->download(
                version: '3.1.4/../changed.zip',
                downloadDirectory: $dir,
            );
        } finally {
            $this->assertDirectoryDoesNotExist($dir);
        }
    }

    public function test_missing_archive_removes_update(): void
    {
        $dir = sys_get_temp_dir().'/xe-release-'.bin2hex(random_bytes(8));
        $provider = $this->provider('not found', 404);

        try {
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('changed.3.1.4.zip] unavailable (HTTP 404)');

            $provider->download('3.1.4', $dir);
        } finally {
            $this->assertFileDoesNotExist($dir.'/changed.3.1.4.zip');

            (new Filesystem())->deleteDirectory($dir);
        }
    }

    public function test_archive_at_limit_leaves_no_temp_files(): void
    {
        $directory = sys_get_temp_dir().'/xe-release-'.bin2hex(random_bytes(8));

        config(['xe.zip.max_archive_bytes' => 4]);

        try {
            $path = $this->provider('data')->download('3.1.4', $directory);

            self::assertSame('data', file_get_contents($path));

            self::assertSame(
                [
                    '.',
                    '..',
                    'changed.3.1.4.zip',
                ],
                scandir($directory),
            );
        } finally {
            (new Filesystem())->deleteDirectory($directory);
        }
    }

    public function test_oversize_stream_without_length_keeps_file(): void
    {
        $directory = sys_get_temp_dir().'/xe-release-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);

        $previous = $directory.'/changed.3.1.4.zip';
        file_put_contents($previous, 'old');

        config(['xe.zip.max_archive_bytes' => 4]);

        try {
            $this->provider('12345')->download('3.1.4', $directory);

            self::fail('Oversized download was published.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('size limit', $exception->getMessage());

            self::assertSame('old', file_get_contents($previous));

            self::assertSame(
                [
                    '.',
                    '..',
                    'changed.3.1.4.zip',
                ],
                scandir($directory),
            );
        } finally {
            (new Filesystem())->deleteDirectory($directory);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        define('__XE_VERSION__', '3.1.3');

        Container::getInstance()->instance('config', new Repository());
    }

    private function provider(string $versions, int $status = 200): ReleaseProvider
    {
        $client = new Client(['handler' => new MockHandler([new Response(
            $status,
            [],
            $versions,
        )])]);

        return new ReleaseProvider(new Filesystem(), $client);
    }
}
