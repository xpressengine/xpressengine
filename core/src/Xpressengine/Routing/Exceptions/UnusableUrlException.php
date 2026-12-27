<?php

/**
 * Class UnusableUrlException
 *
 * @category    Routing
 * @package     Xpressengine\Routing\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Routing\Exceptions;

use Xpressengine\Routing\RoutingException;

/**
 * Class UnusableUrlException
 *
 * Routing RuntimeException
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UnusableUrlException extends RoutingException
{
    protected $message = '":url" can not be used.';
}
