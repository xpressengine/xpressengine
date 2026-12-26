<?php

/**
 * Class Media
 *
 * @category    Media
 * @package     Xpressengine\Media\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Models;

use Xpressengine\Media\MimeTypeFilter;
use Xpressengine\Storage\Models\File;

/**
 * Class Media
 *
 * Relations
 * @property-read \Xpressengine\Media\Models\Meta\Meta|null $meta
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @phpstan-consistent-constructor
 */
abstract class Media extends File
{
    use MimeTypeFilter;

    public const string TYPE_IMAGE = 'image';

    public const string TYPE_VIDEO = 'video';

    public const string TYPE_AUDIO = 'audio';

    protected static $mimes = [];

    protected $visible = [
        'id',
        'user_id',
        'clientname',
        'mime',
        'size',
        'download_count',
        'url',
        'meta',
    ];

    protected $appends = [
        'url',
        'meta',
    ];

    protected bool $hasPresentationUrl = false;

    protected ?string $presentationUrl = null;

    public function __toString()
    {
        return $this->url();
    }

    public static function make(File $file)
    {
        $model = new static;

        foreach ($file->getAttributes() as $key => $value) {
            $model->{$key} = $value;
        }
        $model->exists = $file->exists;

        return $model;
    }

    public static function getMimes()
    {
        return static::$mimes;
    }

    public function meta()
    {
        $class = $this->getMetaModel();
        $instance = new $class;

        return $this->hasOne($class, $instance->getForeignKey());
    }

    abstract public function getMetaModel();

    abstract public function render(array $option = []);

    abstract public function getType();

    public function getUrlAttribute()
    {
        return $this->hasPresentationUrl ? $this->presentationUrl : $this->url();
    }

    public function setPresentationUrl(?string $url): static
    {
        $this->presentationUrl = $url;
        $this->hasPresentationUrl = true;

        return $this;
    }

    public function getMetaAttribute()
    {
        return $this->getRelationValue('meta');
    }
}
