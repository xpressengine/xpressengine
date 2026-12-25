<?php

/**
 * Class PermissionInspectException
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
 * Class PermissionInspectException
 *
 * 권한 검사기 바인딩이 계약을 위반했을 때 던진다.
 *
 * [Failure Semantics]
 * - 컨테이너 바인딩을 통해 생성된 클래스가 `PermissionInspectInterface`를 구현하지 않으면 정책 평가를 차단한다.
 * - 호출부는 잘못된 클래스 바인딩을 수정하고 설정값을 재배포해야 한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see \Xpressengine\Permission\Factories\InspectFactory::makeInspect()
 */
class PermissionInspectException extends PermissionException
{
    protected $message = 'Permission inspect ":inspect" must implement ":interface".';
}
