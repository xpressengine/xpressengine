<?php

/**
 * Class VgroupInspect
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
use Xpressengine\User\Repositories\VirtualGroupRepositoryInterface;
use Xpressengine\User\UserInterface;

/**
 * Class VgroupInspect
 *
 * 허용 규칙에서 사용자가 소속된 가상 그룹을 기준으로 pass 판단을 한다.
 *
 * - 사용자 ID를 기준으로 가상 그룹 저장소에서 멤버십을 조회한다.
 * - 저장소 반환값을 ID 배열로 정규화해 교집합 계산이 가능하도록 한다.
 * - 기준이 비어 있으면 비교 대상이 없으므로 불허(false)로 해석한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class VgroupInspect implements PermissionInspectInterface
{
    public function __construct(
        private VirtualGroupRepositoryInterface $virtualGroupRepository,
    ) {
    }

    /**
     * 사용자의 가상 그룹 ID와 허용 조건의 교집합이 하나라도 있으면 true를 반환한다.
     *
     * [Failure Semantics]
     * - 기준이 비어 있으면 비교할 가상 그룹 기준이 없으므로 false를 반환한다.
     */
    public function isInspect(UserInterface $user, string|array|null $criterion): bool
    {
        if ($user instanceof Guest || blank($criterion)) {
            return false;
        }

        $assignedGroups = $this->virtualGroupRepository->findByUserId(
            $user->getId(),
        );

        $assignedGroupIds = array_map(
            static fn (object $group): mixed => $group->id,
            $assignedGroups,
        );

        $allowedGroupIds = Arr::wrap($criterion);

        // 사용자에게 할당된 가상 그룹 중 허용 기준에 들어간 그룹이 있는지 교집합으로 판별한다.
        $intersect = array_intersect(
            $assignedGroupIds,
            $allowedGroupIds,
        );

        return $intersect !== [];
    }
}
