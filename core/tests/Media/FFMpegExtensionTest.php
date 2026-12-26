<?php

namespace Xpressengine\Tests\Media;

use FFMpeg\FFMpeg;
use FFMpeg\Media\Audio;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Xpressengine\Media\Extensions\FFMpegExtension;
use Xpressengine\Storage\Actions\CreateTempFileAction;
use Xpressengine\Storage\Factories\TempFileFactory;

final class FFMpegExtensionTest extends TestCase
{
    public function test_audio_only_input_has_no_snapshot_and_releases_the_temporary_file(): void
    {
        $factory = new TempFileFactory(new CreateTempFileAction(new Filesystem));
        $ffmpeg = $this->createStub(FFMpeg::class);
        $input = null;
        $ffmpeg->method('open')->willReturnCallback(function (string $path) use (&$input): Audio {
            $input = $path;
            self::assertSame('audio', file_get_contents($path));

            return $this->createStub(Audio::class);
        });

        self::assertNull((new FFMpegExtension($ffmpeg, $factory))->getSnapshot('audio'));
        self::assertFileDoesNotExist($input);
    }
}
