<?php

/**
 * Class StorageTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Storage;

use ArrayIterator;
use Exception;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use InvalidArgumentException;
use League\Flysystem\UnableToWriteFile;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use RuntimeException;
use stdClass;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\Storage\Exceptions\WritingFailException;
use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;

/**
 * Class StorageTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_valid_upload_returns_file()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $mockFile = m::mock('Xpressengine\Storage\Models\File');

        $resource = file_get_contents(__DIR__.'/sample.png');

        /** @var Guest&MockInterface $mockGuest */
        $mockGuest = m::mock('Xpressengine\User\Models\Guest');
        $mockGuest->shouldReceive('getId')->andReturnNull();

        /** @var UploadedFile&MockInterface $uploaded */
        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(true);
        $uploaded->shouldReceive('getClientOriginalName')
            ->andReturn('foo.jpg');
        $uploaded->shouldReceive('getPathname')
            ->andReturn(__DIR__.'/sample.png');
        $uploaded->shouldReceive('getClientMimeType')
            ->andReturn('image/png');
        $uploaded->shouldReceive('getMimeType')->andReturn('image/png');
        $uploaded->shouldReceive('getSize')->andReturn(123_456);
        $uploaded->shouldReceive('getClientOriginalExtension')
            ->andReturn('png');

        $distributor->shouldReceive('allot')
            ->once()
            ->with($uploaded)
            ->andReturn('local');

        $handler->shouldReceive('storeExclusive')
            ->once()
            ->with($resource, m::on(function () {
                return true;
            }), 'local', [])
            ->andReturn(true);

        $repo->shouldReceive('create')
            ->once()
            ->with(m::on(function ($args) {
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
            }), 'made-key')
            ->andReturn($mockFile);

        $file = $instance->upload(
            uploaded: $uploaded,
            path: 'attached',
            user: $mockGuest,
        );

        $this->assertInstanceOf('Xpressengine\Storage\Models\File', $file);
    }

    public function test_upload_guesses_missing_extension()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $mockFile = m::mock('Xpressengine\Storage\Models\File');

        $resource = file_get_contents(__DIR__.'/sample.png');

        /** @var Guest&MockInterface $mockGuest */
        $mockGuest = m::mock('Xpressengine\User\Models\Guest');
        $mockGuest->shouldReceive('getId')->andReturnNull();

        /** @var UploadedFile&MockInterface $uploaded */
        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(true);
        $uploaded->shouldReceive('getClientOriginalName')
            ->andReturn('upload');
        $uploaded->shouldReceive('getPathname')
            ->andReturn(__DIR__.'/sample.png');
        $uploaded->shouldReceive('getClientMimeType')
            ->andReturn('image/png');
        $uploaded->shouldReceive('getMimeType')->andReturn('image/png');
        $uploaded->shouldReceive('getSize')->andReturn(123_456);
        $uploaded->shouldReceive('getClientOriginalExtension')
            ->andReturn('');
        $uploaded->shouldReceive('getExtension')->andReturn('');
        $uploaded->shouldReceive('guessExtension')->andReturn('png');

        $distributor->shouldReceive('allot')
            ->once()
            ->with($uploaded)
            ->andReturn('local');

        $handler->shouldReceive('storeExclusive')
            ->once()
            ->with($resource, m::on(function ($pathname) {
                return str_ends_with($pathname, '.png');
            }), 'local', [])
            ->andReturn(true);

        $repo->shouldReceive('create')
            ->once()
            ->with(m::on(function ($args) {
                $arr = [
                    'filename' => null,
                    'clientname' => null,
                ];

                $args = array_intersect_key($args, $arr);

                return str_ends_with($args['filename'], '.png')
                    && $args['clientname'] === 'upload.png';
            }), 'made-key')
            ->andReturn($mockFile);

        $file = $instance->upload($uploaded, 'attached', null, null, $mockGuest);

        $this->assertInstanceOf('Xpressengine\Storage\Models\File', $file);
    }

    public function test_upload_rejects_invalid_file()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        /** @var Guest&MockInterface $mockGuest */
        $mockGuest = m::mock('Xpressengine\User\Models\Guest');
        $mockGuest->shouldReceive('getId')->andReturnNull();

        /** @var UploadedFile&MockInterface $uploaded */
        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(false);
        $uploaded->shouldReceive('getClientOriginalName')
            ->andReturn('filename.jpg');
        $uploaded->shouldReceive('getErrorMessage')
            ->andReturn('exceeds your upload_max_filesize ini directive');

        try {
            $instance->upload(
                uploaded: $uploaded,
                path: 'attached',
                user: $mockGuest,
            );

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Storage\Exceptions\InvalidFileException',
                $e,
            );
        }
    }

    public function test_upload_throws_on_write_failure()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $resource = file_get_contents(__DIR__.'/sample.png');

        /** @var Guest&MockInterface $mockGuest */
        $mockGuest = m::mock('Xpressengine\User\Models\Guest');
        $mockGuest->shouldReceive('getId')->andReturnNull();

        /** @var UploadedFile&MockInterface $uploaded */
        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(true);
        $uploaded->shouldReceive('getClientOriginalName')
            ->andReturn('sample.sample');
        $uploaded->shouldReceive('getPathname')
            ->andReturn(__DIR__.'/sample.png');
        $uploaded->shouldReceive('getClientOriginalExtension')
            ->andReturn('png');
        $uploaded->shouldReceive('getClientMimeType')
            ->andReturn('image/png');
        $uploaded->shouldReceive('getMimeType')->andReturn('image/png');
        $uploaded->shouldReceive('getSize')->andReturn(123_456);

        $distributor->shouldReceive('allot')
            ->once()
            ->with($uploaded)
            ->andReturn('local');

        $handler->shouldReceive('storeExclusive')
            ->once()
            ->with(
                $resource,
                m::on(static function () {
                    return true;
                }),
                'local',
                [],
            )
            ->andReturn(false);

        try {
            $instance->upload(
                uploaded: $uploaded,
                path: 'attached',
                user: $mockGuest,
            );

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Storage\Exceptions\WritingFailException',
                $e,
            );
        }
    }

    public function test_private_upload_uses_private_storage_and_persists_the_disk(): void
    {
        [$repo, $handler, $keygen, $distributor, $temps, $response, $filter] = $this->getMocks();
        $storage = $this->makeStorage($repo, $handler, $keygen, $distributor, $temps, $response, $filter);
        $guest = m::mock(Guest::class);
        $guest->shouldReceive('getId')->andReturnNull();
        $handler->shouldReceive('storeExclusive')->once()
            ->with('text', m::type('string'), 'private', ['visibility' => 'private'])
            ->andReturnTrue();
        $repo->shouldReceive('create')->once()
            ->with(m::subset(['disk' => 'private']), 'made-key')
            ->andReturn(m::mock(\Xpressengine\Storage\Models\File::class));

        $storage->create('text', 'public/posts', 'note.txt', 'public', null, $guest, ['visibility' => 'private']);
    }

    public function test_create_file()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $mockFile = m::mock('Xpressengine\Storage\Models\File');

        /** @var Guest&MockInterface $mockGuest */
        $mockGuest = m::mock('Xpressengine\User\Models\Guest');
        $mockGuest->shouldReceive('getId')->andReturnNull();

        $handler->shouldReceive('storeExclusive')
            ->once()
            ->with('file_get_content', m::on(function () {
                return true;
            }), 'local', [])
            ->andReturn(true);

        $repo->shouldReceive('create')
            ->once()
            ->with(m::on(function ($args) {
                $arr = [
                    'user_id' => null,
                    'size' => strlen('file_get_content'),
                ];

                $args = array_intersect_key($args, $arr);

                return $args['user_id'] === null
                    && $args['size'] === strlen('file_get_content');
            }), 'made-key')
            ->andReturn($mockFile);

        $file = $instance->create(
            'file_get_content',
            'path/to',
            'filename',
            'local',
            'origin-key',
            $mockGuest,
        );

        $this->assertInstanceOf('Xpressengine\Storage\Models\File', $file);
    }

    public function test_download_rejects_missing_file()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $mockFile = m::mock('Xpressengine\Storage\Models\File');

        $handler->shouldReceive('exists')
            ->once()
            ->with($mockFile)
            ->andReturn(false);

        try {
            $instance->download($mockFile);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Storage\Exceptions\FileDoesNotExistException',
                $e,
            );
        }
    }

    public function test_delete_file()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $mockFile = m::mock('Xpressengine\Storage\Models\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('id')
            ->andReturn('foo');
        $mockFile->shouldReceive('getAttribute')
            ->with('origin_id')
            ->andReturnNull();

        $mockChild = m::mock('Xpressengine\Storage\Models\File');
        $mockChild->shouldReceive('hasMacro')->andReturn(false);
        $mockChild->shouldReceive('getAttribute')
            ->with('id')
            ->andReturn('bar');
        $mockChild->shouldReceive('getAttribute')
            ->with('origin_id')
            ->andReturn('foo');

        $mockFile->shouldReceive('getRawDerives')
            ->andReturn(new \Illuminate\Database\Eloquent\Collection([$mockChild]));

        /** @var stdClass&MockInterface $conn */
        $conn = m::mock('stdClass');
        $conn->shouldReceive('afterCommit')
            ->twice()
            ->andReturnUsing(static fn ($callback) => $callback());
        $conn->shouldReceive('transaction')
            ->twice()
            ->andReturnUsing(
                static fn (callable $callback): mixed => $callback(),
            );
        $conn->shouldReceive('table')->andReturnSelf();
        $conn->shouldReceive('where')
            ->once()
            ->with('file_id', '=', 'foo')
            ->andReturnSelf();
        $conn->shouldReceive('where')
            ->once()
            ->with('file_id', '=', 'bar')
            ->andReturnSelf();
        $conn->shouldReceive('delete')->twice();

        $mockFile->shouldReceive('getConnection')->andReturn($conn);
        $mockFile->shouldReceive('getFileableTable')
            ->andReturn('fileableTable');

        $mockChild->shouldReceive('getConnection')->andReturn($conn);
        $mockChild->shouldReceive('getFileableTable')
            ->andReturn('fileableTable');

        $handler->shouldReceive('delete')
            ->once()
            ->with($mockChild)
            ->andReturn(true);
        $handler->shouldReceive('delete')
            ->once()
            ->with($mockFile)
            ->andReturn(true);

        $repo->shouldReceive('delete')
            ->once()
            ->with($mockFile)
            ->andReturn(true);
        $repo->shouldReceive('delete')
            ->once()
            ->with($mockChild)
            ->andReturn(true);

        $result = $instance->delete($mockFile);

        $this->assertTrue($result);
    }

    public function test_bind_file()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $mockFile = m::mock('Xpressengine\Storage\Models\File')
            ->shouldAllowMockingProtectedMethods();

        /** @var stdClass&MockInterface $mockConn */
        $mockConn = m::mock('stdClass');

        $mockFile->shouldReceive('getConnection')->andReturn($mockConn);
        $mockFile->shouldReceive('getFileableTable')
            ->andReturn('fileable_table');
        $mockFile->shouldReceive('getKey')->andReturn('file-id');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')->with('site_key')->andReturn('tenant');

        $mockConn->shouldReceive('table')
            ->once()
            ->with('fileable_table')
            ->andReturnSelf();
        $mockConn->shouldReceive('insert')
            ->once()
            ->with(m::on(function ($args) {
                return $args['file_id'] === 'file-id' && $args['fileable_id'] === 'fileable-id'
                    && $args['site_key'] === 'tenant' && $args['editor_instance_id'] === '';
            }))
            ->andReturnSelf();

        $repo->shouldReceive('increment')->andReturn(true);

        $instance->bind('fileable-id', $mockFile);
    }

    public function test_un_bind_not_removed_file_when_flag_false()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $mockFile = m::mock('Xpressengine\Storage\Models\File');
        /** @var stdClass&MockInterface $mockConn */
        $mockConn = m::mock('stdClass');

        $mockFile->shouldReceive('getConnection')->andReturn($mockConn);
        $mockFile->shouldReceive('getFileableTable')
            ->andReturn('fileable_table');
        $mockFile->shouldReceive('getKey')->andReturn('file-id');

        $mockConn->shouldReceive('table')
            ->once()
            ->with('fileable_table')
            ->andReturnSelf();
        $mockConn->shouldReceive('where')
            ->once()
            ->with('file_id', '=', 'file-id')
            ->andReturnSelf();
        $mockConn->shouldReceive('where')
            ->once()
            ->with('fileable_id', '=', 'fileable-id')
            ->andReturnSelf();
        $mockConn->shouldReceive('delete')
            ->once()
            ->andReturn(1);

        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('use_count')
            ->andReturn(1);

        $repo->shouldReceive('decrement')->andReturn(true);

        $instance->unBind('fileable-id', $mockFile);
    }

    public function test_un_bind_will_removed_file_when_flag_true()
    {
        [
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ] = $this->getMocks();

        $instance = $this->getMockBuilder(Storage::class)
            ->onlyMethods(['delete'])
            ->setConstructorArgs(
                $this->storageConstructorArgs(
                    $repo,
                    $handler,
                    $keygen,
                    $distributor,
                    $temps,
                    $response,
                    $filter,
                ),
            )
            ->getMock();

        $mockFile = m::mock('Xpressengine\Storage\Models\File');
        /** @var stdClass&MockInterface $mockConn */
        $mockConn = m::mock('stdClass');

        $mockFile->shouldReceive('getConnection')->andReturn($mockConn);
        $mockFile->shouldReceive('getFileableTable')
            ->andReturn('fileable_table');
        $mockFile->shouldReceive('getKey')->andReturn('file-id');

        $mockConn->shouldReceive('table')
            ->once()
            ->with('fileable_table')
            ->andReturnSelf();
        $mockConn->shouldReceive('where')
            ->once()
            ->with('file_id', '=', 'file-id')
            ->andReturnSelf();
        $mockConn->shouldReceive('where')
            ->once()
            ->with('fileable_id', '=', 'fileable-id')
            ->andReturnSelf();
        $mockConn->shouldReceive('delete')
            ->once()
            ->andReturn(1);

        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('use_count')
            ->andReturn(1);

        $instance->expects($this->once())
            ->method('delete')
            ->with($mockFile)
            ->willReturn(true);

        $instance->unBind('fileable-id', $mockFile, true);
    }

    public function test_unknown_extension_leaves_no_trailing_dot()
    {
        list(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ) = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        /** @var UploadedFile&MockInterface $uploaded */
        $uploaded = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');
        $uploaded->shouldReceive('isValid')->andReturn(true);
        $uploaded->shouldReceive('getClientOriginalName')
            ->andReturn('clipboard');
        $uploaded->shouldReceive('getClientOriginalExtension')
            ->andReturn('');
        $uploaded->shouldReceive('getExtension')->andReturn('');
        $uploaded->shouldReceive('guessExtension')->andReturnNull();
        $uploaded->shouldReceive('getPathname')
            ->andReturn(__DIR__.'/sample.png');
        $uploaded->shouldReceive('getMimeType')
            ->andReturn('application/x-unknown');
        $uploaded->shouldReceive('getSize')->andReturn(10);

        /** @var Guest&MockInterface $user */
        $user = m::mock('Xpressengine\User\Models\Guest');
        $user->shouldReceive('getId')->andReturnNull();

        $handler->shouldReceive('storeExclusive')
            ->once()
            ->andReturn(true);

        $expected = new File;

        $repo->shouldReceive('create')
            ->once()
            ->with(m::on(function ($attributes) {
                return $attributes['clientname'] === 'clipboard'
                    && ! str_ends_with($attributes['filename'], '.');
            }), 'made-key')
            ->andReturn($expected);

        $this->assertSame($expected, $instance->upload(
            $uploaded,
            'attached',
            disk: 'local',
            user: $user,
        ));
    }

    public function test_forced_upload_rejects_config_disguise(): void
    {
        $storage = $this->makeStorage(...$this->getMocks());

        $this->expectException(InvalidFileException::class);

        $storage->upload(
            new UploadedFile(__DIR__.'/sample.png', 'photo.png'),
            'attached',
            name: 'Web.Config',
            disk: 'local',
            user: m::mock(Guest::class),
            force: true,
        );
    }

    public function test_forced_upload_blocks_executables_by_mime()
    {
        list(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ) = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        // A real non-HTTP upload is invalid without the public force flag.
        $upload = new UploadedFile(
            __DIR__.'/sample.png',
            'imported.png',
            'image/jpeg',
        );

        /** @var Guest&MockInterface $user */
        $user = m::mock('Xpressengine\User\Models\Guest');
        $user->shouldReceive('getId')->andReturnNull();

        $handler->shouldReceive('storeExclusive')
            ->once()
            ->with(
                file_get_contents(__DIR__.'/sample.png'),
                m::type('string'),
                'local',
                [],
            )
            ->andReturn(true);

        $repo->shouldReceive('create')
            ->once()
            ->with(m::on(function ($attributes) {
                return $attributes['mime'] === 'image/png'
                    && $attributes['clientname'] === 'imported.png';
            }), 'made-key')
            ->andReturn(new File);

        $instance->upload(
            $upload,
            'attached',
            disk: 'local',
            user: $user,
            force: true,
        );

        $executable = new UploadedFile(
            __DIR__.'/sample.png',
            'payload.phar',
            'image/png',
        );

        $this->expectException(InvalidFileException::class);

        $instance->upload(
            $executable,
            'attached',
            disk: 'local',
            user: $user,
            force: true,
        );
    }

    public function test_write_failure_aborts_registration(): void
    {
        list($repo, $handler, $keygen, $distributor, , $response, $filter) = $this->getMocks();

        $temps = new \Xpressengine\Storage\Factories\TempFileFactory(
            new \Xpressengine\Storage\Actions\CreateTempFileAction(
                new Filesystem,
            ),
        );

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $failure = UnableToWriteFile::atLocation('attached/file.png', 'driver unavailable');
        /** @var Guest&MockInterface $user */
        $user = m::mock('Xpressengine\User\Models\Guest');
        $user->shouldReceive('getId')->andReturnNull();

        $handler->shouldReceive('storeExclusive')
            ->once()
            ->andThrow($failure);

        $repo->shouldReceive('create')->once()->andReturn(new File);

        try {
            $instance->create(
                'binary content',
                'attached',
                'file.png',
                'local',
                user: $user,
            );

            $this->fail('Expected a storage write failure.');
        } catch (WritingFailException $error) {
            $this->assertSame($failure, $error->getPrevious());
        } finally {
            $temps->destroyCreatedFiles();
        }
    }

    public function test_create_rejects_paths_before_writing(): void
    {
        list(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ) = $this->getMocks();

        $handler->shouldNotReceive('storeExclusive');

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $this->expectException(InvalidArgumentException::class);

        $instance->create(
            'bytes',
            'public',
            '../other.php',
            user: m::mock(UserInterface::class),
        );
    }

    public function test_download_streams_bytes_and_closes_source(): void
    {
        list(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        ) = $this->getMocks();

        $instance = $this->makeStorage(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $filter,
        );

        $file = new File;

        $repo->shouldReceive('increment')
            ->once()
            ->with($file, 'download_count')
            ->andReturn(1);

        $handler->shouldReceive('exists')
            ->once()
            ->with($file)
            ->andReturn(true);

        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, "first\0last");

        rewind($stream);

        $handler->shouldReceive('readStream')
            ->once()
            ->with($file)
            ->andReturn($stream);

        $response->shouldReceive('streamDownload')
            ->once()
            ->with(m::type('Closure'), 'safe name.png')
            ->andReturnUsing(fn ($callback) => new StreamedResponse($callback));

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

    public function test_registration_precedes_exclusive_writes_and_path_collisions_retry()
    {
        $root = sys_get_temp_dir().'/xe-register-'.bin2hex(random_bytes(8));
        $manager = new FilesystemManager(new Container);

        $disk = $manager->createLocalDriver([
            'root' => $root,
            'throw' => true,
        ]);

        $manager->set('local', $disk);

        [
            $repo,
            , $keygen,
            $distributor,
            , $response,
            $filter,
        ] = $this->getMocks();

        $keygen = new readonly class extends \Xpressengine\Keygen\Keygen
        {
            private ArrayIterator $ids;

            public function __construct()
            {
                $this->ids = new ArrayIterator([
                    'abcd1',
                    'abcd',
                    'abcd2',
                    'abcd3',
                    'abcd4',
                ]);
            }

            public function generate(): string
            {
                $id = $this->ids->current();

                $this->ids->next();

                return $id;
            }
        };

        $storage = $this->makeStorage(
            $repo,
            new FilesystemHandler($manager),
            $keygen,
            $distributor,
            new \Xpressengine\Storage\Factories\TempFileFactory(
                new \Xpressengine\Storage\Actions\CreateTempFileAction(new Filesystem),
            ),
            $response,
            $filter,
        );

        /** @var UserInterface&MockInterface $user */
        $user = m::mock('Xpressengine\User\UserInterface');
        $user->shouldReceive('getId')->andReturn('user');

        $upload = new UploadedFile(
            __DIR__.'/sample.png',
            'same.png',
            'image/png',
            null,
            true,
        );

        $failure = new RuntimeException('registration failed');

        $repo->shouldReceive('create')
            ->times(5)
            ->andReturnUsing(
                function ($attributes, $id) use ($disk, $failure) {
                    $file = new File($attributes);

                    $this->assertSame($id === 'abcd', $disk->exists($file->getPathname()));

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
                fn () => $storage->create(
                    'thumbnail',
                    'media',
                    'same.png',
                    'local',
                    'abcd2',
                    $user,
                ),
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
            (new Filesystem)->deleteDirectory($root);
        }
    }

    public function getMocks()
    {
        $connection = m::mock(\Illuminate\Database\Connection::class);
        $connection->shouldReceive('transaction')->andReturnUsing(fn ($callback) => $callback());
        $connection->shouldReceive('afterRollBack');
        $repo = m::mock('Xpressengine\Storage\Repositories\FileRepository');
        $repo->shouldReceive('getConnection')->andReturn($connection);
        $repo->shouldReceive('create')->andReturn(new File)->byDefault();

        return [
            $repo,
            m::mock('Xpressengine\Storage\FilesystemHandler'),
            new StorageTestKeygen,
            m::mock('Xpressengine\Storage\Distributors\Constructs\Distributor'),
            new \Xpressengine\Storage\Factories\TempFileFactory(
                new \Xpressengine\Storage\Actions\CreateTempFileAction(
                    new \Illuminate\Filesystem\Filesystem,
                ),
            ),
            m::mock('Illuminate\Contracts\Routing\ResponseFactory'),
            new \Xpressengine\Storage\Actions\ValidateUploadAction(
                new \Xpressengine\Storage\Support\MimeFilter(
                    new \Xpressengine\Storage\Stores\FilesystemConfigStore(
                        new \Illuminate\Config\Repository([
                            'filesystems' => [
                                'filter' => 'none',
                                'mimes' => [
                                    'blocked' => [
                                        'phar' => 'application/x-httpd-php',
                                    ],
                                ],
                            ],
                        ]),
                    ),
                ),
            ),
        ];
    }

    private function makeStorage(
        $repo,
        $handler,
        $keygen,
        $distributor,
        $temps,
        $response,
        $validateUploadAction,
    ): Storage {
        return new Storage(...$this->storageConstructorArgs(
            $repo,
            $handler,
            $keygen,
            $distributor,
            $temps,
            $response,
            $validateUploadAction,
        ));
    }

    private function storageConstructorArgs(
        $repo,
        $handler,
        $keygen,
        $distributor,
        $temps,
        $response,
        $validateUploadAction,
    ): array {
        $persistFileAction = new \Xpressengine\Storage\Actions\PersistFileAction(
            $repo,
            $handler,
            $keygen,
            $validateUploadAction,
        );

        return [
            $repo,
            $distributor,
            $validateUploadAction,
            new \Xpressengine\Storage\Actions\StoreUploadedFileAction(
                $persistFileAction,
            ),
            new \Xpressengine\Storage\Actions\WriteFileAction(
                $persistFileAction,
                $temps,
            ),
            new \Xpressengine\Storage\Actions\DownloadFileAction(
                $repo,
                $handler,
                $temps,
                $response,
            ),
            new \Xpressengine\Storage\Actions\DeleteFileAction(
                $repo,
                $handler,
            ),
            new \Xpressengine\Storage\Actions\FileAttachmentAction($repo),
        ];
    }
}

/**
 * Class StorageTestKeygen
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class StorageTestKeygen extends \Xpressengine\Keygen\Keygen
{
    public function generate(): string
    {
        return 'made-key';
    }
}
