<?php

/**
 * Class ContainerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ContainerTest extends TestCase
{
    public function testBulkKeysAndNestedUpdatesShareTheSameItems(): void
    {
        $container = new Container;
        $container->set([
            'plugins.board' => 'board',
            'plugins.comment' => 'comment',
        ]);
        $container->add('plugins.board', 'other');

        $this->assertSame([
            'board' => 'board',
            'comment' => 'comment',
        ], $container['plugins']);
    }

    public function testPush()
    {
        $container = new Container;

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

    /**
     * testHas
     */
    #[Depends('testPush')]
    public function testHasRegisteredKey($container): void
    {
        $this->assertTrue($container->has('module/board/skin'));
    }

    public function testPrepend(): void
    {
        $container = new Container;

        $container->prepend('a/b', 'B');

        $items = $container->all();

        $this->assertEquals([
            'a/b' => ['B'],
        ], $items);

        $container->prepend('a/b', 'C');

        $items = $container->all();

        $this->assertEquals([
            'a/b' => [
                'C',
                'B',
            ],
        ], $items);
    }

    public function testSetRegistryEntry(): void
    {
        $container = new Container;

        $container->set('a/b', 'B');

        $items = $container->all();

        $this->assertEquals(['a/b' => 'B'], $items);

        $container->set('a/b', 'C');

        $items = $container->all();

        $this->assertEquals(['a/b' => 'C'], $items);
    }

    public function testAddRegistryEntry(): void
    {
        $container = new Container;

        $container->add('a/b', 'B');

        $items = $container->all();

        $this->assertEquals(['a/b' => 'B'], $items);

        $container->add('a/b', 'C');

        $items = $container->all();

        $this->assertEquals(['a/b' => 'B'], $items);
    }

    public function testPushOnlyValue()
    {
        $container = new Container;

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

    public function testListRegistryEntries(): void
    {
        $container = new Container;
        $container->add('a', 'b');

        $this->assertEquals(['a' => 'b'], $container->all());
    }
}
