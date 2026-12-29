<?php

/**
 * Class UserInspect
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Inspects;

use Illuminate\Support\Arr;
use Xpressengine\Permission\Inspects\Concerns\PermissionInspectInterface;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;

/**
 * Class UserInspect
 *
 * 허용 규칙에서 사용자 식별자 존재 여부를 판정한다.
 *
 * - 허용 대상이 비어 있으면 판단을 false로 두어 허용 결정을 강제하지 않는다.
 * - 문자열 또는 ID 배열을 받아 정규화된 비교군으로 바꿔 처리한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserInspect implements PermissionInspectInterface
{
    /**
     * 사용자의 ID가 허용 ID 목록에 포함되면 true를 반환한다.
     *
     * [Failure Semantics]
     * - 기준이 비어 있으면 false 처리해 불필요한 pass 유입을 방지한다.
     */
    public function isInspect(UserInterface $user, string|array|null $criterion): bool
    {
        if ($user instanceof Guest || blank($criterion)) {
            return false;
        }

        return in_array($user->getId(), Arr::wrap($criterion), true);
    }
}
