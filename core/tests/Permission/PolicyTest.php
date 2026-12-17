<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Permission;

use Mockery as m;
use Xpressengine\Menu\MenuItemPolicy;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Instance;
use Xpressengine\Permission\InstancePolicy;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Policy;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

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

    public function testMissingEmptyAndUndefinedActionsDenyEveryRating(): void
    {
        [$handler, $vgroups] = $this->getMocks();
        $policy = new InstancePolicy($handler, $vgroups);
        $permissions = [
            'missing' => null,
            'empty' => new Permission(['grants' => '{}']),
            'undefined' => new Permission(['grants' => '{"visible":{"rating":"guest"}}']),
            'explicit-empty' => new Permission(['grants' => '{"access":[]}']),
        ];

        $users = [new Guest];
        foreach ([Rating::USER, Rating::MANAGER, Rating::SUPER] as $rating) {
            $user = m::mock(UserInterface::class);
            $user->shouldReceive('getRating')->andReturn($rating);
            $users[] = $user;
        }

        foreach ($permissions as $name => $permission) {
            $handler->shouldReceive('get')->with($name, 'main')->andReturn($permission);
            foreach ($users as $user) {
                $this->assertFalse($policy->access($user, new Instance($name, 'main')), $name);
            }
        }
    }

    public function testEmptyRegisteredChildInheritsButExplicitEmptyActionOverridesParent(): void
    {
        [$handler, $vgroups] = $this->getMocks();
        $policy = new InstancePolicy($handler, $vgroups);
        $parent = new Permission(['name' => 'widgetbox', 'grants' => '{"edit":{"rating":"guest"}}']);
        $child = new Permission(['name' => 'widgetbox.example', 'grants' => '{}']);
        $child->addParent($parent);
        $handler->shouldReceive('get')->with('widgetbox.example', 'main')->andReturn($child);

        $this->assertTrue($policy->edit(new Guest, new Instance('widgetbox.example', 'main')));
        $child->setGrant(new Grant(['edit' => []]));
        $this->assertFalse($policy->edit(new Guest, new Instance('widgetbox.example', 'main')));
    }

    public function testExplicitUserGrantAndExceptionKeepTheirPrecedence(): void
    {
        [$handler, $vgroups] = $this->getMocks();
        $policy = new InstancePolicy($handler, $vgroups);
        $member = m::mock(UserInterface::class);
        $member->shouldReceive('getId')->andReturn('editor');
        $permission = new Permission(['grants' => '{"edit":{"user":["editor"]}}']);
        $handler->shouldReceive('get')->with('widgetbox.example', 'main')->andReturn($permission);
        $instance = new Instance('widgetbox.example', 'main');

        $this->assertTrue($policy->edit($member, $instance));
        $permission->setGrant(new Grant(['edit' => ['user' => ['editor'], 'except' => ['editor']]]));
        $this->assertFalse($policy->edit($member, $instance));
    }

    public function testMenuAccessAndVisibilityNeverImplyEachOther(): void
    {
        [$handler, $vgroups] = $this->getMocks();
        $policy = new class($handler, $vgroups) extends MenuItemPolicy
        {
            protected function get($name, $siteKey = null)
            {
                return parent::get($name, 'main');
            }
        };
        $item = m::mock(MenuItem::class)->makePartial();
        $item->activated = 1;
        $item->shouldReceive('getMenuPath')->with(null)->andReturn('menu.main.example');
        $permission = new Permission;
        $handler->shouldReceive('get')->with('menu.main.example', 'main')->andReturn($permission);

        $permission->setGrant((new Grant)->set('access', Grant::RATING_TYPE, Rating::GUEST));
        $this->assertTrue($policy->access(new Guest, $item));
        $this->assertFalse($policy->visible(new Guest, $item));

        $permission->setGrant((new Grant)->set('visible', Grant::RATING_TYPE, Rating::GUEST));
        $this->assertFalse($policy->access(new Guest, $item));
        $this->assertTrue($policy->visible(new Guest, $item));
    }

    public function testGroupMembershipAcceptsCollectionsAndNullWithoutAllowingEmptyGroups(): void
    {
        [$handler, $vgroups] = $this->getMocks();
        $policy = new InstancePolicy($handler, $vgroups);
        $permission = new Permission(['grants' => '{"edit":{"group":["editors"]}}']);
        $handler->shouldReceive('get')->with('widgetbox.example', 'main')->andReturn($permission);
        $instance = new Instance('widgetbox.example', 'main');

        foreach ([null, [], collect([(object) ['id' => 'other']])] as $groups) {
            $user = m::mock(UserInterface::class);
            $user->shouldReceive('getGroups')->andReturn($groups);
            $this->assertFalse($policy->edit($user, $instance));
        }
        $member = m::mock(UserInterface::class);
        $member->shouldReceive('getGroups')->andReturn(collect([(object) ['id' => 'editors']]));
        $member->shouldReceive('getId')->andReturn('member');
        $member->shouldReceive('getRating')->andReturn(Rating::USER);
        $this->assertTrue($policy->edit($member, $instance));

        $permission->setGrant(new Grant(['edit' => ['group' => ['editors'], 'except' => ['member']]]));
        $this->assertFalse($policy->edit($member, $instance));

        $permission->setGrant((new Grant)->set('edit', [
            Grant::RATING_TYPE => Rating::GUEST,
            Grant::EXCEPT_GROUP_TYPE => ['editors'],
        ]));
        $this->assertFalse($policy->edit($member, $instance));
        $permission->setGrant((new Grant)->set('edit', [
            Grant::RATING_TYPE => Rating::GUEST,
            Grant::EXCEPT_GROUP_TYPE => ['other'],
        ]));
        $this->assertTrue($policy->edit($member, $instance));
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
