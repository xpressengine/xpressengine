<?php

/**
 * Class RegisteredClosureException
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Exceptions;

/**
 * 이미 등록된 closure를 다시 등록하려 할 때 발생하는 예외다.
 */
final class RegisteredClosureException extends PresenterException
{
}
