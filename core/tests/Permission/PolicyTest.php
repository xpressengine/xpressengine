<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Permission;

use Mockery as m;
use Xpressengine\Permission\Instance;
use Xpressengine\Permission\InstancePolicy;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Policy;
use Xpressengine\User\Models\Guest;

class PolicyTest extends \PHPUnit\Framework\TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testCheck()
    {
        $updateGrant = [
            'rating' => 'user',
            'group' => [],
            'user' => [],
            'except' => [],
            'vgroup' => ['virtual'],
        ];

        $readGrant = [
            'rating' => 'guest',
            'group' => [],
            'user' => [],
            'except' => [],
            'vgroup' => [],
        ];

        $mockPermission = m::mock('Xpressengine\Permission\Permission');
        $mockPermission->shouldReceive('offsetGet')->with('update')->andReturn($updateGrant);
        $mockPermission->shouldReceive('offsetGet')->with('read')->andReturn($readGrant);

        $mockUser = m::mock('Xpressengine\User\Models\Guest');
        $mockUser->shouldReceive('getId')->andReturnNull();
        $mockUser->shouldReceive('getGroups')->andReturn([]);

        list($handler, $vgroups) = $this->getMocks();
        $instance = new SamplePolicy($handler, $vgroups);

        $handler->shouldReceive('get')->twice()->with('plugin.dummy', 'default')->andReturn($mockPermission);

        $this->assertTrue($instance->read($mockUser, 'plugin.dummy', 'default'));
        $this->assertFalse($instance->update($mockUser, 'plugin.dummy', 'default'));
    }

    public function testOnlyRegisteredInstancesInheritPermissions(): void
    {
        [$handler, $vgroups] = $this->getMocks();
        $policy = new InstancePolicy($handler, $vgroups);
        $guest = new Guest;

        $parent = new Permission([
            'name' => 'board',
            'grants' => '{"read":{"rating":"guest"}}',
        ]);

        $child = new Permission([
            'name' => 'board.news',
            'grants' => '{"write":{"rating":"user"}}',
        ]);

        $child->addParent($parent);

        $handler->shouldReceive('get')->with('board.news', 'main')->andReturn($child);
        $handler->shouldReceive('get')->with('board.news', 'other')->andReturnNull();

        $this->assertTrue($policy->read($guest, new Instance('board.news', 'main')));
        $this->assertFalse($policy->write($guest, new Instance('board.news', 'main')));
        $this->assertFalse($policy->read($guest, new Instance('board.news', 'other')));
    }

    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Permission\PermissionHandler'),
            m::mock('Xpressengine\User\Repositories\VirtualGroupRepositoryInterface'),
        ];
    }
}

class SamplePolicy extends Policy
{
    public function update($user, $name, $siteKey)
    {
        return $this->check($user, $this->get($name, $siteKey), 'update');
    }

    public function read($user, $name, $siteKey)
    {
        return $this->check($user, $this->get($name, $siteKey), 'read');
    }
}
