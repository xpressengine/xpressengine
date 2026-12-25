<?php

/**
 * Class CanNotDeleteMenuEntityHaveChildException
 *
 * @category    Menu
 * @package     Xpressengine\Menu\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Menu\Exceptions;

use Xpressengine\Menu\MenuException;

/**
 * Class CanNotDeleteMenuEntityHaveChildException
 *
 * Menu RuntimeException
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CanNotDeleteMenuEntityHaveChildException extends MenuException
{
    protected $message = 'Can not delete a MenuEntity that has a MenuItem';
}
