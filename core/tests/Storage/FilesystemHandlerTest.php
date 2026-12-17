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
            }

            // 일반 파일을 디렉터리로 읽는 경우와 파일이 없는 경우를 구분해 확인한다.
            foreach ([
                'data/child',
                'missing',
            ] as $filename) {
                $file->filename = $filename;

                try {
                    $handler->read($file);
                    $this->fail('Expected a file read failure.');
                } catch (FileDoesNotExistException $e) {
                    $this->assertSame($throw, $e->getPrevious() instanceof UnableToReadFile);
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
