<?php

/**
 * Class EmptyLocaleException
 *
 * @category    Translation
 * @package     Xpressengine\Translation\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Translation\Exceptions;

use Xpressengine\Translation\TranslationException;

/**
 * locale 목록이 비어있는 경우
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class EmptyLocaleException extends TranslationException
{
    protected $message = 'Locales is empty.';
}
