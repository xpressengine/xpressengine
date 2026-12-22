<?php

namespace Xpressengine\Tests\Storage;

use Illuminate\Container\Container;
use Illuminate\Filesystem\FilesystemManager;
use League\Flysystem\UnableToReadFile;
use Mockery as m;
use Xpressengine\Storage\Exceptions\FileDoesNotExistException;
use Xpressengine\Storage\File;
use Xpressengine\Storage\FilesystemHandler;

class FilesystemHandlerTest extends \PHPUnit\Framework\TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testRead()
    {
        list($filesystem) = $this->getMocks();
        $instance = new FilesystemHandler($filesystem);

        $mockFile = m::mock('Xpressengine\Storage\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')->once()->with('disk')->andReturn('local');
        $mockFile->shouldReceive('getPathname')->andReturn('attached/filenamestring');

        $mockFilesystem = m::mock('Illuminate\Contracts\Filesystem\Filesystem');
        $mockFilesystem->shouldReceive('get')->once()->with('attached/filenamestring')->andReturn('content');

        $filesystem->shouldReceive('disk')->once()->with('local')->andReturn($mockFilesystem);

        $this->assertEquals('content', $instance->read($mockFile));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('localDisks')]
    public function testLocalReadDistinguishesBytesFromFailure(bool $throw)
    {
        $root = sys_get_temp_dir().'/xe-storage-'.bin2hex(random_bytes(8));
        $manager = new FilesystemManager(new Container);
        $manager->set('local', $manager->createLocalDriver(compact('root', 'throw')));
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

                foreach (['read', 'readStream'] as $method) {
                    try {
                        $handler->$method($file);
                        $this->fail('Expected a file read failure.');
                    } catch (FileDoesNotExistException $e) {
                        $this->assertSame($throw, $e->getPrevious() instanceof UnableToReadFile);
                    }
                }
            }
        } finally {
            (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($root);
        }
    }

    public static function localDisks()
    {
        return [
            ['throw' => false],
            ['throw' => true],
        ];
    }

    #[\PHPUnit\Framework\Attributes\RequiresOperatingSystem('Linux|Darwin|BSD')]
    public function testOnlyNewLocalPublicUploadDirectoriesAllowWebServerTraversal()
    {
        $root = sys_get_temp_dir().'/xe-storage-'.bin2hex(random_bytes(8));
        $manager = new FilesystemManager(new Container);
        $handler = new FilesystemHandler($manager, $root.'/public');
        $mask = umask(0022);

        try {
            mkdir($root.'/public', 0755, true);
            mkdir($root.'/public/existing', 0700);
            mkdir($root.'/private', 0700);
            symlink($root.'/private', $root.'/public/link');
            $manager->set('local', $manager->createLocalDriver(compact('root')));

            foreach ([
                ['public/menu/ab/id', [], 0755],
                ['public/seo/ab/id', 'public', 0755],
                ['public/existing', [], 0700],
                ['public/restricted', 'private', 0700],
                ['public/hidden', ['directory_visibility' => 'private'], 0700],
                ['public-other/ab', [], 0700],
                ['public/link/ef', [], 0700],
            ] as [$path, $options, $mode]) {
                $this->assertTrue($handler->store('content', $path.'/file', 'local', $options));
                $this->assertSame($mode, fileperms($root.'/'.$path) & 0777, $path);
            }

            $this->assertTrue($handler->store('content', 'public/../private/ab/file', 'local'));
            $this->assertTrue($handler->store('content', 'public\\..\\private\\cd\\file', 'local'));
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
            (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($root);
        }
    }

    public function testStore()
    {
        list($filesystem) = $this->getMocks();
        $instance = new FilesystemHandler($filesystem);

        $mockFilesystem = m::mock('Illuminate\Contracts\Filesystem\Filesystem');
        $mockFilesystem->shouldReceive('put')
            ->once()
            ->with('attached/filenamestring', 'content', [])
            ->andReturn(true);

        $filesystem->shouldReceive('disk')->once()->with('local')->andReturn($mockFilesystem);

        $instance->store('content', 'attached/filenamestring', 'local');
    }

    public function testDelete()
    {
        list($filesystem) = $this->getMocks();
        $instance = new FilesystemHandler($filesystem);

        $mockFile = m::mock('Xpressengine\Storage\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')->with('disk')->andReturn('local');
        $mockFile->shouldReceive('getPathname')->andReturn('attached/filenamestring');

        $mockFilesystem = m::mock('Illuminate\Contracts\Filesystem\Filesystem');
        $mockFilesystem->shouldReceive('delete')
            ->once()
            ->with('attached/filenamestring')
            ->andReturnNull();
        $mockFilesystem->shouldReceive('exists')
            ->once()
            ->with('attached/filenamestring')
            ->andReturn(true);

        $filesystem->shouldReceive('disk')->with('local')->andReturn($mockFilesystem);

        $instance->delete($mockFile);
    }

    public function testExists()
    {
        list($filesystem) = $this->getMocks();
        $instance = new FilesystemHandler($filesystem);

        $mockFile = m::mock('Xpressengine\Storage\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')->once()->with('disk')->andReturn('local');
        $mockFile->shouldReceive('getPathname')->andReturn('attached/filenamestring');

        $mockFilesystem = m::mock('Illuminate\Contracts\Filesystem\Filesystem');
        $mockFilesystem->shouldReceive('exists')
            ->once()
            ->with('attached/filenamestring')
            ->andReturn(true);

        $filesystem->shouldReceive('disk')->once()->with('local')->andReturn($mockFilesystem);

        $this->assertTrue($instance->exists($mockFile));
    }

    private function getMocks()
    {
        return [
            m::mock('Illuminate\Filesystem\FilesystemManager'),
        ];
    }
}
