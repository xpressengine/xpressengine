<?php

/**
 * Class FilesystemHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Storage;

use Illuminate\Container\Container;
use Illuminate\Contracts\Filesystem\Filesystem as FilesystemContract;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use League\Flysystem\UnableToReadFile;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\TestCase;
use Xpressengine\Storage\Exceptions\FileDoesNotExistException;
use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Models\File;

/**
 * Class FilesystemHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FilesystemHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_read_file(): void
    {
        list($filesystem) = $this->getMocks();

        $instance = new FilesystemHandler($filesystem);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->once()
            ->with('disk')
            ->andReturn('local');
        $mockFile->shouldReceive('getPathname')
            ->andReturn('attached/filenamestring');

        /** @var FilesystemContract&MockInterface $mockFilesystem */
        $mockFilesystem = m::mock('Illuminate\Contracts\Filesystem\Filesystem');
        $mockFilesystem->shouldReceive('get')
            ->once()
            ->with('attached/filenamestring')
            ->andReturn('content');

        $filesystem->shouldReceive('disk')
            ->once()
            ->with('local')
            ->andReturn($mockFilesystem);

        $this->assertEquals('content', $instance->read($mockFile));
    }

    #[DataProvider('localDisks')]
    public function test_local_read_distinguishes_bytes_from_failure(bool $throw): void
    {
        $root = sys_get_temp_dir().'/xe-storage-'.bin2hex(random_bytes(8));
        $manager = new FilesystemManager(new Container);
        $manager->set('local', $manager->createLocalDriver([
            'root' => $root,
            'throw' => $throw,
        ]));

        $handler = new FilesystemHandler($manager);

        $file = new File([
            'disk' => 'local',
            'path' => 'attached',
            'filename' => 'data',
        ]);

        try {
            foreach ([
                '',
                '0',
                "\x00\xff\x01",
            ] as $content) {
                $this->assertTrue($handler->store($content, $file->getPathname(), 'local'));
                $this->assertSame($content, $handler->read($file));

                $stream = $handler->readStream($file);

                try {
                    $this->assertSame($content, stream_get_contents($stream));
                } finally {
                    fclose($stream);
                }
            }

            // 일반 파일을 디렉터리로 읽는 경우와 파일이 없는 경우를 구분해 확인한다.
            foreach ([
                'data/child',
                'missing',
            ] as $filename) {
                $file->filename = $filename;

                foreach ([
                    'read',
                    'readStream',
                ] as $method) {
                    try {
                        $handler->$method($file);

                        $this->fail('Expected a file read failure.');
                    } catch (FileDoesNotExistException $e) {
                        $this->assertSame(
                            $throw,
                            $e->getPrevious() instanceof UnableToReadFile,
                        );
                    }
                }
            }
        } finally {
            (new Filesystem)->deleteDirectory($root);
        }
    }

    public static function localDisks()
    {
        return [
            [
                'throw' => false,
            ],
            [
                'throw' => true,
            ],
        ];
    }

    #[RequiresOperatingSystem('Linux|Darwin|BSD')]
    public function test_only_new_public_folders_allow_traversal(): void
    {
        $root = sys_get_temp_dir().'/xe-storage-'.bin2hex(random_bytes(8));
        $manager = new FilesystemManager(new Container);
        $previous = Container::getInstance();
        $app = new \Illuminate\Foundation\Application($root);
        $app->useStoragePath($root);

        $root .= '/app';

        $handler = new FilesystemHandler($manager);
        $mask = umask(0022);

        try {
            mkdir($root.'/public', 0755, true);
            mkdir($root.'/public/existing', 0700);
            mkdir($root.'/private', 0700);

            symlink($root.'/private', $root.'/public/link');

            $manager->set('local', $manager->createLocalDriver(['root' => $root]));

            foreach ([
                [
                    'public/menu/ab/id',
                    [],
                    0755,
                ],
                [
                    'public/seo/ab/id',
                    'public',
                    0755,
                ],
                [
                    'public/existing',
                    [],
                    0700,
                ],
                [
                    'public/restricted',
                    'private',
                    0700,
                ],
                [
                    'public/hidden',
                    [
                        'directory_visibility' => 'private',
                    ],
                    0700,
                ],
                [
                    'public-other/ab',
                    [],
                    0700,
                ],
                [
                    'public/link/ef',
                    [],
                    0700,
                ],
            ] as [$path, $options, $mode]) {
                $this->assertTrue($handler->storeExclusive('content', $path.'/file', 'local', $options));
                $this->assertNull($handler->storeExclusive('replacement', $path.'/file', 'local', $options));
                $this->assertSame('content', file_get_contents($root.'/'.$path.'/file'));
                $this->assertSame($mode, fileperms($root.'/'.$path) & 0777, $path);
            }

            $this->assertTrue($handler->store('content', 'public/../private/ab/file', 'local'));

            $this->assertTrue($handler->store(
                'content',
                'public\\..\\private\\cd\\file',
                'local',
            ));
            $this->assertSame(0700, fileperms($root.'/private/ab') & 0777);
            $this->assertSame(0700, fileperms($root.'/private/cd') & 0777);
            $this->assertSame(0755, fileperms($root.'/public/menu') & 0777);
            $this->assertSame(0600, fileperms($root.'/public/restricted/file') & 0777);

            $manager->set('local', $manager->createLocalDriver([
                'root' => $root,
                'directory_visibility' => 'private',
            ]));

            $this->assertTrue($handler->store('content', 'public/configured/file', 'local'));
            $this->assertSame(0700, fileperms($root.'/public/configured') & 0777);
        } finally {
            umask($mask);

            Container::setInstance($previous);

            (new Filesystem)->deleteDirectory(dirname($root));
        }
    }

    public function test_store_file(): void
    {
        list($filesystem) = $this->getMocks();

        $instance = new FilesystemHandler($filesystem);

        /** @var FilesystemContract&MockInterface $mockFilesystem */
        $mockFilesystem = m::mock('Illuminate\Contracts\Filesystem\Filesystem');
        $mockFilesystem->shouldReceive('put')
            ->once()
            ->with('attached/filenamestring', 'content', [])
            ->andReturn(true);

        $filesystem->shouldReceive('disk')
            ->once()
            ->with('local')
            ->andReturn($mockFilesystem);

        $instance->store('content', 'attached/filenamestring', 'local');
    }

    public function test_delete_file(): void
    {
        list($filesystem) = $this->getMocks();

        $instance = new FilesystemHandler($filesystem);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('disk')
            ->andReturn('local');
        $mockFile->shouldReceive('getPathname')
            ->andReturn('attached/filenamestring');

        /** @var FilesystemContract&MockInterface $mockFilesystem */
        $mockFilesystem = m::mock('Illuminate\Contracts\Filesystem\Filesystem');
        $mockFilesystem->shouldReceive('delete')
            ->once()
            ->with('attached/filenamestring')
            ->andReturn(true);
        $mockFilesystem->shouldReceive('exists')
            ->once()
            ->with('attached/filenamestring')
            ->andReturn(true);

        $filesystem->shouldReceive('disk')
            ->with('local')
            ->andReturn($mockFilesystem);

        $this->assertTrue($instance->delete($mockFile));
    }

    public function test_file_exists(): void
    {
        list($filesystem) = $this->getMocks();

        $instance = new FilesystemHandler($filesystem);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->once()
            ->with('disk')
            ->andReturn('local');
        $mockFile->shouldReceive('getPathname')
            ->andReturn('attached/filenamestring');

        /** @var FilesystemContract&MockInterface $mockFilesystem */
        $mockFilesystem = m::mock('Illuminate\Contracts\Filesystem\Filesystem');
        $mockFilesystem->shouldReceive('exists')
            ->once()
            ->with('attached/filenamestring')
            ->andReturn(true);

        $filesystem->shouldReceive('disk')
            ->once()
            ->with('local')
            ->andReturn($mockFilesystem);

        $this->assertTrue($instance->exists($mockFile));
    }

    /**
     * @return array{
     *     0: FilesystemManager&MockInterface
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Illuminate\Filesystem\FilesystemManager'),
        ];
    }
}
