<?php

/**
 * Enum ToggleMenuActionType
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu\Enums;

/**
 * Enum ToggleMenuActionType
 *
 * ToggleMenu 렌더링 및 실행 방식을 표현하는 닫힌 타입 집합이다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
enum ToggleMenuActionType: string
{
    case Exec = 'exec';
    case Link = 'link';
    case Raw = 'raw';
}
