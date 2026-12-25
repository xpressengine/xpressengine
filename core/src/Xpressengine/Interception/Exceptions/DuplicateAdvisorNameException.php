<?php

/**
 * Class DuplicateAdvisorNameException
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
 * Class DuplicateAdvisorNameException
 *
 * Advisor 이름이 중복될 때 발생한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DuplicateAdvisorNameException extends InterceptionException
{
    /**
     * 중복된 advisor 이름을 예외 메시지에 반영한다.
     */
    public function __construct(string $advisorName, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct(['name' => $advisorName], $code, $previous);

        $this->setMessage(
            sprintf("Advisor 이름이 이미 존재합니다: '%s'.", $advisorName),
        );
    }
}
