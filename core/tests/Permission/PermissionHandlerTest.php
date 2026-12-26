<?php

/**
 * Class PermissionHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Permission;

use Exception;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use ReflectionClass;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;

/**
 * Class PermissionHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PermissionHandlerTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_permission()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $mockPermission = new Permission([
            'site_key' => 'default',
            'name' => 'plugin.dummy',
        ]);

        $mockParent = new Permission([
            'site_key' => 'default',
            'name' => 'plugin',
        ]);

        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'plugin.dummy')
            ->andReturn($mockPermission);
        $repo->shouldReceive('fetchAncestor')
            ->once()
            ->with('default', 'plugin.dummy')
            ->andReturn([$mockParent]);

        $permission = $instance->get('plugin.dummy', 'default');

        $this->assertEquals($mockPermission, $permission);
        $this->assertSame($mockParent, $permission->getParent());
    }

    public function test_set_ancestor()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $mockPermission = new Permission([
            'site_key' => 'default',
            'name' => 'foo.var',
        ]);

        $mockParent = new Permission([
            'site_key' => 'default',
            'name' => 'foo',
        ]);

        $repo->shouldReceive('fetchAncestor')
            ->once()
            ->with('default', 'foo.var')
            ->andReturn([$mockParent]);

        $this->invokeMethod($instance, 'setAncestor', [$mockPermission]);

        $this->assertSame($mockParent, $mockPermission->getParent());
    }

    public function test_get_or_new_permission()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'plugin.dummy')
            ->andReturnNull();
        $repo->shouldReceive('fetchAncestor')
            ->once()
            ->with('default', 'plugin.dummy')
            ->andReturn([]);

        $permission = $instance->getOrNew('plugin.dummy', 'default');

        $this->assertEquals('default', $permission->site_key);
        $this->assertEquals('plugin.dummy', $permission->name);
    }

    public function test_register_inserts_missing_permission()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $grant = new Grant();
        $grant->set('access', 'guest');
        $grant->set('delete', 'group', ['group_id_1', 'group_id_2']);

        $mockPermission = new Permission([
            'site_key' => 'default',
            'name' => 'plugin.dummy',
        ]);

        $mockParent = new Permission([
            'site_key' => 'default',
            'name' => 'plugin',
        ]);

        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'plugin.dummy')
            ->andReturnNull();
        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'plugin')
            ->andReturn($mockParent);
        $repo->shouldReceive('fetchAncestor')
            ->once()
            ->andReturn([$mockParent]);
        $repo->shouldReceive('insert')
            ->once()
            ->with(m::on(function ($value) {
                return $value instanceof Permission;
            }))
            ->andReturn($mockPermission);

        $instance->register('plugin.dummy', $grant, 'default');

        $this->addToAssertionCount(1);
    }

    public function test_register_updates_existing_permission()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $grant = new Grant();
        $grant->set('access', 'guest');
        $grant->set('delete', 'group', ['group_id_1', 'group_id_2']);

        $mockParent = new Permission([
            'site_key' => 'default',
            'name' => 'plugin',
        ]);

        $mockPermission = new Permission([
            'site_key' => 'default',
            'name' => 'plugin.dummy',
        ]);

        $mockPermission->exists = true;

        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'plugin.dummy')
            ->andReturn($mockPermission);
        $repo->shouldReceive('fetchAncestor')
            ->twice()
            ->with('default', 'plugin.dummy')
            ->andReturn([$mockParent]);
        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'plugin')
            ->andReturn($mockParent);
        $repo->shouldReceive('update')
            ->once()
            ->with($mockPermission)
            ->andReturn($mockPermission);

        $instance->register('plugin.dummy', $grant, 'default');

        $this->addToAssertionCount(1);
    }

    public function test_destroy_permission()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $mockPermission = new Permission([
            'site_key' => 'default',
            'name' => 'plugin.dummy',
        ]);

        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'plugin.dummy')
            ->andReturn($mockPermission);
        $repo->shouldReceive('fetchAncestor')
            ->once()
            ->with('default', 'plugin.dummy')
            ->andReturn([]);
        $repo->shouldReceive('delete')
            ->once()
            ->with($mockPermission);

        $instance->destroy('plugin.dummy', 'default');

        $this->addToAssertionCount(1);
    }

    public function test_move_rejects_invalid_destination()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $mockPermission = new Permission([
            'site_key' => 'default',
            'type' => 'instance',
            'name' => 'plugin.name',
        ]);

        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'invalid.to')
            ->andReturnNull();

        try {
            $instance->move($mockPermission, 'invalid.to');

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Permission\Exceptions\InvalidArgumentException',
                $e,
            );
        }
    }

    public function test_move_requires_parent_below_root()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $mockPermission = new Permission(['name' => 'plugin.name']);

        try {
            $instance->move($mockPermission);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Permission\Exceptions\NoParentException',
                $e,
            );
        }
    }

    public function test_move_from_top_to_another_child()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $mockPermission = new Permission([
            'site_key' => 'default',
            'type' => 'instance',
            'name' => 'plugin',
        ]);

        $mockToRegistered = new Permission([
            'type' => 'instance',
            'name' => 'valid.to',
        ]);

        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'valid.to')
            ->andReturn($mockToRegistered);
        $repo->shouldReceive('affiliate')
            ->once()
            ->with($mockPermission, 'valid.to');

        $instance->move($mockPermission, 'valid.to');

        $this->addToAssertionCount(1);
    }

    public function test_move_from_child_to_top()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $mockParent = new Permission(['name' => 'plugin']);

        $mockPermission = new Permission(['name' => 'plugin.name']);
        $mockPermission->addParent($mockParent);

        $repo->shouldReceive('foster')
            ->once()
            ->with($mockPermission, null);

        $instance->move($mockPermission);

        $this->addToAssertionCount(1);
    }

    public function test_move_from_child_to_another_child()
    {
        [$repo] = $this->getMocks();

        $instance = new PermissionHandler($repo);

        $mockParent = new Permission(['name' => 'plugin']);

        $mockPermission = new Permission([
            'site_key' => 'default',
            'type' => 'instance',
            'name' => 'plugin.name',
        ]);

        $mockPermission->addParent($mockParent);

        $mockToRegistered = new Permission([
            'type' => 'instance',
            'name' => 'valid.to',
        ]);

        $repo->shouldReceive('findByName')
            ->once()
            ->with('default', 'valid.to')
            ->andReturn($mockToRegistered);
        $repo->shouldReceive('foster')
            ->once()
            ->with($mockPermission, 'valid.to');

        $instance->move($mockPermission, 'valid.to');

        $this->addToAssertionCount(1);
    }

    /**
     * @return array{
     *     0: PermissionRepository&MockInterface
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Permission\Repositories\Concerns\PermissionRepository'),
        ];
    }

    private function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);

        return $method->invokeArgs($object, $parameters);
    }
}
