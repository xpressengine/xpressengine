<?php

/**
 * Class AbstractToggleMenu
 *
 * @category    Support
 * @package     Xpressengine\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu;

use Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu as BaseAbstractToggleMenu;

/**
 * Class AbstractToggleMenu
 *
 * 레거시 `Xpressengine\ToggleMenu\AbstractToggleMenu` 타입 참조를 새 구현과 연결하는 상속 래퍼다.
 *
 * [Compatibility Note]
 * - 기존 애플리케이션 코드나 플러그인이 기존 FQCN을 직접 상속하거나 type-hint 하더라도
 *   `Constructs\AbstractToggleMenu` 구현을 그대로 상속하게 유지한다.
 * - 신규 코드는 이 wrapper를 통하지 말고 `Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu`를 직접 사용해야 한다.
 *
 * @deprecated Use \Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu directly.
 *
 * @category    Support
 * @package     Xpressengine\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractToggleMenu extends BaseAbstractToggleMenu
{
}
