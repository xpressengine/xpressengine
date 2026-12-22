<?php

namespace Xpressengine\Tests\Storage;

use Exception;
use Mockery as m;
use RuntimeException;
use Xpressengine\Storage\Storage;

class StorageTest extends \PHPUnit\Framework\TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testUploadReturnsFileInstanceWhenFileIsValid()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $mockFile = m::mock('Xpressengine\Storage\File');

        $resource = file_get_contents(__DIR__.'/sample.png');

        $mockGuest = m::mock('Xpressengine\User\Models\Guest');
        $mockGuest->shouldReceive('getId')->andReturnNull();
        $auth->shouldReceive('user')->andReturn($mockGuest);

        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(true);
        $uploaded->shouldReceive('getClientOriginalName')->andReturn('foo.jpg');
        $uploaded->shouldReceive('getPathname')->andReturn(__DIR__.'/sample.png');
        $uploaded->shouldReceive('getClientMimeType')->andReturn('image/jpeg');
        $uploaded->shouldReceive('getMimeType')->andReturn('image/png');
        $uploaded->shouldReceive('getSize')->andReturn(123_456);
        $uploaded->shouldReceive('getClientOriginalExtension')->andReturn('png');

        $filter->shouldReceive('isValid')->once()->with($uploaded)->andReturn(true);

        $distributor->shouldReceive('allot')->once()->with($uploaded)->andReturn('local');

        $keygen->shouldReceive('generate')->once()->andReturn('made-key');

        $handler->shouldReceive('store')
            ->once()
            ->with($resource, m::on(function () {
                return true;
            }), 'local', [])
            ->andReturn(true);

        $repo->shouldReceive('create')->once()->with(m::on(function ($args) {
            $arr = [
                'user_id' => null,
                'clientname' => 'foo.jpg',
                'mime' => 'image/png',
                'size' => 123_456,
            ];

            $args = array_intersect_key($args, $arr);

            return $args['user_id'] === null
                && $args['clientname'] === 'foo.jpg'
                && $args['mime'] === 'image/png'
                && $args['size'] === 123_456;
        }), 'made-key')->andReturn($mockFile);

        $file = $instance->upload($uploaded, 'attached');

        $this->assertInstanceOf('Xpressengine\Storage\File', $file);
    }

    public function testUploadThrownExceptionWhenFileIsInvalid()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(false);
        $uploaded->shouldReceive('getClientOriginalName')->andReturn('filename.jpg');
        $uploaded->shouldReceive('getErrorMessage')->andReturn('exceeds your upload_max_filesize ini directive');

        try {
            $instance->upload($uploaded, 'attached');
            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Storage\Exceptions\InvalidFileException', $e);
        }
    }

    public function testUploadThrownExceptionWhenWritingFail()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $resource = file_get_contents(__DIR__.'/sample.png');

        $mockGuest = m::mock('Xpressengine\User\Models\Guest');
        $mockGuest->shouldReceive('getId')->andReturnNull();
        $auth->shouldReceive('user')->andReturn($mockGuest);

        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(true);
        $uploaded->shouldReceive('getClientOriginalName')->andReturn('sample.sample');
        $uploaded->shouldReceive('getSize')->andReturn(strlen($resource));
        $uploaded->shouldReceive('getPathname')->andReturn(__DIR__.'/sample.png');
        $uploaded->shouldReceive('getClientOriginalExtension')->andReturn('png');
        $uploaded->shouldReceive('getMimeType')->andReturn('image/png');

        $filter->shouldReceive('isValid')->once()->with($uploaded)->andReturn(true);

        $keygen->shouldReceive('generate')->once()->andReturn('made-key');

        $distributor->shouldReceive('allot')->once()->with($uploaded)->andReturn('local');

        $handler->shouldReceive('store')
            ->once()
            ->with($resource, m::on(function () {
                return true;
            }), 'local', [])
            ->andReturn(false);

        try {
            $instance->upload($uploaded, 'attached');
            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Storage\Exceptions\WritingFailException', $e);
        }
    }

    public function testExtensionlessUploadUsesInferredExtensionForBothNames()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);
        $uploaded = new \Symfony\Component\HttpFoundation\File\UploadedFile(
            __DIR__.'/sample.png', 'clipboard', 'image/png', null, true,
        );
        $filter->shouldReceive('isValid')->once()->with($uploaded)->andReturn(true);
        $keygen->shouldReceive('generate')->once()->andReturn('extensionless-id');
        $user = m::mock('Xpressengine\User\Models\Guest');
        $user->shouldReceive('getId')->andReturnNull();
        $auth->shouldReceive('user')->andReturn($user);
        $handler->shouldReceive('store')->once()->andReturn(true);
        $expected = new \Xpressengine\Storage\File;
        $repo->shouldReceive('create')->once()->with(m::on(function ($attributes) {
            return $attributes['clientname'] === 'clipboard.png'
                && str_ends_with($attributes['filename'], '.png');
        }), 'extensionless-id')->andReturn($expected);

        $this->assertSame($expected, $instance->upload($uploaded, 'attached', disk: 'local'));
    }

    public function testUninferrableUploadDoesNotAppendATrailingDot()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);
        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(true);
        $uploaded->shouldReceive('getClientOriginalName')->andReturn('clipboard');
        $uploaded->shouldReceive('getClientOriginalExtension')->andReturn('');
        $uploaded->shouldReceive('getExtension')->andReturn('');
        $uploaded->shouldReceive('guessExtension')->andReturnNull();
        $uploaded->shouldReceive('getPathname')->andReturn(__DIR__.'/sample.png');
        $uploaded->shouldReceive('getMimeType')->andReturn('application/x-unknown');
        $uploaded->shouldReceive('getSize')->andReturn(10);
        $filter->shouldReceive('isValid')->once()->andReturn(true);
        $keygen->shouldReceive('generate')->once()->andReturn('no-extension-id');
        $user = m::mock('Xpressengine\User\Models\Guest');
        $user->shouldReceive('getId')->andReturnNull();
        $auth->shouldReceive('user')->andReturn($user);
        $handler->shouldReceive('store')->once()->andReturn(true);
        $expected = new \Xpressengine\Storage\File;
        $repo->shouldReceive('create')->once()->with(m::on(function ($attributes) {
            return $attributes['clientname'] === 'clipboard'
                && ! str_ends_with($attributes['filename'], '.');
        }), 'no-extension-id')->andReturn($expected);

        $this->assertSame($expected, $instance->upload($uploaded, 'attached', disk: 'local'));
    }

    public function testCreateRejectsAPathInTheFilenameBeforeWriting()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $keygen->shouldNotReceive('generate');
        $handler->shouldNotReceive('store');
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $this->expectException(\InvalidArgumentException::class);
        $instance->create('bytes', 'public', '../other.php');
    }

    public function testStreamDownloadSendsBytesAndClosesTheSource()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);
        $file = new \Xpressengine\Storage\File;
        $repo->shouldReceive('increment')->once()->with($file, 'download_count')->andReturn(1);
        $handler->shouldReceive('exists')->once()->with($file)->andReturn(true);
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, "first\0last");
        rewind($stream);
        $handler->shouldReceive('readStream')->once()->with($file)->andReturn($stream);
        $response->shouldReceive('streamDownload')->once()
            ->with(m::type('Closure'), 'safe name.png')
            ->andReturnUsing(fn ($callback) => new \Symfony\Component\HttpFoundation\StreamedResponse($callback));

        $download = $instance->streamDownload($file, "safe,name.png\r\n");
        ob_start();
        try {
            $download->sendContent();
            $this->assertSame("first\0last", ob_get_contents());
        } finally {
            ob_end_clean();
        }
        $this->assertFalse(is_resource($stream));
    }

    public function testCreate()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $mockFile = m::mock('Xpressengine\Storage\File');

        $mockGuest = m::mock('Xpressengine\User\Models\Guest');
        $mockGuest->shouldReceive('getId')->andReturnNull();
        $auth->shouldReceive('user')->andReturn($mockGuest);

        $mockTempFile = m::mock('Symfony\Component\HttpFoundation\File\File');
        $mockTempFile->shouldReceive('getMimeType')->andReturn('image/png');
        $mockTempFile->shouldReceive('getSize')->andReturn(123_456);

        $keygen->shouldReceive('generate')->andReturn('made-key');
        $temps->shouldReceive('create')->once()->with('file_get_content')->andReturn($mockTempFile);

        $handler->shouldReceive('store')->once()->with('file_get_content', m::on(function () {
            return true;
        }), 'local', [])->andReturn(true);

        $mockTempFile->shouldReceive('destroy')->andReturnNull();

        $repo->shouldReceive('create')->once()->with(m::on(function ($args) {
            $arr = [
                'user_id' => null,
                'mime' => 'image/png',
                'size' => 123_456,
            ];

            $args = array_intersect_key($args, $arr);

            return $args['user_id'] === null
                && $args['mime'] === 'image/png'
                && $args['size'] === 123_456;
        }), 'made-key')->andReturn($mockFile);

        $file = $instance->create('file_get_content', 'path/to', 'filename', 'local', 'origin-key');

        $this->assertInstanceOf('Xpressengine\Storage\File', $file);
    }

    public function testFailedRegistrationRemovesOnlyTheNewOriginalOrDerivative()
    {
        $root = sys_get_temp_dir().'/xe-register-'.bin2hex(random_bytes(8));
        $manager = new \Illuminate\Filesystem\FilesystemManager(new \Illuminate\Container\Container);

        $disk = $manager->createLocalDriver([
            'root' => $root,
            'throw' => true,
        ]);

        $manager->set('local', $disk);
        [$repo, , $auth, $keygen, $distributor, , $response, $filter] = $this->getMocks();

        $storage = new Storage(
            $repo,
            new \Xpressengine\Storage\FilesystemHandler($manager),
            $auth,
            $keygen,
            $distributor,
            new \Xpressengine\Storage\TempFileCreator,
            $response,
            $filter,
        );

        $user = m::mock('Xpressengine\User\UserInterface');
        $user->shouldReceive('getId')->andReturn('user');
        $filter->shouldReceive('isValid')->andReturnTrue();

        $upload = new \Symfony\Component\HttpFoundation\File\UploadedFile(
            __DIR__.'/sample.png',
            'same.png',
            'image/png',
            null,
            true,
        );

        $keygen->shouldReceive('generate')->andReturn('abcd1', 'abcd2', 'abcd3', 'abcd4');
        $failure = new RuntimeException('registration failed');

        $repo->shouldReceive('create')->times(4)->andReturnUsing(
            function ($attributes, $id) use ($disk, $failure) {
                $file = new \Xpressengine\Storage\File($attributes);
                $this->assertTrue($disk->exists($file->getPathname()));

                if ($id === 'abcd1' || $id === 'abcd3') {
                    throw $failure;
                }

                return $file;
            },
        );

        try {
            $disk->put('media/ab/cd/same.png', 'legacy');

            foreach ([
                fn () => $storage->upload($upload, 'media', 'same.png', 'local', $user),
                fn () => $storage->create('thumbnail', 'media', 'same.png', 'local', 'abcd2', $user),
            ] as $write) {
                $before = $disk->allFiles();

                try {
                    $write();
                    $this->fail('Expected registration failure');
                } catch (RuntimeException $error) {
                    $this->assertSame($failure, $error);
                }

                $this->assertSame($before, $disk->allFiles());
                $file = $write();
                $this->assertTrue($disk->exists($file->getPathname()));
            }

            $this->assertSame('legacy', $disk->get('media/ab/cd/same.png'));
            $this->assertCount(3, $disk->allFiles());
        } finally {
            (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($root);
        }
    }

    public function testDownloadThrownExceptionWhenFileNotExists()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $mockFile = m::mock('Xpressengine\Storage\File');

        $handler->shouldReceive('exists')->once()->with($mockFile)->andReturn(false);

        try {
            $instance->download($mockFile);
            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Storage\Exceptions\FileDoesNotExistException', $e);
        }
    }

    public function testDelete()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $mockFile = m::mock('Xpressengine\Storage\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')->with('id')->andReturn('foo');
        $mockFile->shouldReceive('getAttribute')->with('origin_id')->andReturnNull();

        $mockChild = m::mock('Xpressengine\Storage\File');
        $mockChild->shouldReceive('hasMacro')->andReturn(false);
        $mockChild->shouldReceive('getAttribute')->with('id')->andReturn('bar');
        $mockChild->shouldReceive('getAttribute')->with('origin_id')->andReturn('foo');

        $mockFile->shouldReceive('getRawDerives')->andReturn([$mockChild]);

        $conn = m::mock('stdClass');
        $conn->shouldReceive('table')->andReturnSelf();
        $conn->shouldReceive('where')->once()->with('file_id', 'foo')->andReturnSelf();
        $conn->shouldReceive('where')->once()->with('file_id', 'bar')->andReturnSelf();
        $conn->shouldReceive('delete')->twice();

        $mockFile->shouldReceive('getConnection')->andReturn($conn);
        $mockFile->shouldReceive('getFileableTable')->andReturn('fileableTable');
        $mockChild->shouldReceive('getConnection')->andReturn($conn);
        $mockChild->shouldReceive('getFileableTable')->andReturn('fileableTable');

        $handler->shouldReceive('delete')->once()->with($mockChild)->andReturnNull();
        $handler->shouldReceive('delete')->once()->with($mockFile)->andReturnNull();

        $repo->shouldReceive('delete')->once()->with($mockFile)->andReturn(true);
        $repo->shouldReceive('delete')->once()->with($mockChild)->andReturn(true);

        $result = $instance->delete($mockFile);

        $this->assertTrue($result);
    }

    public function testBind()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $mockFile = m::mock('Xpressengine\Storage\File')->shouldAllowMockingProtectedMethods();
        $mockConn = m::mock('stdClass');

        $mockFile->shouldReceive('getConnection')->andReturn($mockConn);
        $mockFile->shouldReceive('getFileableTable')->andReturn('fileable_table');
        $mockFile->shouldReceive('getKey')->andReturn('file-id');

        $mockConn->shouldReceive('table')->once()->with('fileable_table')->andReturnSelf();

        $mockConn->shouldReceive('insert')->once()->with(m::on(function ($args) {
            return $args['file_id'] == 'file-id' && $args['fileable_id'] == 'fileable-id';
        }))->andReturnSelf();

        $repo->shouldReceive('increment')->andReturn(true);

        $instance->bind('fileable-id', $mockFile);
    }

    public function testUnBindNotRemovedFileWhenFlagFalse()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();
        $instance = new Storage($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter);

        $mockFile = m::mock('Xpressengine\Storage\File');
        $mockConn = m::mock('stdClass');

        $mockFile->shouldReceive('getConnection')->andReturn($mockConn);
        $mockFile->shouldReceive('getFileableTable')->andReturn('fileable_table');
        $mockFile->shouldReceive('getKey')->andReturn('file-id');

        $mockConn->shouldReceive('table')->once()->with('fileable_table')->andReturnSelf();
        $mockConn->shouldReceive('where')->once()->with('file_id', 'file-id')->andReturnSelf();
        $mockConn->shouldReceive('where')->once()->with('fileable_id', 'fileable-id')->andReturnSelf();
        $mockConn->shouldReceive('delete')->once()->andReturn(1);

        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')->with('use_count')->andReturn(1);
        $repo->shouldReceive('decrement')->andReturn(true);

        $instance->unBind('fileable-id', $mockFile);
    }

    public function testUnBindWillRemovedFileWhenFlagTrue()
    {
        list($repo, $handler, $auth, $keygen, $distributor, $temps, $response, $filter) = $this->getMocks();

        $instance = $this->getMockBuilder(Storage::class)
            ->onlyMethods(['delete'])
            ->setConstructorArgs([
                $repo,
                $handler,
                $auth,
                $keygen,
                $distributor,
                $temps,
                $response,
                $filter,
            ])
            ->getMock();

        $mockFile = m::mock('Xpressengine\Storage\File');
        $mockConn = m::mock('stdClass');

        $mockFile->shouldReceive('getConnection')->andReturn($mockConn);
        $mockFile->shouldReceive('getFileableTable')->andReturn('fileable_table');
        $mockFile->shouldReceive('getKey')->andReturn('file-id');

        $mockConn->shouldReceive('table')->once()->with('fileable_table')->andReturnSelf();
        $mockConn->shouldReceive('where')->once()->with('file_id', 'file-id')->andReturnSelf();
        $mockConn->shouldReceive('where')->once()->with('fileable_id', 'fileable-id')->andReturnSelf();
        $mockConn->shouldReceive('delete')->once()->andReturn(1);

        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')->with('use_count')->andReturn(1);

        $instance->expects($this->once())->method('delete')->with($mockFile)->willReturn(true);

        $instance->unBind('fileable-id', $mockFile, true);
    }

    public function getMocks()
    {
        return [
            m::mock('Xpressengine\Storage\FileRepository'),
            m::mock('Xpressengine\Storage\FilesystemHandler'),
            m::mock('Xpressengine\User\GuardInterface'),
            m::mock('Xpressengine\Keygen\Keygen'),
            m::mock('Xpressengine\Storage\Distributor'),
            m::mock('Xpressengine\Storage\TempFileCreator'),
            m::mock('Illuminate\Contracts\Routing\ResponseFactory'),
            m::mock('Xpressengine\Storage\MimeFilter'),
        ];
    }
}
