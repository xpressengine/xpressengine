<?php

/**
 * Class Audio
 *
 * @category    Media
 * @package     Xpressengine\Media\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Models;

use Xpressengine\Media\Models\Meta\AudioMeta;

/**
 * Class Audio
 *
 * audio 객체
 *
 * Columns
 * @property array $audio
 * @property int $playtime
 * @property int $bitrate
 *
 * Relations
 * @property-read \Xpressengine\Media\Models\Meta\AudioMeta|null $meta
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Audio extends Media
{
    /**
     * Available mime type
     *
     * @var array
     */
    protected static $mimes = [
        'audio/mpeg',
        'audio/ogg',
        'audio/wav',
    ];

    /**
     * Returns meta data model for current model
     *
     * @return string
     */
    public function getMetaModel()
    {
        return AudioMeta::class;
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
        return '<audio controls src="'.$this->url().'">'.
            'Your user agent does not support the HTML5 Audio element.'.
            '</audio>';
    }

    /**
     * Returns media type
     *
     * @return string
     */
    public function getType()
    {
        return Media::TYPE_AUDIO;
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), ['audio' => 'array']);
    }
}
