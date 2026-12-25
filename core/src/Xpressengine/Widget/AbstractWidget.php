<?php

/**
 * Class AbstractWidget
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget;

use Xpressengine\Widget\Constructs\AbstractWidget as BaseAbstractWidget;

/**
 * Class AbstractWidget
 *
 * 레거시 `Xpressengine\Widget\AbstractWidget` 타입 참조를 새 구현으로 연결한다.
 * class_alias 대신 상속으로 기존 API 호환을 유지한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @deprecated \Xpressengine\Widget\Constructs\AbstractWidget를 직접 사용한다.
 * @see BaseAbstractWidget
 */
abstract class AbstractWidget extends BaseAbstractWidget
{
}
