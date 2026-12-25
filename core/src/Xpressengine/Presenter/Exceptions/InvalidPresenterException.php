<?php

/**
 * Class InvalidPresenterException
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Exceptions;

/**
 * Class InvalidPresenterException
 *
 * Presenter 팩토리에 전달된 대상이 Presentable 계약을 만족하지 않을 때 발생하는 예외다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidPresenterException extends PresenterException
{
    protected $message = <<<'MESSAGE'
        ":name" presenter invalid.
        Presenter must follow "Xpressengine\Presenter\Presentable" interface
    MESSAGE;
}
