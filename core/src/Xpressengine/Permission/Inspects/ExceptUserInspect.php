<?php

/**
 * Class ExceptUserInspect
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
 * Class ExceptUserInspect
 *
 * 제외 규칙에서 사용자 식별자 존재 여부를 판정한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ExceptUserInspect implements PermissionInspectInterface
{
    /**
     * 사용자가 제외 사용자 목록 안에 있으면 true를 반환한다.
     *
     * [Failure Semantics]
     * - 빈 기준은 false 처리해 의도치 않은 일괄 거부를 피한다.
     */
    public function isInspect(UserInterface $user, string|array|null $criterion): bool
    {
        $criterion = array_filter(
            Arr::wrap($criterion),
        );

        if (blank($criterion)) {
            return false;
        }

        return in_array($user->getId(), $criterion, strict: true);
    }
}
