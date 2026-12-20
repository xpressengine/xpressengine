<?php

/**
 * Class TagException
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Exceptions;

use Xpressengine\Support\Exceptions\XpressengineException;

/**
 * 태그 또는 pivot 쓰기 과정의 도메인 예외를 감싼다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class TagException extends XpressengineException
{
}
