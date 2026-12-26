<?php

/**
 * Class AudioHandlerTest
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
use Xpressengine\Media\Handlers\AudioHandler;
use Xpressengine\Media\Models\Audio;
use Xpressengine\Media\Repositories\AudioRepository;
use Xpressengine\Storage\Actions\CreateTempFileAction;
use Xpressengine\Storage\Factories\TempFileFactory;
use Xpressengine\Storage\Models\File;

/**
 * Class AudioHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AudioHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_make_rejects_unsupported_file(): void
    {
        list($repo, $reader, $temp) = $this->getMocks();

        /** @var AudioHandler&MockInterface $instance */
        $instance = m::mock(
            AudioHandler::class,
            [
                $repo,
                $reader,
                $temp,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('mime')
            ->andReturn('image/jpeg');

        $instance->shouldReceive('isAvailable')
            ->once()
            ->with('image/jpeg')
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

    public function test_make_audio(): void
    {
        list($repo, $reader, $temp) = $this->getMocks();

        /** @var AudioHandler&MockInterface $instance */
        $instance = m::mock(
            AudioHandler::class,
            [
                $repo,
                $reader,
                $temp,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()
            ->makePartial();

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock(File::class);
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->with('mime')
            ->andReturn('audio/wav');

        /** @var stdClass&MockInterface $mockRelate */
        $mockRelate = m::mock('stdClass');
        $mockRelate->shouldReceive('create')
            ->once()
            ->with([
                'audio' => [
                    'streams' => 'some val',
                    'another' => 'another val',
                ],
                'playtime' => 100,
                'bitrate' => 12_345,
            ])
            ->andReturnSelf();

        /** @var Audio&MockInterface $mockAudio */
        $mockAudio = m::mock('Xpressengine\Media\Models\Audio');
        $mockAudio->shouldReceive('hasMacro')->andReturn(false);
        $mockAudio->shouldReceive('getAttribute')
            ->with('meta')
            ->andReturnNull();
        $mockAudio->shouldReceive('meta')->andReturn($mockRelate);
        $mockAudio->shouldReceive('setRelation')
            ->once()
            ->with('meta', $mockRelate)
            ->andReturnSelf();

        $instance->shouldReceive('isAvailable')
            ->once()
            ->andReturn(true);
        $instance->shouldReceive('makeModel')
            ->once()
            ->with($mockFile)
            ->andReturn($mockAudio);

        $instance->shouldReceive('extractInformation')
            ->once()
            ->with($mockAudio)
            ->andReturn([
                [
                    'streams' => 'some val',
                    'another' => 'another val',
                ],
                100,
                12_345,
            ]);

        $audio = $instance->make($mockFile);

        $this->assertInstanceOf('Xpressengine\Media\Models\Audio', $audio);
    }

    public function test_extract_information(): void
    {
        list($repo, $reader, $temp) = $this->getMocks();

        $instance = new AudioHandler($repo, $reader, $temp);

        /** @var Audio&MockInterface $mockAudio */
        $mockAudio = m::mock('Xpressengine\Media\Models\Audio');
        $mockAudio->shouldReceive('getContent')->andReturn('content');

        $reader->shouldReceive('analyze')
            ->once()
            ->with(m::on(
                static fn (string $path): bool => file_get_contents($path) === 'content',
            ))
            ->andReturn([
                'audio' => [
                    'streams' => 'some val',
                    'another' => 'another val',
                ],
                'playtime_seconds' => 100,
                'bitrate' => 12_345,
            ]);

        $info = $this->invokeMethod($instance, 'extractInformation', [$mockAudio]);

        $this->assertEquals(['another' => 'another val'], $info[0]);
        $this->assertEquals(100, $info[1]);
        $this->assertEquals(12_345, $info[2]);
    }

    private function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);

        return $method->invokeArgs($object, $parameters);
    }

    /**
     * @return array{
     *     0: AudioRepository&MockInterface,
     *     1: getID3&MockInterface,
     *     2: TempFileFactory
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Media\Repositories\AudioRepository'),
            m::mock('getID3'),
            new TempFileFactory(new CreateTempFileAction(new Filesystem())),
        ];
    }
}
