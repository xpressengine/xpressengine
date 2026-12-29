<?php

/**
 * Class InvalidAdvisorNameException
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
 * Class InvalidAdvisorNameException
 *
 * AdvisorName 값 객체 생성 시 이름 형식이 잘못되면 발생한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidAdvisorNameException extends InterceptionException
{
    /**
     * 정규화에 실패한 advisor 이름 문자열을 예외 메시지에 남긴다.
     */
    public function __construct(string $advisorName, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct([], $code, $previous);

        $this->setMessage(
            sprintf("AdvisorName이 잘못되었습니다: '%s'.", $advisorName),
        );
    }
}
