<?php

/**
 * Class RegisterContainerTest
 *
 * @category    Unit
 * @package     Tests\Unit\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Register;

use PHPUnit\Framework\TestCase;
use Xpressengine\Register\Container;
use Xpressengine\Register\Exceptions\ValueMustBeArrayException;

/**
 * Class RegisterContainerTest
 *
 * @category    Unit
 * @package     Tests\Unit\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegisterContainerTest extends TestCase
{
    private Container $container;

    public function test_set_and_get_with_dot_notation(): void
    {
        $this->container->set('user.profile.name', 'xe');

        $this->assertTrue($this->container->has('user.profile.name'));
        $this->assertSame('xe', $this->container->get('user.profile.name'));
    }

    public function test_add_does_not_overwrite_existing_value(): void
    {
        $this->container->set('site.title', 'old');
        $this->container->add('site.title', 'new');

        $this->assertSame('old', $this->container->get('site.title'));
    }

    public function test_prepend_and_push_mutate_array_value(): void
    {
        $this->container->set('menus.main', ['b']);
        $this->container->prepend('menus.main', 'a');
        $this->container->push('menus.main', 'c');

        $this->assertSame(
            [
                'a',
                'b',
                'c',
            ],
            $this->container->get('menus.main'),
        );
    }

    public function test_push_with_id_stores_keyed_item(): void
    {
        $this->container->set('plugins', []);
        $this->container->push('plugins', 'board', ['enabled' => true]);

        $this->assertSame(['enabled' => true], $this->container->get('plugins.board'));
    }

    public function test_prepend_rejects_non_array_targets(): void
    {
        $this->container->set('menus.main', 'not-array');

        $this->expectException(ValueMustBeArrayException::class);

        $this->container->prepend('menus.main', 'a');
    }

    public function test_array_access_normalizes_scalar_offset(): void
    {
        $this->container[100] = 'value';

        $this->assertTrue(isset($this->container[100]));
        $this->assertSame('value', $this->container[100]);
        $this->assertSame('value', $this->container->get('100'));
    }

    public function test_ignores_unsupported_offset_types(): void
    {
        $this->container[[]] = 'ignored';

        $this->assertNull($this->container[[]]);
        $this->assertSame([], $this->container->all());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new Container();
    }
}
