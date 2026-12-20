<?php

/**
 * Class MinifyNotAllowedException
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
 * 단일 파일이 아닌 대상에 minify를 시도할 때 발생하는 예외다.
 */
final class MinifyNotAllowedException extends PresenterException
{
    protected $message = 'minify method is allowed for single file.';
}
