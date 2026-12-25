<?php

/**
 * Class WrongInstanceException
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
 * Class WrongInstanceException
 *
 * 권한 정책 평가 대상이 지원하지 않는 인스턴스 타입일 때 사용한다.
 *
 * [Failure Semantics]
 * - 정책 바인딩 지점에서 타입 경계를 위반한 객체가 들어오면 즉시 차단한다.
 * - 상위 호출부는 기대 타입으로 인스턴스를 재생성하거나 조기에 필터링해야 한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see \Xpressengine\Permission\PermissionHandler::get()
 */
class WrongInstanceException extends PermissionException
{
    protected $message = 'Wrong instance.';
}
