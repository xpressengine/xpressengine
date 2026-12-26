<?php

/**
 * Class ContainerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Register;

use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\TestCase;
use Xpressengine\Register\Container;

/**
 * Class ContainerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ContainerTest extends TestCase
{
    public function test_bulk_and_nested_updates_share_items(): void
    {
        $container = new Container();

        $container->set([
            'plugins.board' => 'board',
            'plugins.comment' => 'comment',
        ]);

        $container->add('plugins.board', 'other');

        $this->assertSame(
            [
                'board' => 'board',
                'comment' => 'comment',
            ],
            $container['plugins'],
        );
    }

    public function test_push_groups_entries_by_key()
    {
        $container = new Container();

        $container->push('module/board/skin', 'blue', 'My\\Class\\Blue');
        $container->push('module/board/skin', 'white', 'My\\Class\\White');

        $repo = $container->all();

        $this->assertEquals(
            [
                'module/board/skin' => [
                    'blue' => 'My\\Class\\Blue',
                    'white' => 'My\\Class\\White',
                ],
            ],
            $repo,
        );

        return $container;
    }

    #[Depends('test_push_groups_entries_by_key')]
    public function test_has_registered_key($container): void
    {
        $this->assertTrue($container->has('module/board/skin'));
    }

    public function test_prepend(): void
    {
        $container = new Container();

        $container->prepend('a/b', 'B');

        $items = $container->all();

        $this->assertEquals(
            [
                'a/b' => [
                    'B',
                ],
            ],
            $items,
        );

        $container->prepend('a/b', 'C');

        $items = $container->all();

        $this->assertEquals(
            [
                'a/b' => [
                    'C',
                    'B',
                ],
            ],
            $items,
        );
    }

    public function test_set_registry_entry(): void
    {
        $container = new Container();

        $container->set('a/b', 'B');

        $items = $container->all();

        $this->assertEquals(['a/b' => 'B'], $items);

        $container->set('a/b', 'C');

        $items = $container->all();

        $this->assertEquals(['a/b' => 'C'], $items);
    }

    public function test_add_registry_entry(): void
    {
        $container = new Container();

        $container->add('a/b', 'B');

        $items = $container->all();

        $this->assertEquals(['a/b' => 'B'], $items);

        $container->add('a/b', 'C');

        $items = $container->all();

        $this->assertEquals(['a/b' => 'B'], $items);
    }

    public function test_push_only_value()
    {
        $container = new Container();

        $container->push('module/board/skin', 'My\\Class\\Blue');
        $container->push('module/board/skin', 'My\\Class\\White');

        $repo = $container->all();

        $this->assertEquals(
            [
                'module/board/skin' => [
                    'My\\Class\\Blue',
                    'My\\Class\\White',
                ],
            ],
            $repo,
        );

        return $container;
    }

    public function test_list_registry_entries(): void
    {
        $container = new Container();
        $container->add('a', 'b');

        $this->assertEquals(['a' => 'b'], $container->all());
    }
}
