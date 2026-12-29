<?php

/**
 * Class ImageMeta
 *
 * @category    Media
 * @package     Xpressengine\Media\Models\Meta
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Models\Meta;

use App\Facades\XeSite;

/**
 * Class ImageMeta
 *
 * Columns
 * @property string|null $type
 * @property string|null $code
 * @property int $width
 * @property int $height
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ImageMeta extends Meta
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'files_image';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>
     */
    protected $guarded = [
        'id',
        'file_id',
    ];

    /**
     * The foreign key name for the model.
     *
     * @var string
     */
    protected $foreignKey = 'file_id';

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
