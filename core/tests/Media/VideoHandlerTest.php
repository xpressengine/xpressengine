<?php

/**
 * Class VideoHandlerTest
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
use getID3;
use Illuminate\Filesystem\Filesystem;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;
use Xpressengine\Media\Extensions\ExtensionInterface;
use Xpressengine\Media\Handlers\VideoHandler;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Video;
use Xpressengine\Media\Repositories\VideoRepository;
use Xpressengine\Storage\Actions\CreateTempFileAction;
use Xpressengine\Storage\Factories\TempFileFactory;
use Xpressengine\Storage\Models\File;

/**
 * Class VideoHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class VideoHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_picture_rejects_non_video(): void
    {
        list($repo, $reader, $temp, $extension, $fromSecond) = $this->getMocks();

        $instance = new VideoHandler($repo, $reader, $temp, $extension, $fromSecond);

        /** @var Image&MockInterface $mockImage */
        $mockImage = m::mock('Xpressengine\Media\Models\Image');

        try {
            $instance->getPicture($mockImage);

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
        list($repo, $reader, $temp, $extension, $fromSecond) = $this->getMocks();

        $instance = new VideoHandler($repo, $reader, $temp, $extension, $fromSecond);

        /** @var Video&MockInterface $mockVideo */
        $mockVideo = m::mock('Xpressengine\Media\Models\Video');
        $mockVideo->shouldReceive('getContent')->andReturn('content');

        $extension->shouldReceive('getSnapshot')
            ->once()
            ->with('content', $fromSecond)
            ->andReturn('snapshot content');

        $instance->getPicture($mockVideo);
    }

    public function test_make_rejects_unsupported_file(): void
    {
        list($repo, $reader, $temp, $extension, $fromSecond) = $this->getMocks();

        /** @var VideoHandler&MockInterface $instance */
        $instance = m::mock(
            VideoHandler::class,
            [
                $repo,
                $reader,
                $temp,
                $extension,
                $fromSecond,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('mime')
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

    public function test_make_video(): void
    {
        list($repo, $reader, $temp, $extension, $fromSecond) = $this->getMocks();

        /** @var VideoHandler&MockInterface $instance */
        $instance = m::mock(
            VideoHandler::class,
            [
                $repo,
                $reader,
                $temp,
                $extension,
                $fromSecond,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('mime')
            ->andReturn('video/mp4');

        /** @var stdClass&MockInterface $mockRelate */
        $mockRelate = m::mock('stdClass');
        $mockRelate->shouldReceive('create')
            ->once()
            ->with([
                'audio' => [
                    'streams' => true,
                ],
                'video' => [
                    'var1' => 'val1',
                    'var2' => 'val2',
                ],
                'playtime' => 30,
                'bitrate' => 123_456,
            ])
            ->andReturnSelf();

        /** @var Video&MockInterface $mockVideo */
        $mockVideo = m::mock('Xpressengine\Media\Models\Video');
        $mockVideo->shouldReceive('hasMacro')->andReturn(false);
        $mockVideo->shouldReceive('getAttribute')
            ->with('meta')
            ->andReturnNull();
        $mockVideo->shouldReceive('meta')->andReturn($mockRelate);
        $mockVideo->shouldReceive('setRelation')
            ->once()
            ->with('meta', $mockRelate)
            ->andReturnSelf();

        $instance->shouldReceive('isAvailable')
            ->once()
            ->with('video/mp4')
            ->andReturn(true);
        $instance->shouldReceive('makeModel')
            ->once()
            ->with($mockFile)
            ->andReturn($mockVideo);

        $instance->shouldReceive('extractInformation')
            ->once()
            ->with($mockVideo)
            ->andReturn([
                [
                    'streams' => true,
                ],
                [
                    'var1' => 'val1',
                    'var2' => 'val2',
                ],
                30,
                123_456,
            ]);

        $video = $instance->make($mockFile);

        $this->assertInstanceOf('Xpressengine\Media\Models\Video', $video);
    }

    public function test_extract_information(): void
    {
        list($repo, $reader, $temp, $extension, $fromSecond) = $this->getMocks();

        $instance = new VideoHandler($repo, $reader, $temp, $extension, $fromSecond);

        /** @var Video&MockInterface $mockVideo */
        $mockVideo = m::mock('Xpressengine\Media\Models\Video');
        $mockVideo->shouldReceive('getContent')->andReturn('content');

        $reader->shouldReceive('analyze')
            ->once()
            ->with(m::on(
                static fn (string $path): bool => file_get_contents($path) === 'content',
            ))
            ->andReturn([
                'audio' => [
                    'streams' => true,
                ],
                'video' => [
                    'var1' => 'val1',
                    'var2' => 'val2',
                ],
                'playtime_seconds' => 30,
                'bitrate' => 123_456,
            ]);

        $info = $this->invokeMethod($instance, 'extractInformation', [$mockVideo]);

        $this->assertFalse(isset($info[0]['streams']));

        $this->assertEquals(
            [
                'var1' => 'val1',
                'var2' => 'val2',
            ],
            $info[1],
        );

        $this->assertEquals(30, $info[2]);
        $this->assertEquals(123_456, $info[3]);
    }

    /**
     * @return array{
     *     0: VideoRepository&MockInterface,
     *     1: getID3&MockInterface,
     *     2: TempFileFactory,
     *     3: ExtensionInterface&MockInterface,
     *     4: int
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Media\Repositories\VideoRepository'),
            m::mock('getID3'),
            new TempFileFactory(new CreateTempFileAction(new Filesystem())),
            m::mock('Xpressengine\Media\Extensions\ExtensionInterface'),
            10,
        ];
    }

    private function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);

        return $method->invokeArgs($object, $parameters);
    }
}
