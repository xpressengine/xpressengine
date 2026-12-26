<?php

/**
 * Interface UserRepositoryInterface
 *
 * @category    User
 * @package     Xpressengine\User\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Repositories;

use Xpressengine\User\UserInterface;

/**
 * Interface UserRepositoryInterface
 *
 * 이 인터페이스는 회원 정보 저장소가 구현해야 하는 인터페이스이다.
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @method \Xpressengine\User\Models\User update(\Xpressengine\User\Models\User $user, array $data = [])
 * @method \Illuminate\Database\Eloquent\Builder<\Xpressengine\User\Models\User> query()
 */
interface UserRepositoryInterface
{
    /**
     * 이메일 주소를 소유한 회원을 조회한다.
     *
     * @param string $address 이메일 주소
     *
     * @return UserInterface|null
     */
    public function findByEmail($address);

    /**
     * 이메일의 이름 영역을 사용하여 회원을 조회한다.
     *
     * @param string $emailPrefix 조회할 이메일의 이름영역
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\User>
     */
    public function searchByEmailPrefix($emailPrefix);
}
