<?php

/**
 * Class PresenterException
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

use Xpressengine\Support\Exceptions\XpressengineException;

/**
 * Presenter 도메인 예외의 공통 부모 타입이다.
 */
class PresenterException extends XpressengineException
{
}
