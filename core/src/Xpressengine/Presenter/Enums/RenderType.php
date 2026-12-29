<?php

/**
 * Enum RenderType
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Enums;

/**
 * Enum RenderType
 *
 * Presenter가 지원하는 HTML 렌더링 모드 집합이다.
 *
 * - All: theme wrapper까지 포함한 전체 문서 렌더링
 * - Popup: popup wrapper만 적용한 문서 렌더링
 * - Content: skin 결과만 반환하는 partial 렌더링
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
enum RenderType: string
{
    case All = 'all';
    case Popup = 'popup';
    case Content = 'content';
}
