<?php

/**
 * Class PendingEmailNotExistsException
 *
 * @category    User
 * @package     Xpressengine\User\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Exceptions;

use Xpressengine\User\HttpUserException;

/**
 * Class PendingEmailNotExistsException
 *
 * 존재하지 않는 등록 대기 이메일을 조회할 경우 발생하는 Exception
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PendingEmailNotExistsException extends HttpUserException
{
    protected $statusCode = 400;

    protected $message = 'xe::pendingEmailNotExists';
}
