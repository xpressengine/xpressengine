<?php

/**
 * Class NoParentException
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
 * Class NoParentException
 *
 * 권한 계층 이동 시점에 부모 노드가 없어 상향 연결을 수행할 수 없을 때 사용한다.
 *
 * [Failure Semantics]
 * - 부모가 없는 트리 최상위 노드에서 이동 대상이 존재하지 않으면 규칙 파괴를 방지한다.
 * - 상위 호출부는 부모 키 보정 또는 대상 키 재지정 후 재시도해야 한다.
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
class NoParentException extends PermissionException
{
    protected $message = '[:name] permission has not parent.';
}
