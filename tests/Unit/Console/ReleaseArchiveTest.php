<?php

/**
 * Class ReleaseArchiveTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\Console;

use App\Console\Commands\XeUpdateCommand;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;
use ZipArchive;

/**
 * Class ReleaseArchiveTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RequiresPhpExtension('zip')]
final class ReleaseArchiveTest extends TestCase
{
    private string $directory;

    private Container $previousContainer;

    public static function extractionLimits(): iterable
    {
        yield 'entry count' => ['max_entries', 1];
        yield 'single file' => ['max_file_bytes', 3];
        yield 'total size' => ['max_total_bytes', 7];
        yield 'compression ratio' => ['max_ratio', 1];
        yield 'invalid setting' => ['max_entries', 0];
    }

    #[DataProvider('extractionLimits')]
    public function test_checks_limits_before_extraction(string $key, int $limit): void
    {
        config(['xe.zip.'.$key => $limit]);

        $file = $this->archive([
            'first.txt' => 'data',
            'second.txt' => $key === 'max_ratio' ? str_repeat('a', 512) : 'data',
        ]);

        try {
            $this->extract($file);

            self::fail('Expected the configured ZIP limit to reject extraction.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('extraction limit', $error->getMessage());
        }

        self::assertFileDoesNotExist($this->directory.'/destination/first.txt');
    }

    public function test_configured_limits_allow_exact_boundary(): void
    {
        config([
            'xe.zip' => [
                'max_entries' => 2,
                'max_file_bytes' => 4,
                'max_total_bytes' => 8,
            ],
        ]);

        $this->extract($this->archive([
            'first.txt' => 'data',
            'second.txt' => 'next',
        ]));

        self::assertSame(
            'next',
            file_get_contents($this->directory.'/destination/second.txt'),
        );
    }

    public function test_checks_size_before_opening_archive(): void
    {
        $file = $this->archive(['normal.txt' => 'data']);

        config(['xe.zip.max_archive_bytes' => filesize($file) - 1]);

        try {
            $this->extract($file);

            self::fail('Oversized release was extracted.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('size limit', $exception->getMessage());
            self::assertStringNotContainsString($this->directory, $exception->getMessage());
        }

        self::assertFileDoesNotExist($file);

        self::assertFileDoesNotExist($this->directory.'/destination/normal.txt');
    }

    public function test_invalid_archive_limit_fails_closed(): void
    {
        config(['xe.zip.max_archive_bytes' => 0]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid ZIP archive size limit');

        $this->extract($this->archive(['normal.txt' => 'data']));
    }

    public function test_allows_server_config_at_archive_size_limit(): void
    {
        $file = $this->archive([
            '.htaccess' => 'apache',
            'web.config' => 'iis',
            '.env.example' => 'template',
        ]);

        config(['xe.zip.max_archive_bytes' => filesize($file)]);

        $this->extract($file);

        self::assertSame(
            'apache',
            file_get_contents($this->directory.'/destination/.htaccess'),
        );
        self::assertSame(
            'iis',
            file_get_contents($this->directory.'/destination/web.config'),
        );
        self::assertSame(
            'template',
            file_get_contents($this->directory.'/destination/.env.example'),
        );
    }

    public function test_counts_implicit_directories_as_entries(): void
    {
        config(['xe.zip.max_entries' => 2]);

        try {
            $this->extract($this->archive(['one/two/file.txt' => 'data']));

            self::fail('An implicit directory was not counted.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('extraction limit', $exception->getMessage());
        }

        self::assertDirectoryDoesNotExist($this->directory.'/destination/one');
    }

    public function test_multi_chunk_file_replaces_an_earlier_release(): void
    {
        $contents = '';

        for ($index = 0; $index < 2_049; ++$index) {
            $contents .= hash('sha512', (string) $index, true);
        }

        $this->extract($this->archive(['nested/file.bin' => 'earlier release']));
        $this->extract($this->archive(['nested/file.bin' => $contents]));

        self::assertSame(
            $contents,
            file_get_contents($this->directory.'/destination/nested/file.bin'),
        );
    }

    public function test_removes_archive_after_extraction(): void
    {
        $file = $this->archive([
            'nested/normal.txt' => 'release contents',
            'nested/한글.txt' => '번역',
        ]);

        $this->extract($file);

        $this->assertSame(
            'release contents',
            file_get_contents($this->directory.'/destination/nested/normal.txt'),
        );
        $this->assertSame(
            '번역',
            file_get_contents($this->directory.'/destination/nested/한글.txt'),
        );
        $this->assertFileDoesNotExist($file);
    }

    public static function unsafeEntries(): array
    {
        return [
            'parent traversal' => [
                '../escape.txt',
            ],
            'environment file' => [
                '.env',
            ],
            'nested environment file' => [
                'app/.ENV',
            ],
            'repository metadata' => [
                'nested/.Git/config',
            ],
            'PHP configuration' => [
                '.user.ini',
            ],
            'password file' => [
                '.htpasswd',
            ],
            'nested Apache configuration' => [
                'nested/.htaccess',
            ],
            'nested IIS configuration' => [
                'nested/Web.Config',
            ],
            'absolute path' => [
                '/absolute.txt',
            ],
            'drive absolute' => [
                'C:/escape.txt',
            ],
            'drive relative' => [
                'C:escape.txt',
            ],
            'backslash traversal' => [
                'nested\\..\\escape.txt',
            ],
            'dot segment' => [
                'nested/./escape.txt',
            ],
            'UNC path' => [
                '\\\\server\\escape.txt',
            ],
            'empty segment' => [
                'dir//file.txt',
            ],
            'backslash separator' => [
                'dir\\file.txt',
            ],
            'alternate stream' => [
                'dir/file.txt:stream',
            ],
            'trailing dot' => [
                'dir./file.txt',
            ],
            'trailing space' => [
                'dir/file.txt ',
            ],
            'control character' => [
                "dir/file\n.txt",
            ],
            'excessive depth' => [
                str_repeat('dir/', 65).'file.txt',
            ],
            'oversized component' => [
                str_repeat('a', 256),
            ],
        ];
    }

    #[DataProvider('unsafeEntries')]
    public function test_unsafe_archive_fails_before_extraction(string $entry): void
    {
        $file = $this->archive([
            'normal-first.txt' => 'must not be extracted',
            $entry => 'unsafe',
        ]);

        $error = null;

        try {
            $this->extract($file);
        } catch (RuntimeException $exception) {
            $error = $exception;
        }

        $this->assertInstanceOf(RuntimeException::class, $error);

        $this->assertStringContainsString('Unsafe zip entry', $error->getMessage());
        $this->assertSame([], (new Filesystem())->allFiles($this->directory.'/destination'));
        $this->assertFileDoesNotExist($file);
    }

    public static function conflictingPaths(): iterable
    {
        yield 'file then directory' => ['name', 'name/child.txt'];
        yield 'directory then file' => ['name/child.txt', 'name'];
        yield 'case collision' => ['name.txt', 'NAME.txt'];
        yield 'parent case collision' => ['dir/first.txt', 'DIR/second.txt'];
    }

    #[DataProvider('conflictingPaths')]
    public function test_conflicting_entries_cannot_partially_extract(
        string $first,
        string $second,
    ): void {
        $file = $this->archive([
            $first => 'first',
            $second => 'second',
        ]);

        try {
            $this->extract($file);

            self::fail('Expected conflicting paths to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Unsafe zip entry', $exception->getMessage());
        }

        self::assertSame([], (new Filesystem())->allFiles($this->directory.'/destination'));
    }

    public function test_rejects_directory_symlinks_before_writing(): void
    {
        $outside = $this->directory.'/other';
        mkdir($outside);

        $link = $this->directory.'/destination/linked';

        self::assertTrue(symlink($outside, $link));

        try {
            $this->extract($this->archive([
                'first.txt' => 'first',
                'linked/file.txt' => 'second',
            ]));

            self::fail('Expected a linked directory to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Unsafe zip entry', $exception->getMessage());
        } finally {
            unlink($link);
        }

        self::assertFileDoesNotExist($outside.'/file.txt');

        self::assertFileDoesNotExist($this->directory.'/destination/first.txt');
    }

    public function test_existing_file_link_is_not_followed(): void
    {
        $outside = $this->directory.'/other.txt';
        $target = $this->directory.'/destination/linked.txt';

        file_put_contents($outside, 'original');

        self::assertTrue(symlink($outside, $target));

        try {
            $this->extract($this->archive(['linked.txt' => 'replacement']));

            self::fail('Expected a linked destination file to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Unsafe zip entry', $exception->getMessage());
        }

        self::assertTrue(is_link($target));

        self::assertSame('original', file_get_contents($outside));
    }

    public function test_replacement_preserves_other_hard_links(): void
    {
        $outside = $this->directory.'/other.txt';
        $target = $this->directory.'/destination/existing.txt';

        file_put_contents($outside, 'original');

        self::assertTrue(link($outside, $target));

        $this->extract($this->archive([
            'existing.txt' => 'replacement',
            'empty.txt' => '',
        ]));

        self::assertSame('original', file_get_contents($outside));
        self::assertSame('replacement', file_get_contents($target));
        self::assertSame('', file_get_contents($this->directory.'/destination/empty.txt'));
    }

    public function test_corrupt_entry_leaves_only_original(): void
    {
        $destination = $this->directory.'/destination';
        file_put_contents($destination.'/existing.txt', 'original');

        $file = $this->archive(['existing.txt' => 'changed']);
        $zip = new ZipArchive();

        self::assertTrue($zip->open($file));
        self::assertTrue($zip->setCompressionIndex(0, ZipArchive::CM_STORE));
        self::assertTrue($zip->close());

        $bytes = str_replace('changed', 'damaged', file_get_contents($file), $count);

        self::assertSame(1, $count);

        file_put_contents($file, $bytes);

        try {
            $this->extract($file);

            self::fail('Expected corrupt contents to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('ZIP entry', $exception->getMessage());
        }

        self::assertSame('original', file_get_contents($destination.'/existing.txt'));

        self::assertSame(
            [
                '.',
                '..',
                'existing.txt',
            ],
            scandir($destination),
        );

        self::assertFileDoesNotExist($file);
    }

    public function test_unreadable_archive_is_removed(): void
    {
        $file = $this->directory.'/release.zip';
        file_put_contents($file, 'not a zip');

        try {
            $this->extract($file);

            self::fail('Invalid release was accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Failed to open zip', $exception->getMessage());
        }

        self::assertFileDoesNotExist($file);
    }

    public function test_checks_compression_before_extraction(): void
    {
        $file = $this->archive([
            'first.txt' => 'normal',
            'large.txt' => str_repeat('a', 65_536),
        ]);

        try {
            $this->extract($file);

            self::fail('Expected the compression limit to reject the archive.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('extraction limit', $error->getMessage());
        }

        self::assertFileDoesNotExist($this->directory.'/destination/first.txt');

        self::assertFileDoesNotExist($file);
    }

    public static function unsafeModes(): iterable
    {
        yield 'symbolic link' => [0120_777];
        yield 'FIFO' => [0010_644];
        yield 'device' => [0020_600];
        yield 'setuid file' => [0104_755];
        yield 'setgid file' => [0102_755];
        yield 'directory disguised as file' => [0040_755];
    }

    #[DataProvider('unsafeModes')]
    public function test_unsafe_mode_blocks_all_writes(int $mode): void
    {
        $file = $this->archive([
            'first.txt' => 'normal',
            'link' => 'first.txt',
        ]);

        $zip = new ZipArchive();

        self::assertTrue($zip->open($file));
        self::assertTrue($zip->setExternalAttributesName(
            'link',
            ZipArchive::OPSYS_UNIX,
            $mode << 16,
        ));
        self::assertTrue($zip->close());

        try {
            $this->extract($file);

            self::fail('Expected an unsafe entry mode to reject the release.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('Unsafe zip entry', $error->getMessage());
        }

        self::assertFileDoesNotExist($this->directory.'/destination/first.txt');

        self::assertFileDoesNotExist($file);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $container = new Container();
        $container->instance('config', new Repository());
        Container::setInstance($container);

        $this->directory = sys_get_temp_dir().'/xe-release-archive-'.bin2hex(random_bytes(8));
        mkdir($this->directory, 0700);
        mkdir($this->directory.'/destination', 0700);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        (new Filesystem())->deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function archive(array $entries): string
    {
        $path = $this->directory.'/release.zip';
        $zip = new ZipArchive();

        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));

        foreach ($entries as $name => $contents) {
            $this->assertTrue($zip->addFromString($name, $contents));
        }

        $this->assertTrue($zip->close());

        return $path;
    }

    private function extract(string $path): void
    {
        $reflection = new ReflectionClass(XeUpdateCommand::class);
        $command = $reflection->newInstanceWithoutConstructor();
        $reflection->getProperty('filesystem')
            ->setValue($command, new Filesystem());

        (new ReflectionMethod(
            XeUpdateCommand::class,
            'extractReleaseArchiveOrFail',
        ))->invoke(
            $command,
            $path,
            $this->directory.'/destination',
        );
    }
}
