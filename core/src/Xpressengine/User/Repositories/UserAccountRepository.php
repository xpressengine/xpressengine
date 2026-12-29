<?php

/**
 * Class UserAccountRepository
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
use SensitiveParameter;
use Xpressengine\Support\EloquentRepositoryTrait;
use Xpressengine\User\Models\User;
use Xpressengine\User\Models\UserAccount;
use Xpressengine\User\UserInterface;

/**
 * Class UserAccountRepository
 *
 * 회원의 계정 정보를 저장하는 Repository
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<UserAccount>
 */
class UserAccountRepository implements UserAccountRepositoryInterface
{
    /** @use EloquentRepositoryTrait<UserAccount> */
    use EloquentRepositoryTrait;

    /**
     * create
     *
     * @param User $user user
     *
     * @return UserAccount
     */
    public function create(
        UserInterface $user,
        #[SensitiveParameter]
        array $data,
    ) {
        $account = $this->createModel()->create($data);
        $user->accounts()->save($account);

        return $account;
    }

    /**
     * 회원 아이디로 계정정보를 조회한다.
     *
     * @param string $userId user id
     *
     * @return Collection<int, UserAccount>
     */
    public function findByUserId($userId)
    {
        $accounts = $this->query()->where('user_id', $userId)->get();

        return $accounts;
    }

    /**
     * 회원 아이디에 해당하는 계정정보를 모두 삭제한다.
     *
     * @param array $userIds 회원 아이디 목록
     *
     * @return int
     */
    public function deleteByUserIds($userIds)
    {
        return $this->query()->whereIn('user_id', (array) $userIds)->delete();
    }
}
