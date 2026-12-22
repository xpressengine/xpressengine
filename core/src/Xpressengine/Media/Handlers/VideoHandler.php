<?php

/**
 * Class VideoHandler
 *
 * @category    Media
 * @package     Xpressengine\Media\Handlers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Handlers;

use getID3;
use Xpressengine\Media\Exceptions\NotAvailableException;
use Xpressengine\Media\Exceptions\WrongInstanceException;
use Xpressengine\Media\Extensions\ExtensionInterface;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Models\Video;
use Xpressengine\Media\Repositories\VideoRepository;
use Xpressengine\Storage\Factories\TempFileFactory;
use Xpressengine\Storage\Models\File;

/**
 * Class VideoHandler
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class VideoHandler extends AbstractHandler
{
    /**
     * Media reader instance
     *
     * @var getID3
     */
    protected $reader;

    /**
     * TempFileFactory instance
     *
     * @var TempFileFactory
     */
    protected $temp;

    /**
     * Extension instance
     *
     * @var ExtensionInterface
     */
    protected $extension;

    /**
     * The time second for snapshot
     *
     * @var int
     */
    protected $fromSecond;

    /**
     * Constructor
     *
     * @param VideoRepository $repo VideoRepository instance
     * @param getID3 $reader Media reader instance
     * @param TempFileFactory $temp TempFileFactory instance
     * @param ExtensionInterface $extension Extension instance
     * @param int $fromSecond time second for snapshot
     */
    public function __construct(
        VideoRepository $repo,
        getID3 $reader,
        TempFileFactory $temp,
        ExtensionInterface $extension,
        $fromSecond = 10,
    ) {
        parent::__construct($repo);

        $this->reader = $reader;
        $this->temp = $temp;
        $this->extension = $extension;
        $this->fromSecond = $fromSecond;
    }

    /**
     * 미디어에서 사진 추출
     *
     * @param Media $media media instance
     * @return null|string 이미지 content
     * @throws WrongInstanceException
     */
    public function getPicture(Media $media)
    {
        if (! $media instanceof Video) {
            throw new WrongInstanceException;
        }

        $snapshot = $this->extension->getSnapshot($media->getContent(), $this->fromSecond);

        return $snapshot;
    }

    /**
     * media 객체로 반환
     *
     * @param File $file file instance
     * @return Media
     * @throws NotAvailableException
     */
    public function make(File $file)
    {
        if ($this->isAvailable($file->mime) !== true) {
            throw new NotAvailableException;
        }

        $video = $this->makeModel($file);

        if (! $video->meta) {
            list($audioData, $videoData, $playtime, $bitrate) = $this->extractInformation($video);

            $meta = $video->meta()->create([
                'audio' => $audioData,
                'video' => $videoData,
                'playtime' => $playtime,
                'bitrate' => $bitrate,
            ]);

            $video->setRelation('meta', $meta);
        }

        return $video;
    }

    /**
     * Extract file meta data
     *
     * @param Video $video video file instance
     * @return array
     */
    protected function extractInformation(Video $video)
    {
        $temporaryVideoFile = $this->temp->create($video->getContent());

        $analysisResult = $this->reader->analyze($temporaryVideoFile->getPathname());

        $temporaryVideoFile->destroy();

        if (! array_key_exists('video', $analysisResult)) {
            $analysisResult['video'] = [];
        }

        if (! array_key_exists('audio', $analysisResult)) {
            $analysisResult['audio'] = [];
        }

        if (isset($analysisResult['audio']['streams'])) {
            unset($analysisResult['audio']['streams']);
        }

        if (isset($analysisResult['playtime_seconds']) == false) {
            $analysisResult['playtime_seconds'] = 60;
        }

        if (isset($analysisResult['bitrate']) == false) {
            $analysisResult['bitrate'] = 128_000;
        }

        return [
            $analysisResult['audio'],
            $analysisResult['video'],
            $analysisResult['playtime_seconds'],
            $analysisResult['bitrate'],
        ];
    }

    /**
     * Set a extension
     *
     * @param ExtensionInterface $extension extension instance
     * @return void
     */
    public function setExtension(ExtensionInterface $extension)
    {
        $this->extension = $extension;
    }
}
