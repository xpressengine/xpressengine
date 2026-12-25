<?php

/**
 * Class UserProvider
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Hashing\Hasher as HasherContract;
use Illuminate\Support\Arr;
use SensitiveParameter;
use Xpressengine\User\Contracts\CanResetPassword;
use Xpressengine\User\Events\UserRetrievedEvent;

/**
 * Class UserProvider
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UserProvider extends EloquentUserProvider
{
    public Dispatcher $dispatcher;

    public function __construct(HasherContract $hasher, $model, Dispatcher $dispatcher)
    {
        parent::__construct($hasher, $model);
        $this->dispatcher = $dispatcher;
    }

    public function retrieveByCredentials(
        #[SensitiveParameter]
        array $credentials,
    ): CanResetPassword|Authenticatable|null {
        $query = $this->createModel()->newQuery();
        $where = array_filter(
            $credentials,
            function ($key) {
                return ! str_contains($key, 'password');
            },
            ARRAY_FILTER_USE_KEY,
        );

        if (isset($where['status'])) {
            $where['status'] = Arr::wrap($where['status']);
        }

        if (isset($where['email'])) {
            $email = $where['email'];
            unset($where['email']);

            if (! str_contains($email, '@')) {
                $user = app(UserHandler::class)->isUseLoginId() === true
                    ? $query->where('login_id', $email)->first() : null;
            } else {
                $user = $query->whereHas('emails', function ($q) use ($email) {
                    $q->where('address', $email);
                })->first();
            }

            if ($user !== null) {
                foreach ($where as $key => $value) {
                    if ($key === 'status') {
                        if (in_array($user->status, $value)) {
                            continue;
                        }
                    } else {
                        if ($user->$key === $value) {
                            continue;
                        }
                    }
                    $user = null;

                    break;
                }
            }

            if ($user instanceof CanResetPassword) {
                $user->setEmailForPasswordReset($email);
            }
        } else {
            foreach ($where as $key => $value) {
                if (! str_contains($key, 'password')) {
                    if ($key === 'status') {
                        $query->whereIn($key, $value);
                    } else {
                        $query->where($key, $value);
                    }
                }
            }
            $user = $query->first();
        }
        $this->dispatcher->dispatch(new UserRetrievedEvent($user, $credentials));

        return $user;
    }
}
