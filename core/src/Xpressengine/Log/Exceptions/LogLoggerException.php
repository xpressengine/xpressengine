<?php

/**
 * Class LogLoggerException
 *
 * @category    Log
 * @package     Xpressengine\Log\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Exceptions;

/**
 * Class LogLoggerException
 *
 * logger 등록 키/구성 위반 상황을 표현한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LogLoggerException extends LogException
{
    /**
     * 지원하지 않는 logger key가 전달됐을 때 사용한다.
     */
    public static function invalidLoggerKey(string $loggerKey): self
    {
        return self::withMessage(
            sprintf('Invalid logger key [%s].', $loggerKey),
        );
    }
}
