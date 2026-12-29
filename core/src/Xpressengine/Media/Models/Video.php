<?php

/**
 * Class Video
 *
 * @category    Media
 * @package     Xpressengine\Media\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Models;

use Xpressengine\Media\Models\Meta\VideoMeta;

/**
 * Class Video
 *
 * video 객체
 *
 * Columns
 * @property array $audio
 * @property array $video
 * @property int $playtime
 * @property int $bitrate
 *
 * Relations
 * @property-read \Xpressengine\Media\Models\Meta\VideoMeta|null $meta
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Video extends Media
{
    /**
     * Available mime type
     *
     * @var array
     */
    protected static $mimes = [
        'video/mp4',
        'application/x-mpegURL',
        'video/MP2T',
        'video/3gpp',
        'video/quicktime',
        'video/x-msvideo',
        'video/x-ms-wmv',
        'video/ogg',
        'video/webm',
    ];

    /**
     * Returns meta data model for current model
     *
     * @return string
     */
    public function getMetaModel()
    {
        return VideoMeta::class;
    }

    /**
     * Rendered media
     *
     * @param array $option rendering option
     *
     * @return string
     */
    public function render(array $option = [])
    {
        return '<div class="embed-responsive embed-responsive-16by9">'.
        '<iframe class="embed-responsive-item" src="'.$this->url().'"></iframe>'.
        '</div>';
    }

    /**
     * Returns media type
     *
     * @return string
     */
    public function getType()
    {
        return Media::TYPE_VIDEO;
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'audio' => 'array',
            'video' => 'array',
        ]);
    }
}
