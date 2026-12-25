<?php

/**
 * Class PathNotAssignedException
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

/**
 * Class PathNotAssignedException
 *
 * 렌더링 대상 Skin path가 지정되지 않은 상태를 알린다.
 *
 * [사용 시점]
 * - 렌더링 진입 전 필수 path 설정이 누락됐을 때 사용한다.
 * - 선행 조건 누락을 즉시 노출해 잘못된 출력 흐름을 차단한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PathNotAssignedException extends SkinException
{
}
