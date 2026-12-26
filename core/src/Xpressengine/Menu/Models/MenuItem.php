<?php

/**
 * Class MenuItem
 *
 * @category    Menu
 * @package     Xpressengine\Menu\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Menu\Models;

use App\Facades\XeSite;
use Closure;
use ReflectionClass;
use Xpressengine\Category\Models\CategoryItem;
use Xpressengine\Media\Models\Image;
use Xpressengine\Routing\InstanceRoute;

/**
 * Class MenuItem
 *
 * Columns
 * @property string $id
 * @property string $menu_id
 * @property string|null $parent_id
 * @property string $title
 * @property string $url
 * @property string|null $url_path
 * @property array $url_queries
 * @property string|null $description
 * @property string $target Defaults to '_self' via the accessor.
 * @property string $type
 * @property string|null $menu_image_id
 * @property string|null $basic_image_id
 * @property string|null $hover_image_id
 * @property string|null $selected_image_id
 * @property string|null $m_basic_image_id
 * @property string|null $m_hover_image_id
 * @property string|null $m_selected_image_id
 * @property int $ordering
 * @property int $activated
 * @property string $options
 * @property string|null $site_key
 *
 * Accessors
 * @property-read string $link
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\Menu\Models\MenuItem> $children
 * @property-read bool $selected
 *
 * Relations
 * @property-read \Xpressengine\Media\Models\Image|null $basicImage
 * @property-read \Xpressengine\Media\Models\Image|null $hoverImage
 * @property-read \Xpressengine\Media\Models\Image|null $selectedImage
 * @property-read \Xpressengine\Media\Models\Image|null $menuImage
 * @property-read \Xpressengine\Media\Models\Image|null $mBasicImage
 * @property-read \Xpressengine\Media\Models\Image|null $mHoverImage
 * @property-read \Xpressengine\Media\Models\Image|null $mSelectedImage
 * @property-read \Xpressengine\Menu\Models\Menu|null $menu
 * @property-read \Xpressengine\Routing\InstanceRoute|null $route
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MenuItem extends CategoryItem
{
    protected array $translatable = ['title', 'description'];

    protected static $linkResolver = null;

    protected $table = 'menu_item';

    protected $closureTable = 'menu_closure';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'menu_id', 'parent_id', 'title', 'url', 'description', 'target', 'type', 'ordering', 'activated',
        'menu_image_id', 'basic_image_id', 'hover_image_id', 'selected_image_id',
        'm_basic_image_id', 'm_hover_image_id', 'm_selected_image_id', 'site_key',
    ];

    protected $selected = false;

    protected static $aggregator = Menu::class;

    public function menu()
    {
        return $this->aggregator();
    }

    public function route()
    {
        return $this->hasOne(InstanceRoute::class, 'instance_id');
    }

    public function basicImage()
    {
        return $this->belongsTo(Image::class, 'basic_image_id');
    }

    public function hoverImage()
    {
        return $this->belongsTo(Image::class, 'hover_image_id');
    }

    public function selectedImage()
    {
        return $this->belongsTo(Image::class, 'selected_image_id');
    }

    public function menuImage()
    {
        return $this->belongsTo(Image::class, 'menu_image_id');
    }

    public function getHoverImage()
    {
        if (! $this->getAttribute('hover_image_id')) {
            return $this->getRelationValue('basicImage');
        }

        return $this->getRelationValue('hoverImage');
    }

    public function getSelectedImage()
    {
        if (! $this->getAttribute('selected_image_id')) {
            return $this->getHoverImage();
        }

        return $this->getRelationValue('selectedImage');
    }

    public function mBasicImage()
    {
        return $this->belongsTo(Image::class, 'm_basic_image_id');
    }

    public function mHoverImage()
    {
        return $this->belongsTo(Image::class, 'm_hover_image_id');
    }

    public function mSelectedImage()
    {
        return $this->belongsTo(Image::class, 'm_selected_image_id');
    }

    public function getMBasicImage()
    {
        if (! $this->getAttribute('m_basic_image_id')) {
            return $this->getRelationValue('basicImage');
        }

        return $this->getRelationValue('mBasicImage');
    }

    public function getMHoverImage()
    {
        if (! $this->getAttribute('m_hover_image_id')) {
            return $this->getMBasicImage();
        }

        return $this->getRelationValue('mHoverImage');
    }

    public function getMSelectedImage()
    {
        if (! $this->getAttribute('m_selected_image_id')) {
            return $this->getMHoverImage();
        }

        return $this->getRelationValue('mSelectedImage');
    }

    public function getChildren()
    {
        $rfc = new ReflectionClass($this);
        $method = $rfc->getParentClass()->getParentClass()->getMethod('getChildren');

        return $method->invoke($this);
    }

    public function getAggregatorKeyName()
    {
        return 'menu_id';
    }

    public function setSelected($bool = true)
    {
        $this->selected = $bool;
        /** @var self|null $parent */
        $parent = $this->parent;
        $parent?->setSelected($bool);
    }

    public function isSelected()
    {
        return $this->selected === true;
    }

    public function toArray()
    {
        return array_merge(parent::toArray(), ['items' => $this->getChildren()]);
    }

    public static function setLinkResolver(Closure $callback)
    {
        static::$linkResolver = $callback;
    }

    public function getLinkAttribute()
    {
        $callback = static::$linkResolver;

        return $callback($this);
    }

    public function getChildrenAttribute()
    {
        return $this->getChildren();
    }

    public function getTargetAttribute()
    {
        return $this->getAttributeFromArray('target') ?: '_self';
    }

    public function getSelectedAttribute()
    {
        return $this->isSelected();
    }

    public static function boot()
    {
        parent::boot();
        self::creating(function ($model) {
            if (! isset($model->site_key)) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        });
        self::updating(function ($model) {
            if (! isset($model->site_key)) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        });
        self::saving(function ($model) {
            if (! isset($model->site_key)) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        });
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), ['activated' => 'integer']);
    }
}
