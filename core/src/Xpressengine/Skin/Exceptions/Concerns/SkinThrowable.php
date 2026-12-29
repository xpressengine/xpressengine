<?php

/**
 * Interface SkinThrowable
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Exceptions\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Exceptions\Concerns;

use Throwable;

/**
 * Interface SkinThrowable
 *
 * Skin 도메인 예외를 횡단 처리하기 위한 마커 인터페이스다.
 *
 * [사용 시점]
 * - catch 블록에서 Skin 관련 예외만 선택적으로 분기할 때 사용한다.
 * - 구체 예외 타입과 무관한 공통 처리 경계를 제공한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Exceptions\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface SkinThrowable extends Throwable
{
}
