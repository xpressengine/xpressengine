<?php

/**
 * Class UIObjectAliasRegistered
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Events;

/**
 * Class UIObjectAliasRegistered
 *
 * UIObject alias가 등록될 때 Blade bridge가 함께 갱신되도록 전달하는 이벤트다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class UIObjectAliasRegistered
{
    public function __construct(
        public string $alias,
        public string $id,
    ) {
    }
}
