<?php

/**
 * Class InvalidPointCutFormatException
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

use Throwable;

/**
 * Class InvalidPointCutFormatException
 *
 * PointCut 문자열이 `ClassName@methodName` 형식이 아니면 발생한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidPointCutFormatException extends InterceptionException
{
    /**
     * 파싱에 실패한 pointcut 원문을 예외 메시지에 남긴다.
     */
    public function __construct(string $pointCutString, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct([], $code, $previous);

        $this->setMessage(
            sprintf("PointCut 형식이 잘못되었습니다: '%s'.", $pointCutString),
        );
    }
}
