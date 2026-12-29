<?php

/**
 * Interface PermissionInspectInterface
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Inspects\Concerns;

use Xpressengine\User\UserInterface;

/**
 * Interface PermissionInspectInterface
 *
 * 권한 규칙의 단일 조건을 "참/거짓"으로 정규화해 정책 체인에 전달한다.
 *
 * - 게이트의 pass/except 검사기가 공유하는 최소 입력 계약을 제공한다.
 * - 구현체는 동일한 의미의 bool 값을 반환해 상위 정책이 예측 가능한 합성 판단을 수행한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface PermissionInspectInterface
{
    /**
     * 사용자와 조건 기준으로 정책 규칙의 성립 유무를 계산한다.
     */
    public function isInspect(UserInterface $user, string|array|null $criterion): bool;
}
