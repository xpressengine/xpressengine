<?php

/**
 * Class WrongInstanceException
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu\Exceptions;

/**
 * Class WrongInstanceException
 *
 * 토글 메뉴 인스턴스가 계약(AbstractToggleMenu)을 만족하지 않을 때 발생한다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class WrongInstanceException extends ToggleMenuException
{
    protected $message = 'Invalid toggle menu instance. Expected [:expected], got [:actual].';
}
