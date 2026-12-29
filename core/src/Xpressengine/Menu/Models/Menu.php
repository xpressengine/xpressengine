<?php

/**
 * Class Menu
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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Xpressengine\Category\Models\Category;
use Xpressengine\Site\Site;

/**
 * Class Menu
 *
 * Columns
 * @property string $id
 * @property string $title
 * @property string $site_key
 * @property string|null $description
 * @property int $count
 * @property int $ordering
 *
 * Relations
 * @property-read \Xpressengine\Site\Site|null $site
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\Menu\Models\MenuItem> $items
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Menu extends Category
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'menu';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * 메뉴 ID는 8자리 16진 문자열이므로 정수 캐스팅(예: "5e97ab97" → 5e97)을 막는다.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'site_key',
        'description',
    ];

    /**
     * Item model class
     *
     * todo: see Category class
     *
     * @var string
     */
    protected static $itemModel = MenuItem::class;

    /**
     * Relation of site
     *
     * @return BelongsTo
     */
    public function site()
    {
        return $this->belongsTo(Site::class, 'site_key', 'site_key');
    }

    /**
     * Set selected to item has given key
     *
     * @param string|callable $itemKey item key
     *
     * @return void
     */
    public function setItemSelected($itemKey)
    {
        $tree = $this->getTree();

        if (is_callable($itemKey)) {
            foreach ($tree->getNodes() as $item) {
                if ($itemKey($item)) {
                    $item->setSelected();

                    break;
                }
            }
        } elseif (isset($tree[$itemKey])) {
            $tree[$itemKey]->setSelected();
        }
    }

    /**
     * Convert the model instance to an array.
     *
     * @return array
     */
    public function toArray()
    {
        $tree = $this->getTree();

        return array_merge(parent::toArray(), [
            'items' => $tree,
            'entity' => 'menu',
            'itemCount' => $tree->size(),
        ]);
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
