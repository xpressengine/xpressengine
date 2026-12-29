<?php

/**
 * Class UserRepository
 *
 * @category    User
 * @package     Xpressengine\User\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;
use Xpressengine\Support\EloquentRepositoryTrait;
use Xpressengine\User\Models\User;
use Xpressengine\User\UserInterface;

/**
 * Class UserRepository
 *
 * 회원정보를 저장하는 Repository
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<User>
 */
class UserRepository implements UserRepositoryInterface
{
    /** @use EloquentRepositoryTrait<User> */
    use EloquentRepositoryTrait;

    /**
     * create
     *
     * @return User
     */
    public function create(#[SensitiveParameter] array $data)
    {
        $model = $this->createModel();

        if (array_has($data, 'password')) {
            $data['password_updated_at'] = $model->freshTimestamp();
        }
        $this->assignAccountFields($model, $data);
        $model->fill($data)->save();

        return $model;
    }

    /**
     * update
     *
     * @param User $user user
     *
     * @return User
     */
    public function update(
        UserInterface $user,
        #[SensitiveParameter]
        array $data = [],
    ) {

        if (
            $user->isDirty('password')
            || (
                ! empty($data['password'])
                && $user->password !== $data['password']
            )
        ) {
            $model = $this->createModel();
            $data['password_updated_at'] = $model->freshTimestamp();
        }

        $this->assignAccountFields($user, $data);
        $user->update($data);

        return $user;
    }

    /**
     * 이메일 주소를 소유한 회원을 조회한다.
     *
     * @param string $address 이메일 주소
     *
     * @return User|null
     */
    public function findByEmail($address)
    {
        $user = $this->query()->whereHas(
            'emails',
            function ($q) use ($address) {
                $q->where('address', $address);
            },
        )->first();

        return $user;
    }

    /**
     * 이메일의 이름 영역을 사용하여 회원을 조회한다.
     *
     * @param string $emailPrefix 조회할 이메일의 이름영역
     *
     * @return Collection<int, User>
     */
    public function searchByEmailPrefix($emailPrefix)
    {
        $users = $this->query()->whereHas(
            'emails',
            function ($q) use ($emailPrefix) {
                $q->where('address', 'like', $emailPrefix.'@%');
            },
        )->get();

        return $users;
    }

    private function assignAccountFields(
        Model $user,
        #[SensitiveParameter]
        array &$data,
    ): void {
        foreach (['rating', 'status'] as $field) {
            if (isset($data[$field])) {
                $user->setAttribute($field, $data[$field]);
                unset($data[$field]);
            }
        }
    }
}
