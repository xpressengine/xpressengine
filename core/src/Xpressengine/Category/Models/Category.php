<?php

/**
 * Class Category
 *
 * @category    Category
 * @package     Xpressengine\Category\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Category\Models;

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Collection;
use Xpressengine\Support\Tree\Aggregator;

/**
 * Class Category
 *
 * Columns
 * @property int $id
 * @property string $name
 * @property int $count
 * @property string|null $site_key
 *
 * Relations
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\Category\Models\CategoryItem> $items
 *
 * @category    Category
 * @package     Xpressengine\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Category extends Aggregator
{
    protected array $translatable = ['name'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'category';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'site_key',
    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Category item model
     *
     * @var string
     */
    protected static $itemModel;

    /**
     * Get category items of root level
     *
     * @return Collection<int, CategoryItem>
     */
    public function getProgenitors()
    {
        $class = $this->itemClass();

        return $class::progenitors($this)->get();
    }

    /**
     * Get the node item class
     *
     * @return string
     */
    public function itemClass()
    {
        return static::getItemModel();
    }

    /**
     * Set the category item model
     *
     * @param string $model model name
     *
     * @return void
     */
    public static function setItemModel($model)
    {
        static::$itemModel = '\\'.ltrim($model, '\\');
    }

    /**
     * Get the category item model
     *
     * @return string
     */
    public static function getItemModel()
    {
        return static::$itemModel;
    }

    /**
     * Get the count name for model
     *
     * @return string
     */
    public function getCountName()
    {
        return 'count';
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
}
