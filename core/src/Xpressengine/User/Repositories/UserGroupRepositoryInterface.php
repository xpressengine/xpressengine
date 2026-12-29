<?php

/**
 * Interface UserGroupRepositoryInterface
 *
 * @category    User
 * @package     Xpressengine\User\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Repositories;

use Xpressengine\User\GroupInterface;
use Xpressengine\User\Models\UserGroup;
use Xpressengine\User\UserInterface;

/**
 * Interface UserGroupRepositoryInterface
 *
 * 이 인터페이스는 그룹정보 저장소가 구현해야 하는 인터페이스이다.
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<UserGroup>
 * @method \Illuminate\Database\Eloquent\Builder<UserGroup> query()
 * @method UserGroup update(UserGroup $group, array $data = [])
 * @method bool|null delete(UserGroup $group)
 */
interface UserGroupRepositoryInterface
{
    /**
     * 주어진 그룹에 주어진 회원을 추가한다.
     *
     * @param GroupInterface $group 대상 그룹
     * @param UserInterface $user 추가할 회원
     *
     * @return mixed
     */
    public function addUser($group, $user);

    /**
     * 주어진 회원을 그룹에서 제외시킨다.
     *
     * @param GroupInterface $group 대상 그룹
     * @param UserInterface $user 제외시킬 회원
     *
     * @return void
     */
    public function exceptUser($group, $user);
}
