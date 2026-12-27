<?php

/**
 * Class MediaManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Media;

use Exception;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Media\CommandFactory;
use Xpressengine\Media\Commands\AbstractCommand;
use Xpressengine\Media\Coordinators\Dimension;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;

/**
 * Class MediaManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaManagerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private $handler;

    public function setUp(): void
    {
        parent::setUp();

        $this->handler = m::mock('Xpressengine\Media\Handlers\AbstractHandler');
    }

    public function test_get_handler_rejects_unknown_type(): void
    {
        list($storage, $factory, $config) = $this->getMocks();

        $instance = new MediaManager($storage, $factory, $config);
        $this->beforeSetUp($instance);

        try {
            $instance->getHandler('unknown');

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Media\Exceptions\UnknownTypeException', $e);
        }
    }

    public function test_get_handler(): void
    {
        list($storage, $factory, $config) = $this->getMocks();

        $instance = new MediaManager($storage, $factory, $config);
        $this->beforeSetUp($instance);

        $handler = $instance->getHandler(Media::TYPE_IMAGE);

        $this->assertSame($this->handler, $handler);
    }

    public function test_rejects_unknown_file_types(): void
    {
        list($storage, $factory, $config) = $this->getMocks();

        /** @var MediaManager&MockInterface $instance */
        $instance = m::mock(
            MediaManager::class,
            [
                $storage,
                $factory,
                $config,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        $this->beforeSetUp($instance);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);

        $instance->shouldReceive('getFileType')
            ->once()
            ->with($mockFile)
            ->andReturnNull();

        try {
            $instance->getHandlerByFile($mockFile);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Media\Exceptions\UnknownTypeException', $e);
        }
    }

    public function test_get_handler_by_file(): void
    {
        list($storage, $factory, $config) = $this->getMocks();

        /** @var MediaManager&MockInterface $instance */
        $instance = m::mock(
            MediaManager::class,
            [
                $storage,
                $factory,
                $config,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        $this->beforeSetUp($instance);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);

        $instance->shouldReceive('getFileType')
            ->once()
            ->with($mockFile)
            ->andReturn(Media::TYPE_IMAGE);
        $instance->shouldReceive('getHandler')
            ->once()
            ->with(Media::TYPE_IMAGE);

        $instance->getHandlerByFile($mockFile);
    }

    public function test_get_file_type(): void
    {
        list($storage, $factory, $config) = $this->getMocks();

        $instance = new MediaManager($storage, $factory, $config);
        $this->beforeSetUp($instance);

        /** @var File&MockInterface $mockFile1 */
        $mockFile1 = m::mock(File::class);
        $mockFile1->shouldReceive('hasMacro')->andReturn(false);
        $mockFile1->shouldReceive('getAttribute')
            ->once()
            ->with('mime')
            ->andReturn('image/jpeg');

        $this->handler->shouldReceive('isAvailable')
            ->once()
            ->with('image/jpeg')
            ->andReturn(true);

        $this->assertEquals(Media::TYPE_IMAGE, $instance->getFileType($mockFile1));

        /** @var File&MockInterface $mockFile2 */
        $mockFile2 = m::mock(File::class);
        $mockFile2->shouldReceive('hasMacro')->andReturn(false);
        $mockFile2->shouldReceive('getAttribute')
            ->once()
            ->with('mime')
            ->andReturn('text/plain');

        $this->handler->shouldReceive('isAvailable')
            ->once()
            ->with('text/plain')
            ->andReturn(false);

        $this->assertNull($instance->getFileType($mockFile2));
    }

    public function test_make_media(): void
    {
        list($storage, $factory, $config) = $this->getMocks();

        /** @var MediaManager&MockInterface $instance */
        $instance = m::mock(
            MediaManager::class,
            [
                $storage,
                $factory,
                $config,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        $this->beforeSetUp($instance);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);

        $instance->shouldReceive('getHandlerByFile')
            ->once()
            ->with($mockFile)
            ->andReturn($this->handler);

        $this->handler->shouldReceive('make')
            ->once()
            ->with($mockFile);

        $instance->make($mockFile);
    }

    public function test_recognizes_media_files_by_mime_type(): void
    {
        list($storage, $factory, $config) = $this->getMocks();

        $instance = new MediaManager($storage, $factory, $config);
        $this->beforeSetUp($instance);

        /** @var File&MockInterface $mockFile1 */
        $mockFile1 = m::mock(File::class);
        $mockFile1->shouldReceive('hasMacro')->andReturn(false);
        $mockFile1->shouldReceive('getAttribute')
            ->once()
            ->with('mime')
            ->andReturn('image/jpeg');

        $this->handler->shouldReceive('isAvailable')
            ->once()
            ->with('image/jpeg')
            ->andReturn(true);

        $this->assertTrue($instance->is($mockFile1));

        /** @var File&MockInterface $mockFile2 */
        $mockFile2 = m::mock(File::class);
        $mockFile2->shouldReceive('hasMacro')->andReturn(false);
        $mockFile2->shouldReceive('getAttribute')
            ->once()
            ->with('mime')
            ->andReturn('text/plain');

        $this->handler->shouldReceive('isAvailable')
            ->once()
            ->with('text/plain')
            ->andReturn(false);

        $this->assertFalse($instance->is($mockFile2));
    }

    public function test_no_picture_yields_no_thumbnails(): void
    {
        list($storage, $factory, $config) = $this->getMocks();

        /** @var MediaManager&MockInterface $instance */
        $instance = m::mock(
            MediaManager::class,
            [
                $storage,
                $factory,
                $config,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        $this->beforeSetUp($instance);

        /** @var Media&MockInterface $mockMedia */
        $mockMedia = m::mock('Xpressengine\Media\Models\Media');

        $instance->shouldReceive('getHandlerByMedia')
            ->once()
            ->with($mockMedia)
            ->andReturn($this->handler);

        $this->handler->shouldReceive('getPicture')
            ->once()
            ->with($mockMedia)
            ->andReturnNull();

        $this->assertEquals([], $instance->createThumbnails($mockMedia));
    }

    public function test_create_thumbnails()
    {
        list($storage, $factory, $config) = $this->getMocks();

        /** @var MediaManager&MockInterface $instance */
        $instance = m::mock(
            MediaManager::class,
            [
                $storage,
                $factory,
                $config,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        $this->beforeSetUp($instance);

        $originId = 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx';

        /** @var Media&MockInterface $mockMedia */
        $mockMedia = m::mock('Xpressengine\Media\Models\Media');
        $mockMedia->shouldReceive('getOriginKey')->andReturn($originId);

        $instance->shouldReceive('getHandlerByMedia')
            ->once()
            ->with($mockMedia)
            ->andReturn($this->handler);

        /** @var Image&MockInterface $mockImage */
        $mockImage = m::mock('Xpressengine\Media\Models\Image');

        $this->handler->shouldReceive('getPicture')
            ->once()
            ->with($mockMedia)
            ->andReturn($mockImage);

        /** @var AbstractCommand&MockInterface $mockCommand */
        $mockCommand = m::mock('Xpressengine\Media\Commands\AbstractCommand');

        $mockCommand->shouldReceive('setDimension')
            ->once()
            ->with(m::on(function ($object) {
                return $object instanceof Dimension && $object->getWidth() == 200 && $object->getHeight() == 200;
            }));

        $mockCommand->shouldReceive('setDimension')
            ->once()
            ->with(m::on(function ($object) {
                return $object instanceof Dimension && $object->getWidth() == 400 && $object->getHeight() == 400;
            }));

        $factory->shouldReceive('make')
            ->twice()
            ->with('fit')
            ->andReturn($mockCommand);

        $instance->shouldReceive('getHandler')
            ->twice()
            ->with(Media::TYPE_IMAGE)
            ->andReturn($this->handler);

        $this->handler->shouldReceive('createThumbnails')
            ->once()
            ->with(
                $mockImage,
                $mockCommand,
                'S',
                'local',
                'path',
                $originId,
                [],
            )
            ->andReturn($mockImage);
        $this->handler->shouldReceive('createThumbnails')
            ->once()
            ->with(
                $mockImage,
                $mockCommand,
                'M',
                'local',
                'path',
                $originId,
                [],
            )
            ->andReturn($mockImage);

        $instance->createThumbnails($mockMedia);
    }

    private function beforeSetUp(MediaManager $manager)
    {
        $manager->extend(Media::TYPE_IMAGE, $this->handler);
    }

    /**
     * @return array{
     *     0: Storage&MockInterface,
     *     1: CommandFactory&MockInterface,
     *     2: array{
     *         disk: string,
     *         path: string,
     *         type: string,
     *         dimensions: array<string, array{
     *             width: int,
     *             height: int
     *         }>
     *     }
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Storage\Storage'),
            m::mock('Xpressengine\Media\CommandFactory'),
            [
                'disk' => 'local',
                'path' => 'path',
                'type' => 'fit',
                'dimensions' => [
                    'S' => [
                        'width' => 200,
                        'height' => 200,
                    ],
                    'M' => [
                        'width' => 400,
                        'height' => 400,
                    ],
                ],
            ],
        ];
    }
}
