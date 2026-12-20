<?php

/**
 * Class ConfigNotFoundException
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Editor\Exceptions;

/**
 * Class ConfigNotFoundException
 *
 * @category    Editor
 * @package     Xpressengine\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ConfigNotFoundException extends EditorException
{
    protected $message = '":instanceId" editor configuration cannot be found.';
}
