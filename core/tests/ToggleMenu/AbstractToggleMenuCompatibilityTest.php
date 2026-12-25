<?php

/**
 * Class AbstractToggleMenuCompatibilityTest
 *
 * @category    ToggleMenu
 * @package     Xpressengine\Tests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\ToggleMenu;

use PHPUnit\Framework\TestCase;
use Xpressengine\ToggleMenu\AbstractToggleMenu;

/**
 * Class AbstractToggleMenuCompatibilityTest
 *
 * @category    ToggleMenu
 * @package     Xpressengine\Tests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AbstractToggleMenuCompatibilityTest extends TestCase
{
    public function test_legacy_toggle_menus_need_no_return_types(): void
    {
        $item = new LegacyToggleMenuItem();

        $this->assertSame(
            [
                'text' => 'legacy text',
                'type' => 'link',
                'action' => '/legacy',
                'script' => null,
                'icon' => '',
            ],
            $item->toArray(),
        );
    }

    public function test_falsy_legacy_allows_result_denies_access(): void
    {
        $item = new LegacyDeniedToggleMenuItem();

        $this->assertFalse((bool) $item->allows());
    }

    public function test_legacy_component_type_uses_target_type(): void
    {
        $item = new LegacyToggleMenuItem();

        $item->setArguments('module/board@board', 'board-instance', 123);

        $this->assertSame('module/board@board', $item->legacyComponentType());
    }
}

/**
 * Class LegacyToggleMenuItem
 *
 * @category    Tests
 * @package     Xpressengine\Tests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class LegacyToggleMenuItem extends AbstractToggleMenu
{
    protected static $id = 'legacy/toggleMenu/xpressengine@legacy';

    public function getText()
    {
        return 'legacy text';
    }

    public function getType()
    {
        return 'link';
    }

    public function getAction()
    {
        return '/legacy';
    }

    public function getScript()
    {
        return null;
    }

    public function getIcon()
    {
        return false;
    }

    public function legacyComponentType(): ?string
    {
        return $this->componentType;
    }
}

/**
 * Class LegacyDeniedToggleMenuItem
 *
 * @category    Tests
 * @package     Xpressengine\Tests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class LegacyDeniedToggleMenuItem extends AbstractToggleMenu
{
    protected static $id = 'legacy/toggleMenu/xpressengine@denied';

    public function getText()
    {
        return 'denied';
    }

    public function getType()
    {
        return 'link';
    }

    public function getAction()
    {
        return '/denied';
    }

    public function getScript()
    {
        return null;
    }

    public function allows()
    {
        return 0;
    }
}
