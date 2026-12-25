<?php

/**
 * Class SkinBadMethodCallException
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Exceptions;

use BadMethodCallException;
use Xpressengine\Skin\Exceptions\Concerns\SkinThrowable;

/**
 * Class SkinBadMethodCallException
 *
 * 동적 호출된 Skin 메서드가 존재하지 않을 때 사용한다.
 *
 * [사용 시점]
 * - magic call 또는 위임 호출에서 지원하지 않는 메서드가 들어오면 발생한다.
 * - API 사용 오류를 런타임 처리 오류와 분리해 원인 파악을 단순화한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinBadMethodCallException extends BadMethodCallException implements SkinThrowable
{
}
