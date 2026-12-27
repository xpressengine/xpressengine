<?php

/**
 * Class InvalidOptionException
 *
 * @category    Counter
 * @package     Xpressengine\Counter\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Counter\Exceptions;

use Xpressengine\Counter\CounterException;

/**
 * Class InvalidOptionException
 *
 * @category    Counter
 * @package     Xpressengine\Counter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InvalidOptionException extends CounterException
{
    protected $message = 'Invalid counter option. ":name" counter has no ":option" option';
}
