<?php

/**
 * Class UserEmailRepository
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
use Xpressengine\Support\EloquentRepositoryTrait;
use Xpressengine\User\EmailInterface;
use Xpressengine\User\Exceptions\CannotDeleteMainEmailOfUserException;
use Xpressengine\User\Models\UserEmail;
use Xpressengine\User\UserInterface;

/**
 * Class UserEmailRepository
 *
 * 회원의 이메일 정보를 저장하는 Repository
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<UserEmail>
 */
class UserEmailRepository implements UserEmailRepositoryInterface
{
    /** @use EloquentRepositoryTrait<UserEmail> */
    use EloquentRepositoryTrait;

    /**
     * create
     *
     * @return UserEmail
     */
    public function create(UserInterface $user, array $data)
    {
        $email = $this->createModel()->create(array_merge($data, ['user_id' => $user->getId()]));

        return $email;
    }

    /**
     * delete
     *
     * @param UserEmail $email email
     *
     * @return bool|null
     *
     * @throws CannotDeleteMainEmailOfUserException
     */
    public function delete(EmailInterface $email)
    {
        $user = $email->user;

        if ($user->email === $email->getAddress()) {
            throw new CannotDeleteMainEmailOfUserException;
        }

        return $email->delete();
    }

    /**
     * 이메일 주소로 이메일 정보를 조회한다.
     *
     * @param string $address 조회할 이메일 주소
     *
     * @return UserEmail|null
     */
    public function findByAddress($address)
    {
        $email = $this->query()->where('address', $address)->first();

        return $email;
    }

    /**
     * 회원 아이디로 이메일을 조회하여 반환한다.
     *
     * @param string $userId user id
     *
     * @return Collection<int, UserEmail>
     */
    public function findByUserId($userId)
    {
        $emails = $this->query()->where('user_id', $userId)->get();

        return $emails;
    }

    /**
     * 주어진 회원이 소유한 이메일을 삭제한다.
     *
     * @param string $userIds 삭제할 이메일을 소유한 회원의 id
     *
     * @return integer
     */
    public function deleteByUserIds($userIds)
    {
        return $this->query()->whereIn('user_id', (array) $userIds)->delete();
    }
}
