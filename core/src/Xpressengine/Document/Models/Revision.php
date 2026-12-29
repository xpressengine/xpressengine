<?php

/**
 * Class Revision
 *
 * @category    Document
 * @package     Xpressengine\Document\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Document\Models;

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\User\Models\User;

/**
 * Class Revision
 *
 * Columns
 * @property string $id
 * @property string $parent_id
 * @property string $instance_id
 * @property string $type
 * @property string $user_type
 * @property string $user_id
 * @property string $writer
 * @property string|null $email
 * @property string $certify_key
 * @property int $read_count
 * @property int $comment_count
 * @property int $assent_count
 * @property int $dissent_count
 * @property int $approved
 * @property int $published
 * @property int $status
 * @property int $display
 * @property int $format
 * @property string $locale
 * @property string $title
 * @property string $content
 * @property string $pure_content
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $published_at
 * @property string|null $deleted_at
 * @property string $head
 * @property string $reply
 * @property string $ipaddress
 * @property string|null $site_key
 * @property string $revision_id
 * @property int $revision_no
 * @property string|null $listOrder
 *
 * Relations
 * @property-read \Xpressengine\User\Models\User|null $user
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Revision extends DynamicModel
{
    /**
     * @var string
     */
    protected $table = 'documents_revision';

    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'revision_no',
        'id',
        'parent_id',
        'instance_id',
        'user_id',
        'writer',
        'approved',
        'published',
        'status',
        'display',
        'locale',
        'title',
        'content',
        'pure_content',
        'created_at',
        'published_at',
        'head',
        'reply',
        'list_order',
        'ipaddress',
        'user_type',
        'certify_key',
        'email',
        'site_key',
    ];

    /**
     * @var bool
     */
    protected $dynamic = true;

    /**
     * @var string
     */
    protected $primaryKey = 'revision_id';

    /**
     * @var string
     */
    protected $keyType = 'string';

    /**
     * user relationship
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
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
