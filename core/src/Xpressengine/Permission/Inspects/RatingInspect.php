<?php

/**
 * Class RatingInspect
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
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class RatingInspect
 *
 * 허용 규칙에서 사용자 등급의 하한 조건을 평가한다.
 *
 * - 문자열 입력(단일 값)으로 전달된 등급 기준을 정책 비교 기준으로 정규화한다.
 * - 등급이 지정되지 않으면 다른 허용 조건을 확인한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RatingInspect implements PermissionInspectInterface
{
    /**
     * 배열 기준은 첫 값만 사용하고, 사용자 등급이 기준치 이상이면 true를 반환한다.
     */
    public function isInspect(UserInterface $user, string|array|null $criterion): bool
    {
        $criterion = is_array($criterion) ? Arr::first($criterion) : $criterion;

        return filled($criterion) && Rating::compare($user->getRating(), $criterion) >= 0;
    }
}
