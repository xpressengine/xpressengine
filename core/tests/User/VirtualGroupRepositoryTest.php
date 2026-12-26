<?php

/**
 * Class VirtualGroupRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\User;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\User\Models\UserVirtualGroup;
use Xpressengine\User\Repositories\VirtualGroupRepository;

/**
 * Class VirtualGroupRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class VirtualGroupRepositoryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_find_virtual_group(): void
    {
        $repo = $this->makeRepository();
        $group = $repo->find('facebook');

        $this->assertEquals('fb_group', $group['title']);
    }

    public function test_find_by_title(): void
    {
        $repo = $this->makeRepository();
        $group = $repo->findByTitle('fb_group');

        $this->assertEquals('fb_group', $group['title']);
    }

    public function test_find_by_user_id(): void
    {
        $users = $this->makeUsers();
        $user = $this->makeUser();
        $user->shouldReceive('getAccountByProvider')
            ->once()
            ->with('facebook')
            ->andReturn(true);
        $user->shouldReceive('getAccountByProvider')
            ->once()
            ->with('naver')
            ->andReturn(false);
        $user->shouldReceive('getAccountByProvider')
            ->once()
            ->with('github')
            ->andReturn(false);

        $users->shouldReceive('find')
            ->once()
            ->with('user123')
            ->andReturn($user);

        $repo = $this->makeRepository($users);
        $groups = $repo->findByUserId('user123');

        $this->assertSame(['facebook' => $repo->find('facebook')], $groups);
        $this->assertSame('facebook', $groups['facebook']->id);
        $this->assertSame('fb_group', $groups['facebook']->title);
    }

    public function test_list_virtual_groups(): void
    {
        $repo = $this->makeRepository();

        $groups = $repo->all();

        $this->assertSame(
            [
                'facebook',
                'naver',
                'github',
            ],
            array_keys($groups),
        );

        $this->assertSame(
            ['facebook', 'naver', 'github'],
            array_map(
                static fn (UserVirtualGroup $group) => $group->id,
                array_values($groups),
            ),
        );
        $this->assertSame(
            ['fb_group', 'naver_group', 'github_group'],
            array_map(
                static fn (UserVirtualGroup $group) => $group->title,
                array_values($groups),
            ),
        );
    }

    public function test_has_virtual_group(): void
    {
        $repo = $this->makeRepository();

        $this->assertTrue($repo->has('naver'));
        $this->assertFalse($repo->has('naver2'));
    }

    /**
     * getRepository
     *
     * @param null $model
     *
     * @return VirtualGroupRepository
     */
    protected function makeRepository($users = null, $vGroups = null, $getter = null)
    {
        $vGroups = $vGroups ?: [
            'facebook' => [
                'title' => 'fb_group',
            ],
            'naver' => [
                'title' => 'naver_group',
            ],
            'github' => [
                'title' => 'github_group',
            ],
        ];

        $getter = $getter ?: function ($user) {
            $providers = [];

            if ($user->getAccountByProvider('facebook')) {
                $providers[] = 'facebook';
            }

            if ($user->getAccountByProvider('naver')) {
                $providers[] = 'naver';
            }

            if ($user->getAccountByProvider('github')) {
                $providers[] = 'github';
            }

            return $providers;
        };

        $users = $users ?: $this->makeUsers();

        return new VirtualGroupRepository($users, $vGroups, $getter);
    }

    /**
     * getRepository
     *
     * @param null $model
     *
     * @return MockInterface
     */
    protected function makeUsers()
    {
        $repo = Mockery::mock('\Xpressengine\User\Repositories\UserRepository')->makePartial();

        return $repo;
    }

    /**
     * makeUser
     *
     * @return MockInterface
     */
    private function makeUser()
    {
        return Mockery::mock('\Xpressengine\User\Models\User');
    }

    /**
     * makeEmail
     *
     * @return MockInterface
     */
    private function makeEmail()
    {
        return Mockery::mock('\Xpressengine\User\Models\UserEmail');
    }

    /**
     * makeQuery
     *
     * @return MockInterface
     */
    private function makeQuery()
    {
        return Mockery::mock('\Illuminate\Database\Eloquent\Builder');
    }
}
