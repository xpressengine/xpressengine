<?php

/**
 * Class ThumbnailerTest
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
use Intervention\Image\ImageManager;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xpressengine\Media\Commands\CropCommand;
use Xpressengine\Media\Commands\FitCommand;
use Xpressengine\Media\Commands\HeightenCommand;
use Xpressengine\Media\Commands\StretchCommand;
use Xpressengine\Media\Commands\WidenCommand;
use Xpressengine\Media\Coordinators\Dimension;
use Xpressengine\Media\Thumbnailer;

/**
 * Class ThumbnailerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThumbnailerTest extends TestCase
{
    public function test_generate_rejects_missing_command(): void
    {
        $instance = new Thumbnailer;

        try {
            $instance->generate();

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Media\Exceptions\PropertyNotSetException',
                $e,
            );
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_crop_accepts_image_paths_and_encoded_strings(): void
    {
        Thumbnailer::setManager(ImageManager::gd());

        $path = __DIR__.'/sample.png';
        $encoded = base64_encode(file_get_contents($path));

        foreach ([$path, $encoded, 'data:image/png;base64,'.$encoded] as $source) {
            $crop = new CropCommand;
            $crop->setDimension(new Dimension(24, 16));

            $output = (new Thumbnailer)
                ->setOrigin($source)
                ->addCommand($crop)
                ->generate();

            [$width, $height, $type] = getimagesizefromstring($output);
            self::assertSame([24, 16, IMAGETYPE_PNG], [$width, $height, $type]);
        }
    }

    // Isolate the static image manager without copying the entire suite's static state.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_generate(): void
    {
        Thumbnailer::setManager(ImageManager::gd());

        $source = file_get_contents(__DIR__.'/sample.png');
        $resize = new StretchCommand;
        $resize->setDimension(new Dimension(200, 100));

        foreach ([
            [
                new FitCommand,
                60,
                40,
            ],
            [
                new CropCommand,
                60,
                40,
            ],
            [
                new WidenCommand,
                60,
                30,
            ],
            [
                new HeightenCommand,
                80,
                40,
            ],
        ] as [$command, $width, $height]) {
            $command->setDimension(new Dimension(60, 40));

            $output = (new Thumbnailer)
                ->setOrigin($source)
                ->addCommand($resize)
                ->addCommand($command)
                ->generate();

            $info = getimagesizefromstring($output);

            $this->assertSame(
                [
                    $width,
                    $height,
                    'image/png',
                ],
                [
                    $info[0],
                    $info[1],
                    $info['mime'],
                ],
            );
        }
    }
}
