<?php

/**
 * Class UnknownCriterionException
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
 * Class UnknownCriterionException
 *
 * 비교대상 등급 문자가 정의 되지 않은 문자인 경우 발생하는 Exception
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UnknownCriterionException extends UserException
{
    protected $message = 'Unknown criterion [:criterion]';
}
