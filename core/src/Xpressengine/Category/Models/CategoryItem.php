<?php

/**
 * Class CategoryItem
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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Xpressengine\Support\Tree\Node;

/**
 * Class CategoryItem
 *
 * Columns
 * @property int $id
 * @property int $category_id
 * @property int|null $parent_id
 * @property string|null $word
 * @property string $description
 * @property int $ordering
 * @property string|null $site_key
 *
 * Relations
 * @property-read \Xpressengine\Category\Models\Category|null $category
 *
 * @category    Category
 * @package     Xpressengine\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CategoryItem extends Node
{
    protected array $translatable = ['word', 'description'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'category_item';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The pivot table associated with the model.
     *
     * @var string
     */
    protected $closureTable = 'category_closure';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'category_id',
        'parent_id',
        'word',
        'description',
        'ordering',
        'site_key',
    ];

    /**
     * The class name of aggregator
     *
     * @var string
     */
    protected static $aggregator;

    /**
     * Alias aggregator
     *
     * @return BelongsTo
     */
    public function category()
    {
        return $this->aggregator();
    }

    /**
     * Get a children collection of model
     *
     * @return Collection<array-key, static>
     */
    public function getChildren()
    {
        if (! $this->children) {
            $this->children = $this->newQuery()->where($this->getParentIdName(), $this->getKey())
                ->get()
                ->sort(function (Node $a, Node $b) {
                    $aOrdering = $a->{$a->getOrderKeyName()};
                    $bOrdering = $b->{$b->getOrderKeyName()};

                    if ($aOrdering == $bOrdering) {
                        return 0;
                    }

                    return $aOrdering < $bOrdering ? -1 : 1;
                });
        }

        return $this->children;
    }

    /**
     * Get the pivot table for model's hierarchy
     *
     * @return string
     */
    public function getClosureTable()
    {
        return $this->closureTable;
    }

    /**
     * Get the ancestor key name of pivot table
     *
     * @return string
     */
    public function getAncestorName()
    {
        return 'ancestor';
    }

    /**
     * Get the descendant key name of pivot table
     *
     * @return string
     */
    public function getDescendantName()
    {
        return 'descendant';
    }

    /**
     * Get the depth key name of pivot table
     *
     * @return string
     */
    public function getDepthName()
    {
        return 'depth';
    }

    /**
     * Get the parent key name for model
     *
     * @return string
     */
    public function getParentIdName()
    {
        return 'parent_id';
    }

    /**
     * Get the order key name for model
     *
     * @return string
     */
    public function getOrderKeyName()
    {
        return 'ordering';
    }

    /**
     * Get the aggregator model name for model
     *
     * @return string
     */
    public function getAggregatorModel()
    {
        return static::$aggregator;
    }

    /**
     * Get the aggregator key name for model
     *
     * @return string
     */
    public function getAggregatorKeyName()
    {
        return 'category_id';
    }

    /**
     * Set the aggregator model name for model
     *
     * @param string $model model name
     *
     * @return void
     */
    public static function setAggregatorModel($model)
    {
        static::$aggregator = '\\'.ltrim($model, '\\');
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
