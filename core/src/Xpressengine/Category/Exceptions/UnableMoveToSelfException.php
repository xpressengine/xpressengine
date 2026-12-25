<?php

/**
 * Class UnableMoveToSelfException
 *
 * @category    Category
 * @package     Xpressengine\Category\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Category\Exceptions;

use Xpressengine\Category\CategoryException;

/**
 * Class UnableMoveToSelfException
 *
 * 자신으로 이동 불가 예외 클래스
 *
 * @category    Category
 * @package     Xpressengine\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UnableMoveToSelfException extends CategoryException
{
    protected $message = 'Can not move to itself.';
}
