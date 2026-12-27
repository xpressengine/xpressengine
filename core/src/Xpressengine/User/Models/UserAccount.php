<?php

/**
 * Class UserAccount
 *
 * @category    User
 * @package     Xpressengine\User\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\User\AccountInterface;

/**
 * Class UserAccount
 *
 * Columns
 * @property string $id
 * @property string $user_id
 * @property string $account_id
 * @property string|null $email
 * @property string $provider
 * @property string $token
 * @property string $token_secret
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * Relations
 * @property-read \Xpressengine\User\Models\User|null $user
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UserAccount extends DynamicModel implements AccountInterface
{
    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string
     */
    protected $table = 'user_account';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'email',
        'account_id',
        'provider',
        'token',
        'token_secret',
        'data',
    ];

    /**
     * @var bool use dynamic query
     */
    protected $dynamic = false;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * set relationship with user
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 계정을 소유한 회원의 아이디를 반환한다.
     *
     * @return string
     */
    public function getUserId()
    {
        return $this->getAttribute('user_id');
    }

    /**
     * 계정의 밴더를 반환한다.
     *
     * @return string
     */
    public function getProvider()
    {
        return $this->getAttribute('provider');
    }

    /**
     * 계정에 할당된 이메일 주소를 반환한다.
     *
     * @return string|null
     */
    public function getEmailAddress()
    {
        return $this->getAttribute('email');
    }
}
