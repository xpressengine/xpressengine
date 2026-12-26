<?php

/**
 * Class UserGroupRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\User;

use Illuminate\Database\Eloquent\Builder;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\User\Models\User;
use Xpressengine\User\Models\UserGroup;
use Xpressengine\User\Repositories\UserGroupRepository;

/**
 * Class UserGroupRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserGroupRepositoryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_delete_user_group(): void
    {
        $repo = $this->makeRepository();

        $group = $this->makeGroup();
        $group->exists = false;

        $group->shouldReceive('delete')
            ->once()
            ->andReturn(true);

        $this->assertTrue($repo->delete($group));
    }

    public function test_delete_when_group_is_not_saved(): void
    {
        $repo = $this->makeRepository();

        $group = $this->makeGroup();
        $group->exists = true;
        $group->shouldReceive('users->detach')->andReturnNull();
        $group->shouldReceive('delete')
            ->once()
            ->andReturn(true);

        $this->assertTrue($repo->delete($group));
    }

    public function test_add_user(): void
    {
        $repo = $this->makeRepository();

        $user = $this->makeUser();
        $group = $this->makeGroup();
        $group->shouldReceive('addUser')
            ->once()
            ->andReturnSelf();

        $this->assertEquals($group, $repo->addUser($group, $user));
    }

    public function test_except_user(): void
    {
        $repo = $this->makeRepository();

        $user = $this->makeUser();
        $group = $this->makeGroup();
        $group->shouldReceive('exceptUser')
            ->once()
            ->andReturnSelf();

        $this->assertEquals($group, $repo->exceptUser($group, $user));
    }

    /**
     * getRepository
     *
     * @param null $model
     *
     * @return UserGroupRepository&MockInterface
     */
    protected function makeRepository()
    {
        /** @var UserGroupRepository&MockInterface $repo */
        $repo = Mockery::mock(UserGroupRepository::class);
        $repo->makePartial();

        return $repo;
    }

    /**
     * makeUser
     *
     * @return User&MockInterface
     */
    private function makeUser()
    {
        return Mockery::mock(User::class);
    }

    /**
     * makeGroup
     *
     * @return UserGroup&MockInterface
     */
    private function makeGroup()
    {
        return Mockery::mock(UserGroup::class);
    }

    /**
     * makeQuery
     *
     * @return Builder&MockInterface
     */
    private function makeQuery()
    {
        return Mockery::mock(Builder::class);
    }
}
