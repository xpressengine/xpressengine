<?php

/**
 * Class PermissionPolicy
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Policies;

use Illuminate\Support\Arr;
use Xpressengine\Permission\Exceptions\PermissionInspectException;
use Xpressengine\Permission\Factories\InspectFactory;
use Xpressengine\Permission\Permission;
use Xpressengine\User\UserInterface;

/**
 * Class PermissionPolicy
 *
 * 권한 액션 평가를 검사기 순회로 변환해 게이트의 허용/거부 결정을 산출한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class PermissionPolicy
{
    public function __construct(
        private InspectFactory $inspectFactory,
    ) {
    }

    /**
     * 게이트의 동적 권한 이름을 권한 액션명으로 사용한다.
     *
     * @param array<int, mixed> $arguments [0]=UserInterface, [1]=Permission.
     *
     * @throws PermissionInspectException 검사기 생성/계약 검증 단계에서 예외가 발생한 경우.
     */
    public function __call(string $name, array $arguments): bool
    {
        [$user, $permission] = $arguments;

        return $this->check(
            user: $user,
            permission: $permission,
            action: $name,
        );
    }

    /**
     * 단일 액션에 대한 최종 판정 파이프라인을 수행한다.
     *
     * deny 규칙이 한 번이라도 true면 거부하고, 이후 allow 규칙이 true면 허용한다.
     *
     * @return bool 상속을 포함해 액션 grant가 없거나 비어 있거나 잘못된 형식이면 거부한다.
     *
     * @throws PermissionInspectException
     */
    private function check(UserInterface $user, Permission $permission, string $action): bool
    {
        $grants = $permission[$action] ?? null;

        if (! is_array($grants) || $grants === []) {
            return false;
        }

        $grantTypes = array_keys($grants);

        // 먼저 예외(deny) 규칙을 선검증한다. 한 건이라도 매칭되면 상위 허용 로직을 실행하지 않고 즉시 거부한다.
        if ($this->hasDeniedGrant($user, $grants, $grantTypes)) {
            return false;
        }

        // 허용(allow) 규칙이 하나라도 매칭되면 허용으로 반환한다.
        return $this->hasAllowedGrant($user, $grants, $grantTypes);
    }

    /**
     * 제외 조건이 하나라도 충족되면 권한을 거부한다.
     */
    private function hasDeniedGrant(UserInterface $user, array $grants, array $grantTypes): bool
    {
        $exceptInspects = $this->inspectFactory->makeExceptInspects();

        foreach (Arr::only($exceptInspects, $grantTypes) as $type => $inspect) {
            if ($inspect->isInspect($user, $grants[$type])) {
                return true;
            }
        }

        return false;
    }

    /**
     * 통과 조건이 하나라도 충족되면 허용한다.
     */
    private function hasAllowedGrant(UserInterface $user, array $grants, array $grantTypes): bool
    {
        $passInspects = $this->inspectFactory->makePassInspects();

        foreach (Arr::only($passInspects, $grantTypes) as $type => $inspect) {
            if ($inspect->isInspect($user, $grants[$type])) {
                return true;
            }
        }

        return false;
    }
}
