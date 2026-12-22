<?php

/**
 * Class NotFoundFormatException
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Exceptions;

use Xpressengine\Support\Exceptions\HttpXpressengineException;

/**
 * 요청 format에 대응하는 presenter가 등록되지 않았을 때 발생하는 예외다.
 */
final class NotFoundFormatException extends HttpXpressengineException
{
    protected $message = '":name" format not found.';

    protected $statusCode = 406;
}
