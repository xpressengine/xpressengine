<?php

/**
 * Class CounterLog
 *
 * @category    Counter
 * @package     Xpressengine\Counter\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Counter\Models;

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\User\Models\User;

/**
 * Class CounterLog
 *
 * Columns
 * @property int $id
 * @property string $counter_name
 * @property string $counter_option
 * @property string $target_id
 * @property string $user_id
 * @property int $point
 * @property string $ipaddress
 * @property string|null $created_at
 * @property string|null $site_key
 *
 * Relations
 * @property-read \Xpressengine\User\Models\User|null $user
 *
 * @category    Counter
 * @package     Xpressengine\Counter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CounterLog extends DynamicModel
{
    /**
     * @var string
     */
    protected $table = 'counter_log';

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * User relationship
     *
     * @return HasOne
     */
    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    /**
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        $currentSiteKeyResolver = static function ($model) {
            if (isset($model->site_key) === false) {
                $model->site_key = XeSite::getCurrentSiteKey();
            }
        };

        static::creating($currentSiteKeyResolver);
        static::updating($currentSiteKeyResolver);
        static::saving($currentSiteKeyResolver);
    }
}
