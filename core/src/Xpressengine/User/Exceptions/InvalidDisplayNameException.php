<?php

/**
 * Class InvalidDisplayNameException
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
 * Class InvalidDisplayNameException
 *
 * 표시이름이 룰에 맞지 않는 경우 발생하는 Exception
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InvalidDisplayNameException extends UserException
{
    protected $message = 'Invalid display name. :message';
}
