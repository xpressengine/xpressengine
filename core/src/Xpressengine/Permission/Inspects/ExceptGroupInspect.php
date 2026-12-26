<?php

/**
 * Class ExceptGroupInspect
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
use Xpressengine\User\UserInterface;

/**
 * Class ExceptGroupInspect
 *
 * 제외 규칙에서 사용자 그룹 교집합을 계산해 거부 판단을 한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ExceptGroupInspect implements PermissionInspectInterface
{
    /**
     * 사용자가 제외 그룹 목록과 하나라도 겹치면 true를 반환해 pass 흐름을 차단한다.
     *
     * [Failure Semantics]
     * - 기준이 비어 있으면 false 처리해 우발적인 대량 차단을 방지한다.
     */
    public function isInspect(UserInterface $user, string|array|null $criterion): bool
    {
        $criterion = Arr::wrap(
            $criterion,
        );

        if (blank($criterion)) {
            return false;
        }

        $userGroupKeys = $this->extractGroupKeys(
            $user->getGroups(),
        );

        return collect($userGroupKeys)
            ->intersect($criterion)
            ->isNotEmpty();
    }

    /**
     * 사용자의 그룹 후보를 교집합 판단에 쓸 키 배열로 정규화한다.
     *
     * 객체/배열/스칼라 입력을 모두 수용해 최종적으로 필터링 가능한 식별자 목록만 남긴다.
     *
     * @param array<int, mixed> $groups
     *
     * @return array<int, mixed>
     */
    private function extractGroupKeys(iterable $groups): array
    {
        return collect($groups)
            ->map($this->resolveGroupKey(...))
            ->filter()
            ->all();
    }

    /**
     * 그룹 객체 또는 배열에서 id만 추출한다.
     */
    private function resolveGroupKey(mixed $group): mixed
    {
        if (is_object($group) && isset($group->id)) {
            return $group->id;
        }

        if (is_array($group) && isset($group['id'])) {
            return $group['id'];
        }

        return $group;
    }
}
