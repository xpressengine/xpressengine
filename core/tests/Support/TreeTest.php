<?php

namespace Xpressengine\Tests\Support;

use PHPUnit\Framework\TestCase;
use Xpressengine\Settings\SettingsMenu;
use Xpressengine\Support\Tree\Tree;

class TreeTest extends TestCase
{
    public function testMissingOffsetsReadAsNullBeforeInsertionAndAfterRemoval(): void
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

    public function testChildIsAddressableByKeyButSerializedOnlyUnderItsParent(): void
    {
        $child = new SettingsMenu(['id' => 'settings.users']);
        $parent = new SettingsMenu(['id' => 'settings']);
        $tree = Tree::make([$child, $parent]);

        $this->assertSame($child, $tree['settings.users']);
        $data = json_decode(json_encode($tree, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['settings'], array_keys($data));
        $this->assertSame('settings.users', $data['settings']['items']['settings.users']['id']);
    }
}
