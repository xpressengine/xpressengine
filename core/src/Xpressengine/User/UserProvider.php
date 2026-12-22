<?php

/**
 *  This file is part of the Xpressengine package.
 *
 * PHP version 7
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\User;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Hashing\Hasher as HasherContract;
use SensitiveParameter;
use Xpressengine\User\Contracts\CanResetPassword;
use Xpressengine\User\Events\UserRetrievedEvent;

/**
 * 이 클래스는 Auth(Guard)에 회원정보를 제공하는 역할을 한다.
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class UserProvider extends EloquentUserProvider
{
    public $dispatcher;

    /**
     * Create a new database user provider.
     *
     * @param \Illuminate\Contracts\Hashing\Hasher $hasher hasher
     * @param string $model model
     * @param \Illuminate\Contracts\Events\Dispatcher $dispatcher dispatcher
     * @return void
     */
    public function __construct(HasherContract $hasher, $model, Dispatcher $dispatcher)
    {
        parent::__construct($hasher, $model);
        $this->dispatcher = $dispatcher;
    }

    /**
     * Retrieve a user by the given credentials.
     *
     * @param array $credentials credentials for retrieving
     *
     * @return \Illuminate\Contracts\Auth\Authenticatable|null user entity
     */
    public function retrieveByCredentials(
        #[SensitiveParameter]
        array $credentials,
    ) {
        $query = $this->createModel()->newQuery();

        $where = [];

        foreach ($credentials as $key => $value) {
            if (! str_contains($key, 'password')) {
                $where[$key] = $value;
            }
        }

        if (isset($where['status']) && ! is_array($where['status'])) {
            $where['status'] = [$where['status']];
        }

        if (isset($where['email'])) {
            $email = $where['email'];
            unset($where['email']);

            $user = $this->findByEmailOrLoginId($query, $email);

            if ($user !== null && ! $this->matchesConditions($user, $where)) {
                $user = null;
            }

            if ($user instanceof CanResetPassword) {
                $user->setEmailForPasswordReset($email);
            }
        } else {
            foreach ($where as $key => $value) {
                if ($key === 'status') {
                    $query->whereIn($key, $value);
                } else {
                    $query->where($key, $value);
                }
            }

            $user = $query->first();
        }

        // 플러그인이 이벤트에서 조회 결과를 참조로 바꿀 수 있다.
        $this->dispatcher->dispatch(new UserRetrievedEvent($user, $credentials));

        return $user;
    }

    private function findByEmailOrLoginId(
        $query,
        #[SensitiveParameter]
        $email,
    ) {
        if (! str_contains($email, '@')) {
            if (app('xe.user')->isUseLoginId() !== true) {
                return null;
            }

            return $query->where('login_id', $email)->first();
        }

        return $query->whereHas('emails', function ($query) use ($email) {
            $query->where('address', $email);
        })->first();
    }

    private function matchesConditions(
        $user,
        #[SensitiveParameter]
        array $conditions,
    ): bool {
        foreach ($conditions as $key => $value) {
            $matches = $key === 'status'
                ? in_array($user->status, $value)
                : $user->$key === $value;

            if (! $matches) {
                return false;
            }
        }

        return true;
    }
}
