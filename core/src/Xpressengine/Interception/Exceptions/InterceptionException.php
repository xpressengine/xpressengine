<?php

/**
 * Class InterceptionException
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Exceptions;

use Xpressengine\Support\Exceptions\XpressengineException;

/**
 * Class InterceptionException
 *
 * Interception 도메인 전용 예외의 기준 타입이다.
 *
 * - advisor 등록, pointcut 해석, 프록시 생성 단계에서 발생한 예외를 하나의 도메인 계층으로 묶는다.
 * - 상위 호출자가 Interception 실패를 일괄 처리할 수 있는 기준 타입을 제공한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InterceptionException extends XpressengineException
{
}
