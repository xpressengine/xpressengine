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
     * @return string
     */
    public function getSnapshot($content, $fromSecond = 10)
    {
        $videoFile = $this->temp->create($content);
        $snapshotPathname = $this->temp->getTempPathname();

        $video = $this->ffmpeg->open($videoFile->getPathname());
        $video->frame(TimeCode::fromSeconds($fromSecond))->save($snapshotPathname);

        $imageContent = file_get_contents($snapshotPathname);

        $videoFile->destroy();
        @unlink($snapshotPathname);

        return $imageContent;
    }
}
