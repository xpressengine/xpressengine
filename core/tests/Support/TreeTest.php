<?php

/**
 * Class TreeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Support;

use PHPUnit\Framework\TestCase;
use Xpressengine\Settings\SettingsMenu;
use Xpressengine\Support\Tree\Tree;

/**
 * Class TreeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TreeTest extends TestCase
{
    public function test_missing_and_removed_offsets_return_null(): void
    {
        $tree = new Tree();
        $menu = new SettingsMenu(['id' => 'settings']);

        $this->assertFalse(isset($tree['settings']));
        $this->assertNull($tree['settings']);

        $tree['settings'] = $menu;

        $this->assertTrue(isset($tree['settings']));
        $this->assertSame($menu, $tree['settings']);

        unset($tree['settings']);

        $this->assertFalse(isset($tree['settings']));
        $this->assertNull($tree['settings']);
    }

    public function test_child_lookup_serializes_only_under_parent(): void
    {
        $child = new SettingsMenu(['id' => 'settings.users']);
        $parent = new SettingsMenu(['id' => 'settings']);

        $tree = Tree::make([
            $child,
            $parent,
        ]);

        $this->assertSame($child, $tree['settings.users']);

        $data = json_decode(
            json_encode($tree, JSON_THROW_ON_ERROR),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertSame(['settings'], array_keys($data));
        $this->assertSame(
            'settings.users',
            $data['settings']['items']['settings.users']['id'],
        );
    }
}
