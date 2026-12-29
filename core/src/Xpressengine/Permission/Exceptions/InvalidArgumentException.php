<?php

/**
 * Class InvalidArgumentException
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

/**
 * Class InvalidArgumentException
 *
 * 권한 처리 진입점에서 계약 위반 인자를 받았을 때 던진다.
 *
 * [Failure Semantics]
 * - 필수 키 누락, 허용되지 않는 타입, 기대 범위 밖 값이 들어오면 즉시 실패로 처리한다.
 * - 복구보다 조기 실패가 안전하며, 상위 호출자는 입력 보정을 선행한 뒤 재시도한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see \Xpressengine\Permission\PermissionHandler::move()
 */
class InvalidArgumentException extends PermissionException
{
    protected $message = '":arg" is not a valid value.';
}
