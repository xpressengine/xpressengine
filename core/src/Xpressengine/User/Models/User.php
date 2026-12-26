<?php

/**
 * Class User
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
use Closure;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use SensitiveParameter;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\User\Contracts\CanResetPassword as CanResetPasswordContract;
use Xpressengine\User\Notifications\ResetPassword as ResetPasswordNotification;
use Xpressengine\User\Rating;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserInterface;

/**
 * Class User
 *
 * Columns
 * @property string $id
 * @property string|null $display_name
 * @property string|null $email
 * @property string $login_id
 * @property string|null $password
 * @property string|null $rating
 * @property string $status
 * @property string|null $introduction
 * @property string|null $profile_image_id
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $login_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $password_updated_at
 *
 * Accessors
 * @property-read string|null $profile_image
 * @property-read string|null $profileImage
 * @property-read string|null $profile_image_url
 *
 * Relations
 * @property-read \Xpressengine\User\Models\PendingEmail|null $pendingEmail
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\UserGroup> $allSiteGroups
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\UserGroup> $groups
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\UserAccount> $accounts
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\UserEmail> $emails
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\Term> $allSiteAgreedTerms
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\Term> $agreedTerms
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class User extends DynamicModel implements UserInterface, AuthenticatableContract, CanResetPasswordContract, AuthorizableContract
{
    use Authenticatable;
    use Authorizable;
    use Notifiable;

    public const string STATUS_ACTIVATED = 'activated';

    public const string STATUS_DENIED = 'denied';

    public const string STATUS_PENDING_ADMIN = 'pending_admin';

    public const string STATUS_PENDING_EMAIL = 'pending_email';

    public $incrementing = false;

    protected $table = 'user';

    protected $dynamic = true;

    protected $keyType = 'string';

    protected $fillable = [
        'email', 'login_id', 'display_name', 'password',
        'introduction', 'profile_image_id', 'password_updated_at',
    ];

    protected $visible = [
        'id',
        'display_name',
        'introduction',
        'profileImage',
    ];

    protected $appends = ['profileImage'];

    protected static $profileImageResolver;

    protected $emailForPasswordReset;

    public static $displayField = 'display_name';

    public static $status = [
        self::STATUS_DENIED, self::STATUS_ACTIVATED,
        self::STATUS_PENDING_ADMIN, self::STATUS_PENDING_EMAIL,
    ];

    public function __construct(array $attributes = [])
    {
        $this->setProxyOptions(['group' => 'user']);
        $dynamicAttributes = app(DynamicFieldHandler::class)->getDynamicAttributes('user');
        $this->makeVisible($dynamicAttributes);
        $this->mergeFillable(array_diff($dynamicAttributes, ['rating', 'status']));
        parent::__construct($attributes);
    }

    public function fill(array $attributes)
    {
        // DynamicModel also merges the original input into attributes on save.
        return parent::fill($this->fillableFromArray($attributes));
    }

    public static function setProfileImageResolver(Closure $callback)
    {
        static::$profileImageResolver = $callback;
    }

    public function allSiteGroups()
    {
        return $this->belongsToMany(UserGroup::class, 'user_group_user', 'user_id', 'group_id');
    }

    public function groups()
    {
        $site_key = $this->site_key ?? XeSite::getCurrentSiteKey();

        return $this->belongsToMany(UserGroup::class, 'user_group_user', 'user_id', 'group_id')
            ->where('site_key', $site_key);
    }

    public function accounts()
    {
        return $this->hasMany(UserAccount::class, 'user_id');
    }

    public function emails()
    {
        return $this->hasMany(UserEmail::class, 'user_id');
    }

    public function pendingEmail()
    {
        return $this->hasOne(PendingEmail::class, 'user_id');
    }

    public function allSiteAgreedTerms()
    {
        return $this->belongsToMany(Term::class, 'user_term_agrees', 'user_id', 'term_id');
    }

    public function agreedTerms()
    {
        $site_key = $this->site_key ?? XeSite::getCurrentSiteKey();

        return $this->belongsToMany(Term::class, 'user_term_agrees', 'user_id', 'term_id')
            ->where('user_terms.site_key', $site_key)->whereNull('user_term_agrees.deleted_at');
    }

    public function getProfileImageAttribute()
    {
        return $this->getProfileImage();
    }

    public function getEmailForPasswordReset()
    {
        return $this->emailForPasswordReset ?? $this->email;
    }

    public function sendPasswordResetNotification(#[SensitiveParameter] $token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function setEmailForPasswordReset($email)
    {
        $this->emailForPasswordReset = $email;
    }

    public function getId()
    {
        return $this->getAttribute('id');
    }

    public function getDisplayName()
    {
        $field = static::$displayField;

        if (app(ConfigManager::class)->getVal('user.register.use_display_name') === false) {
            $field = app(UserHandler::class)->isUseLoginId() === true ? 'login_id' : 'email';
        }

        return $this->getAttribute($field);
    }

    public function getRating()
    {
        return $this->getAttribute('rating');
    }

    public function isAdmin()
    {
        return $this->getRating() === Rating::SUPER;
    }

    public function isManager()
    {
        return Rating::compare($this->getRating(), Rating::MANAGER) >= 0;
    }

    public function getStatus()
    {
        return $this->getAttribute('status');
    }

    public function getProfileImage()
    {
        $resolver = static::$profileImageResolver;

        return $resolver($this->profile_image_id);
    }

    public function getGroups()
    {
        return $this->getAttribute('groups') ?: [];
    }

    public function getPendingEmail()
    {
        return $this->pendingEmail;
    }

    public function getAccountByProvider(string $provider)
    {
        foreach ($this->getAttribute('accounts') as $account) {
            if ($account->provider === $provider) {
                return $account;
            }
        }

        return null;
    }

    public function joinGroups($groups)
    {
        $this->groups()->attach($groups);

        return $this;
    }

    public function leaveGroups(array $groups)
    {
        $this->groups()->detach($groups);

        return $this;
    }

    public function setLoginTime($time = null)
    {
        if ($time === null) {
            $time = $this->freshTimestamp();
        }
        $this->login_at = $time;
    }

    public function getLoginAtAttribute($value)
    {
        if ($value === null || $value === '0000-00-00 00:00:00') {
            return null;
        }

        $at = $this->asDateTime($value);

        if ($at->timestamp <= 0) {
            return null;
        }

        return $at;
    }

    public function getDisplayNameAttribute($displayName)
    {
        if (app(UserHandler::class)->isUseDisplayName() === false) {
            return app(UserHandler::class)->isUseLoginId() === true ? $this->login_id : $this->email;
        }

        return $displayName;
    }

    public function getAgreedTerms()
    {
        return $this->getAttribute('agreedTerms');
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'password_updated_at' => 'datetime',
            'login_at' => 'datetime',
        ]);
    }

    protected function castAttribute($key, $value)
    {
        if ($key === 'password_updated_at' && $value === '0000-00-00 00:00:00') {
            return null;
        }

        return parent::castAttribute($key, $value);
    }
}
