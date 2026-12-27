<?php

/**
 * Class NotSupportedException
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
 * Class NotSupportedException
 *
 * 권한 모듈이 구현하지 않은 동작을 요청받았을 때 사용한다.
 *
 * [Failure Semantics]
 * - 현재 지원 범위를 벗어난 분기 진입을 명시적으로 차단한다.
 * - 호출부는 기능 가용성 체크와 우회 경로를 명시적으로 선택해야 한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see \Xpressengine\Settings\SettingsMiddleware::handle()
 */
class NotSupportedException extends PermissionException
{
    protected $message = '":name" is not supported.';
}
