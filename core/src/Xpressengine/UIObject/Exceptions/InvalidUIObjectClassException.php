<?php

/**
 * Class InvalidUIObjectClassException
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Exceptions;

/**
 * Class InvalidUIObjectClassException
 *
 * 등록된 클래스가 UIObject 계약을 만족하지 않을 때 발생한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InvalidUIObjectClassException extends UIObjectException
{
    protected $message = 'Invalid UIObject class. Expected [:expected], got [:actual].';
}
