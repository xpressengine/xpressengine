<?php

/**
 * Class SpotlightNotFoundException
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Exceptions;

/**
 * 요청한 Spotlight 엔티티를 찾지 못했을 때 발생한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class SpotlightNotFoundException extends SpotlightException
{
    protected $message = '요청한 Spotlight을(를) 찾을 수 없습니다.';
}
