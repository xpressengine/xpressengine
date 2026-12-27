<?php

/**
 * Class SkinInvalidArgumentException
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

use InvalidArgumentException;
use Xpressengine\Skin\Exceptions\Concerns\SkinThrowable;

/**
 * Class SkinInvalidArgumentException
 *
 * Skin API 입력값이 사전 조건을 위반했음을 나타낸다.
 *
 * [사용 시점]
 * - 타입, 포맷, 필수값 등 호출 계약이 깨졌을 때 사용한다.
 * - 런타임 처리 오류와 분리해 즉시 수정 가능한 입력 문제임을 드러낸다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinInvalidArgumentException extends InvalidArgumentException implements SkinThrowable
{
}
