<?php

/**
 * Class ReleaseArchiveTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\Console;

use App\Console\Commands\XeUpdateCommand;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
#[RequiresPhpExtension('zip')]
class ReleaseArchiveTest extends TestCase
{
    private string $directory;

    public function testReleaseExtractsFilesAndRemovesArchive(): void
    {
        $file = $this->archive([
            'nested/normal.txt' => 'release contents',
            'nested/한글.txt' => '번역',
        ]);
        $this->extract($file);

        $this->assertSame('release contents', file_get_contents($this->directory.'/destination/nested/normal.txt'));
        $this->assertSame('번역', file_get_contents($this->directory.'/destination/nested/한글.txt'));
        $this->assertFileDoesNotExist($file);
    }

    public static function unsafeEntries(): array
    {
        return [
            'parent traversal' => ['../escape.txt'],
            'absolute path' => ['/absolute.txt'],
            'drive absolute' => ['C:/escape.txt'],
            'drive relative' => ['C:escape.txt'],
            'backslash traversal' => ['nested\\..\\escape.txt'],
            'dot segment' => ['nested/./escape.txt'],
            'UNC path' => ['\\\\server\\escape.txt'],
        ];
    }

    #[DataProvider('unsafeEntries')]
    public function testUnsafeArchiveFailsBeforeExtraction(string $entry): void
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
        $this->assertSame([], (new Filesystem)->allFiles($this->directory.'/destination'));
        $this->assertFileDoesNotExist($file);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/xe-release-archive-'.bin2hex(random_bytes(8));
        mkdir($this->directory, 0700);
        mkdir($this->directory.'/destination', 0700);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->directory);
        parent::tearDown();
    }

    private function archive(array $entries): string
    {
        $path = $this->directory.'/release.zip';
        $zip = new ZipArchive;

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
        $reflection->getProperty('filesystem')->setValue($command, new Filesystem);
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
