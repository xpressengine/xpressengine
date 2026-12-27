<?php

/**
 * Class PendingEmailRepository
 *
 * @category    User
 * @package     Xpressengine\User\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Repositories;

use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;
use Xpressengine\Support\EloquentRepositoryTrait;
use Xpressengine\User\EmailInterface;
use Xpressengine\User\Exceptions\CannotDeleteMainEmailOfUserException;
use Xpressengine\User\Models\PendingEmail;
use Xpressengine\User\Models\User;
use Xpressengine\User\UserInterface;

/**
 * Class PendingEmailRepository
 *
 * 회원의 등록 대기 이메일 정보를 저장하는 Repository
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<PendingEmail>
 */
class PendingEmailRepository implements PendingEmailRepositoryInterface
{
    /** @use EloquentRepositoryTrait<PendingEmail> */
    use EloquentRepositoryTrait;

    /**
     * create
     *
     * @param User $user user
     *
     * @return PendingEmail
     */
    public function create(UserInterface $user, array $data)
    {
        if (empty($data['confirmation_code'])) {
            $data['confirmation_code'] = str_random();
        }

        return $user->pendingEmail()->create($data);
    }

    /**
     * delete
     *
     * @param EmailInterface&Model $email email
     *
     * @return mixed
     *
     * @throws CannotDeleteMainEmailOfUserException
     */
    public function delete(EmailInterface $email)
    {
        return $email->delete();
    }

    /**
     * 이메일 주소로 등록대기 이메일 정보를 조회한다.
     *
     * @param string $address 조회할 이메일 주소
     *
     * @return PendingEmail|null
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
     * @return PendingEmail|null
     */
    public function findByUserId($userId)
    {
        $email = $this->query()->where('user_id', $userId)->first();

        return $email;
    }

    /**
     * 주어진 회원이 소유한 등록대기 이메일을 삭제한다.
     *
     * @param string $userIds 삭제할 이메일을 소유한 회원의 id
     *
     * @return integer
     */
    public function deleteByUserIds($userIds)
    {
        return $this->query()->whereIn('user_id', (array) $userIds)->delete();
    }

    /**
     * 주어진 회원이 소유한 등록대기 이메일의 인증 코드를 반환한다.
     *
     * @param string $userId user id
     * @param string $code mail confirmation code
     *
     * @return PendingEmail|null
     */
    public function findByConfirmationCode(
        $userId,
        #[SensitiveParameter]
        $code,
    ) {
        $email = $this->query()->where(
            'user_id',
            $userId,
        )->where(
            'confirmation_code',
            $code,
        )->orderBy(
            'created_at',
            'desc',
        )->first();

        return $email;
    }
}
