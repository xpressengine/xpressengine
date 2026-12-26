<?php

/**
 * Class ImageHandlerTest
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
use ReflectionMethod;
use stdClass;
use Xpressengine\Media\Commands\CommandInterface;
use Xpressengine\Media\Coordinators\Dimension;
use Xpressengine\Media\Handlers\ImageHandler;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Repositories\ImageRepository;
use Xpressengine\Media\Thumbnailer;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;

/**
 * Class ImageHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ImageHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_picture_rejects_non_image(): void
    {
        list($repo, $storage) = $this->getMocks();

        $instance = new ImageHandler($repo, $storage);

        /** @var Media&MockInterface $mockMedia */
        $mockMedia = m::mock('Xpressengine\Media\Models\Media');

        try {
            $instance->getPicture($mockMedia);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Media\Exceptions\WrongInstanceException',
                $e,
            );
        }
    }

    public function test_get_picture(): void
    {
        list($repo, $storage) = $this->getMocks();

        $instance = new ImageHandler($repo, $storage);

        /** @var Image&MockInterface $mockImage */
        $mockImage = m::mock('Xpressengine\Media\Models\Image');
        $mockImage->shouldReceive('getContent')->andReturn('content');

        $this->assertEquals('content', $instance->getPicture($mockImage));
    }

    public function test_create_thumbnails()
    {
        list($repo, $storage) = $this->getMocks();

        /** @var ImageHandler&MockInterface $instance */
        $instance = m::mock(
            ImageHandler::class,
            [
                $repo,
                $storage,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        $imageContent = 'some image content';

        /** @var CommandInterface&MockInterface $mockCommand */
        $mockCommand = m::mock('Xpressengine\Media\Commands\CommandInterface');
        $mockCommand->shouldReceive('getName')->andReturn('letter');

        /** @var Dimension&MockInterface $mockDimension */
        $mockDimension = m::mock('Xpressengine\Media\Coordinators\Dimension');
        $mockDimension->shouldReceive('getWidth')->andReturn(100);
        $mockDimension->shouldReceive('getHeight')->andReturn(100);
        $mockCommand->shouldReceive('getDimension')
            ->andReturn($mockDimension);

        /** @var Thumbnailer&MockInterface $thumbnailer */
        $thumbnailer = m::mock('Xpressengine\Media\Thumbnailer');
        $instance->shouldReceive('makeThumbnailer')
            ->andReturn($thumbnailer);

        $thumbnailer->shouldReceive('setOrigin')
            ->once()
            ->with($imageContent)
            ->andReturnSelf();
        $thumbnailer->shouldReceive('addCommand')
            ->once()
            ->with($mockCommand)
            ->andReturnSelf();
        $thumbnailer->shouldReceive('generate')
            ->once()
            ->andReturn('content string');

        /** @var File&MockInterface $mockThumbFile */
        $mockThumbFile = m::mock(File::class);

        $storage->shouldReceive('create')
            ->once()
            ->with(
                'content string',
                '',
                m::on(function () {
                    return true;
                }),
                null,
                null,
                null,
                [],
            )
            ->andReturn($mockThumbFile);

        /** @var Image&MockInterface $mockThumbImg */
        $mockThumbImg = m::mock('Xpressengine\Media\Models\Image');

        $instance->shouldReceive('makeModel')
            ->once()
            ->with($mockThumbFile)
            ->andReturn($mockThumbImg);

        $instance->shouldReceive('setMetaData')
            ->once()
            ->with(
                $mockThumbImg,
                [
                    'type' => 'letter',
                    'code' => null,
                ],
            );

        $instance->createThumbnails($imageContent, $mockCommand);
    }

    public function test_make_rejects_unsupported_file(): void
    {
        list($repo, $storage) = $this->getMocks();

        /** @var ImageHandler&MockInterface $instance */
        $instance = m::mock(
            ImageHandler::class,
            [
                $repo,
                $storage,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('mime')
            ->once()
            ->andReturn('text/plain');

        $instance->shouldReceive('isAvailable')
            ->once()
            ->with('text/plain')
            ->andReturn(false);

        try {
            $instance->make($mockFile);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Media\Exceptions\NotAvailableException',
                $e,
            );
        }
    }

    public function test_make_image(): void
    {
        list($repo, $storage) = $this->getMocks();

        /** @var ImageHandler&MockInterface $instance */
        $instance = m::mock(
            ImageHandler::class,
            [
                $repo,
                $storage,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->once()
            ->with('mime')
            ->andReturn('image/jpeg');

        $instance->shouldReceive('isAvailable')
            ->with('image/jpeg')
            ->andReturn(true);

        /** @var Image&MockInterface $mockImage */
        $mockImage = m::mock('Xpressengine\Media\Models\Image');

        $instance->shouldReceive('makeModel')
            ->with($mockFile)
            ->andReturn($mockImage);
        $instance->shouldReceive('setMetaData')->with($mockImage);

        $instance->make($mockFile);
    }

    public function test_set_meta_data(): void
    {
        list($repo, $storage) = $this->getMocks();

        /** @var ImageHandler&MockInterface $instance */
        $instance = m::mock(
            ImageHandler::class,
            [
                $repo,
                $storage,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        /** @var Image&MockInterface $mockImage */
        $mockImage = m::mock('Xpressengine\Media\Models\Image');

        /** @var stdClass&MockInterface $mockMeta */
        $mockMeta = m::mock('stdClass');
        $mockMeta->shouldReceive('create')
            ->once()
            ->with([
                'width' => 200,
                'height' => 300,
                'type' => 'test',
            ])
            ->andReturnSelf();

        $mockImage->shouldReceive('hasMacro')->andReturn(false);
        $mockImage->shouldReceive('getAttribute')
            ->with('meta')
            ->andReturnNull();
        $mockImage->shouldReceive('meta')->andReturn($mockMeta);
        $mockImage->shouldReceive('setRelation')
            ->once()
            ->with('meta', $mockMeta)
            ->andReturnSelf();

        $instance->shouldReceive('extractDimension')
            ->once()
            ->with($mockImage)
            ->andReturn([
                200,
                300,
            ]);

        $this->invokeMethod(
            $instance,
            'setMetaData',
            [
                $mockImage,
                [
                    'type' => 'test',
                ],
            ],
        );
    }

    private function invokeMethod($object, $method, $arguments)
    {
        $rfm = new ReflectionMethod($object, $method);

        return $rfm->invokeArgs($object, $arguments);
    }

    /**
     * @return array{
     *     0: ImageRepository&MockInterface,
     *     1: Storage&MockInterface
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Media\Repositories\ImageRepository'),
            m::mock('Xpressengine\Storage\Storage'),
        ];
    }
}
