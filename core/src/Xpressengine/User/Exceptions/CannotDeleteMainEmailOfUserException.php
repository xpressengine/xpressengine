<?php

/**
 * Class CannotDeleteMainEmailOfUserException
 *
 * @category    User
 * @package     Xpressengine\User\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Exceptions;

use Xpressengine\User\UserException;

/**
 * Class CannotDeleteMainEmailOfUserException
 *
 * 최고관리자를 삭제하려고 할 때 발생하는 Exception
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CannotDeleteMainEmailOfUserException extends UserException
{
    protected $message = 'Cannot delete main email of user';
}
