<?php

/**
 * Class FFMpegExtension
 *
 * @category    Media
 * @package     Xpressengine\Media\Extensions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Extensions;

use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFMpeg;
use FFMpeg\Media\Video;
use Xpressengine\Storage\Factories\TempFileFactory;

/**
 * Class FFMpegExtension
 *
 * FFMpeg extension 기능을 이용
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FFMpegExtension implements ExtensionInterface
{
    /**
     * FFMpeg instance
     *
     * @var FFMpeg
     */
    protected $ffmpeg;

    /**
     * TempFileFactory instance
     *
     * @var TempFileFactory
     */
    protected $temp;

    /**
     * Constructor
     *
     * @param FFMpeg $ffmpeg FFMpeg instance
     * @param TempFileFactory $temp TempFileFactory instance
     */
    public function __construct(FFMpeg $ffmpeg, TempFileFactory $temp)
    {
        $this->ffmpeg = $ffmpeg;
        $this->temp = $temp;
    }

    /**
     * 영상에서 snapshot 추출
     *
     * @param string $content media content
     * @param int $fromSecond 영상에서의 시간(초 단위)
     *
     * @return string|null
     */
    public function getSnapshot($content, $fromSecond = 10)
    {
        $videoFile = $this->temp->create($content);

        try {
            $video = $this->ffmpeg->open($videoFile->getPathname());

            if (! $video instanceof Video) {
                return null;
            }

            $snapshotPathname = $this->temp->getTempPathname();
            $video->frame(TimeCode::fromSeconds($fromSecond))->save($snapshotPathname);
            $imageContent = file_get_contents($snapshotPathname);

            return $imageContent === false ? null : $imageContent;
        } finally {
            $videoFile->destroy();

            if (isset($snapshotPathname)) {
                @unlink($snapshotPathname);
            }
        }
    }
}
