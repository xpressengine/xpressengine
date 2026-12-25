<?php

/**
 * Class SkinRuntimeException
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

use Xpressengine\Skin\Exceptions\Concerns\SkinThrowable;
use Xpressengine\Support\Exceptions\XpressengineException;

/**
 * Class SkinRuntimeException
 *
 * Skin 처리 중 실행 단계에서 발생한 오류를 나타낸다.
 *
 * [사용 시점]
 * - 입력 계약이 아닌 실행 흐름에서 실패가 발생했을 때 사용한다.
 * - 호출자에서 입력 오류와 런타임 실패를 분리 처리하도록 돕는다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinRuntimeException extends XpressengineException implements SkinThrowable
{
}
