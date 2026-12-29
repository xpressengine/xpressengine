<?php

/**
 * Class AudioHandler
 *
 * @category    Media
 * @package     Xpressengine\Media\Handlers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Handlers;

use getID3;
use Xpressengine\Media\Exceptions\NotAvailableException;
use Xpressengine\Media\Models\Audio;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Repositories\AudioRepository;
use Xpressengine\Storage\Factories\TempFileFactory;
use Xpressengine\Storage\Models\File;

/**
 * Class AudioHandler
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @extends AbstractHandler<Audio>
 */
class AudioHandler extends AbstractHandler
{
    /**
     * Media reader instance
     *
     * @var getID3
     */
    protected $reader;

    /**
     * TempFileFactory instance
     *playtime_seconds
     * @var TempFileFactory
     */
    protected $temp;

    /**
     * Constructor
     *
     * @param AudioRepository $repo AudioRepository instance
     * @param getID3 $reader Media reader instance
     * @param TempFileFactory $temp TempFileFactory instance
     */
    public function __construct(AudioRepository $repo, getID3 $reader, TempFileFactory $temp)
    {
        parent::__construct($repo);

        $this->reader = $reader;
        $this->temp = $temp;
    }

    /**
     * 미디어에서 사진 추출
     *
     * @param Media $media audio instance
     *
     * @return null
     */
    public function getPicture(Media $media)
    {
        return null;
    }

    /**
     * media 객체로 반환
     *
     * @param File $file file instance
     *
     * @return Audio
     *
     * @throws NotAvailableException
     */
    public function make(File $file)
    {
        if ($this->isAvailable($file->mime) !== true) {
            throw new NotAvailableException;
        }

        $audio = $this->makeModel($file);

        if (! $audio->meta) {
            list($audioData, $playtime, $bitrate) = $this->extractInformation($audio);

            $meta = $audio->meta()->create([
                'audio' => $audioData,
                'playtime' => $playtime,
                'bitrate' => $bitrate,
            ]);

            $audio->setRelation('meta', $meta);
        }

        return $audio;
    }

    /**
     * Extract file meta data
     *
     * @param Audio $audio audio file instance
     *
     * @return array
     */
    protected function extractInformation(Audio $audio)
    {
        $temporaryAudioFile = $this->temp->create($audio->getContent());

        $analysisResult = $this->reader->analyze($temporaryAudioFile->getPathname());

        $temporaryAudioFile->destroy();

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
            $analysisResult['playtime_seconds'],
            $analysisResult['bitrate'],
        ];
    }
}
