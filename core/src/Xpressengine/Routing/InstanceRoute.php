<?php

/**
 * Class InstanceRoute
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Routing;

use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Site\Site;

/**
 * Class InstanceRoute
 *
 * Instance Route
 *
 * @category Routing
 * @package  Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * Columns
 * @property int $id
 * @property string $url url
 * @property string $module module id
 * @property string $instance_id instance Id
 * @property string $menu_id menu id
 * @property string $site_key site key
 *
 * Relations
 * @property-read \Xpressengine\Site\Site|null $site
 * @property-read \Xpressengine\Menu\Models\MenuItem|null $menuItem
 */
class InstanceRoute extends DynamicModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'instance_route';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>
     */
    protected $guarded = ['id'];

    /**
     * Aggregator relationship
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function MenuItem()
    {
        return $this->belongsTo(MenuItem::class, 'instance_id', 'id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function site()
    {
        return $this->belongsTo(Site::class, 'site_key', 'site_key');
    }
}
