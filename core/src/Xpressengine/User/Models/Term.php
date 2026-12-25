<?php

/**
 * Class Term
 *
 * @category    User
 * @package     Xpressengine\User\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Models;

use App\Facades\XeSite;
use Xpressengine\Database\Eloquent\DynamicModel;

/**
 * Class Term
 *
 * Columns
 * @property string $id
 * @property string $title
 * @property string|null $content
 * @property string|null $description
 * @property int $order
 * @property bool $is_enabled
 * @property bool $is_require
 * @property string|null $site_key
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Term extends DynamicModel
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'user_terms';

    protected $fillable = [
        'key', 'locale', 'title', 'content', 'description', 'order',
        'is_enabled', 'is_require', 'site_key',
    ];

    protected $keyType = 'string';

    public function isRequire()
    {
        return $this->getAttribute('is_require') === true;
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'is_enabled' => 'bool',
            'is_require' => 'bool',
        ]);
    }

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
