<?php

/**
 * Class InspectStore
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Stores;

use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Inspects\Concerns\PermissionInspectInterface;
use Xpressengine\Permission\Inspects\ExceptGroupInspect;
use Xpressengine\Permission\Inspects\ExceptUserInspect;
use Xpressengine\Permission\Inspects\GroupInspect;
use Xpressengine\Permission\Inspects\RatingInspect;
use Xpressengine\Permission\Inspects\UserInspect;
use Xpressengine\Permission\Inspects\VgroupInspect;

/**
 * Class InspectStore
 *
 * 권한 검사기 클래스의 타입별 매핑을 도메인 관점에서 보관한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InspectStore
{
    /**
     * 통과 규칙(pass) 평가에 사용되는 검사기 매핑.
     *
     * 키는 권한 타입 문자열, 값은 PermissionInspectInterface 구현체 클래스명이다.
     *
     * @var array<string, class-string<PermissionInspectInterface>>
     */
    private array $passInspects = [
        Grant::GROUP_TYPE => GroupInspect::class,
        Grant::RATING_TYPE => RatingInspect::class,
        Grant::USER_TYPE => UserInspect::class,
        Grant::VGROUP_TYPE => VgroupInspect::class,
    ];

    /**
     * 예외 규칙(except) 평가에 사용되는 검사기 매핑.
     *
     * 키는 권한 타입 문자열, 값은 PermissionInspectInterface 구현체 클래스명이다.
     *
     * @var array<string, class-string<PermissionInspectInterface>>
     */
    private array $exceptInspects = [
        Grant::EXCEPT_TYPE => ExceptUserInspect::class,
        Grant::EXCEPT_GROUP_TYPE => ExceptGroupInspect::class,
    ];

    /**
     * pass 검사기 매핑을 모두 반환한다.
     *
     * @return array<string, class-string<PermissionInspectInterface>>
     */
    public function allPassInspects(): array
    {
        return $this->passInspects;
    }

    /**
     * except 검사기 매핑을 모두 반환한다.
     *
     * @return array<string, class-string<PermissionInspectInterface>>
     */
    public function allExceptInspects(): array
    {
        return $this->exceptInspects;
    }

    /**
     * pass 검사기 매핑을 동적으로 등록한다.
     *
     * @param class-string<PermissionInspectInterface> $inspectClass
     */
    public function registerPassInspect(string $type, string $inspectClass): void
    {
        $this->passInspects[$type] = $inspectClass;
    }

    /**
     * except 검사기 매핑을 동적으로 등록한다.
     *
     * @param class-string<PermissionInspectInterface> $inspectClass
     */
    public function registerExceptInspect(string $type, string $inspectClass): void
    {
        $this->exceptInspects[$type] = $inspectClass;
    }

    /**
     * pass 검사기 매핑을 동적으로 삭제한다.
     */
    public function unregisterPassInspect(string $type): void
    {
        unset($this->passInspects[$type]);
    }

    /**
     * except 검사기 매핑을 동적으로 삭제한다.
     */
    public function unregisterExceptInspect(string $type): void
    {
        unset($this->exceptInspects[$type]);
    }
}
