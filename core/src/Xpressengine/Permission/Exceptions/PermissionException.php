<?php

/**
 * Class PermissionException
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Exceptions;

use Xpressengine\Support\Exceptions\XpressengineException;

/**
 * Class PermissionException
 *
 * 권한 모듈 예외를 단일 타입으로 통합해 상위 계층에서 일괄 처리할 수 있게 하는 베이스 예외.
 *
 * [Scope]
 * - 권한 하위 도메인에서 발생한 예외를 `PermissionException`으로 묶어 전파한다.
 * - 플레이스홀더 치환 기반 메시지 규칙은 상위 예외인 `XpressengineException`의 계약을 공유한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see XpressengineException
 */
class PermissionException extends XpressengineException
{
}
