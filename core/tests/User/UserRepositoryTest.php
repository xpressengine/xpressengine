<?php

/**
 * Class UserRepositoryTest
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
use Xpressengine\User\Models\UserEmail;
use Xpressengine\User\Repositories\UserRepository;

/**
 * Class UserRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserRepositoryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_create_with_password(): void
    {
        $data = [
            'foo' => 'foo',
            'password' => 'secret',
        ];

        $repo = $this->makeRepository();

        $user = $this->makeUser();

        $user->shouldReceive('freshTimestamp')
            ->once()
            ->andReturn('timestamp');

        $data2 = [
            'foo' => 'foo',
            'password' => 'secret',
            'password_updated_at' => 'timestamp',
        ];

        $user->shouldReceive('fill')
            ->once()
            ->with($data2)
            ->andReturnSelf();
        $user->shouldReceive('save')
            ->once()
            ->andReturnTrue();

        $repo->shouldReceive('createModel')->andReturn($user);

        /** @var User $user */
        /** @var UserRepository $repo */
        $this->assertEquals($user, $repo->create($data));
    }

    public function test_create_without_password(): void
    {
        $data = [
            'foo' => 'foo',
        ];

        $repo = $this->makeRepository();

        $user = $this->makeUser();

        $user->shouldReceive('fill')
            ->once()
            ->with($data)
            ->andReturnSelf();
        $user->shouldReceive('save')
            ->once()
            ->andReturnTrue();

        $repo->shouldReceive('createModel')->andReturn($user);

        /** @var User $user */
        /** @var UserRepository $repo */
        $this->assertEquals($user, $repo->create($data));
    }

    public function test_update_without_password(): void
    {
        $data = [
            'foo' => 'foo',
        ];

        $repo = $this->makeRepository();

        $user = $this->makeUser();

        $user->shouldReceive('isDirty')
            ->once()
            ->with('password')
            ->andReturn(false);
        $user->shouldReceive('update')
            ->once()
            ->with($data)
            ->andReturn(false);

        $repo->shouldReceive('createModel')->andReturn($user);

        /** @var User $user */
        /** @var UserRepository $repo */
        $this->assertEquals($user, $repo->update($user, $data));
    }

    public function test_update_with_same_password(): void
    {
        $data = [
            'foo' => 'foo',
            'password' => 'secret',
        ];

        $repo = $this->makeRepository();

        $user = $this->makeUser();
        $user->shouldReceive('hasMacro')->andReturn(false);
        $user->shouldReceive('getAttribute')
            ->with('password')
            ->once()
            ->andReturn('secret');

        $user->shouldReceive('isDirty')
            ->once()
            ->with('password')
            ->andReturn(false);
        $user->shouldReceive('update')
            ->once()
            ->with($data)
            ->andReturnSelf();

        $repo->shouldReceive('createModel')->andReturn($user);

        /** @var User $user */
        /** @var UserRepository $repo */
        $this->assertEquals($user, $repo->update($user, $data));
    }

    public function test_update_with_different_password(): void
    {
        $data = [
            'foo' => 'foo',
            'password' => 'secret',
        ];

        $repo = $this->makeRepository();

        $user = $this->makeUser();

        $user->shouldReceive('hasMacro')->andReturn(false);
        $user->shouldReceive('getAttribute')
            ->once()
            ->andReturn('secret2');

        $user->shouldReceive('isDirty')
            ->once()
            ->with('password')
            ->andReturn(false);

        $data2 = [
            'foo' => 'foo',
            'password' => 'secret',
            'password_updated_at' => 'timestamp',
        ];

        $user->shouldReceive('freshTimestamp')
            ->once()
            ->andReturn('timestamp');
        $user->shouldReceive('update')
            ->once()
            ->with($data2)
            ->andReturnSelf();

        $repo->shouldReceive('createModel')->andReturn($user);

        /** @var User $user */
        /** @var UserRepository $repo */
        $this->assertEquals($user, $repo->update($user, $data));
    }

    public function test_find_by_email()
    {
        $repo = $this->makeRepository();

        $user = $this->makeUser();

        $query = $this->makeQuery();

        $validator = function ($callable) use ($query) {
            $callable($query);

            return true;
        };

        $query->shouldReceive('whereHas')
            ->with('emails', Mockery::on($validator))
            ->andReturnSelf();
        $query->shouldReceive('first')
            ->once()
            ->andReturn($user);
        $query->shouldReceive('where')
            ->once()
            ->with('address', 'foo@email.com')
            ->andReturnSelf();

        $user->shouldReceive('newQuery')
            ->once()
            ->andReturn($query);

        $repo->shouldReceive('createModel')->andReturn($user);

        $this->assertEquals($user, $repo->findByEmail('foo@email.com'));
    }

    public function test_search_by_email_prefix()
    {
        $repo = $this->makeRepository();

        $user = $this->makeUser();

        $query = $this->makeQuery();

        $validator = function ($callable) use ($query) {
            $callable($query);

            return true;
        };

        $query->shouldReceive('whereHas')
            ->with('emails', Mockery::on($validator))
            ->andReturnSelf();
        $query->shouldReceive('get')
            ->once()
            ->andReturn($user);
        $query->shouldReceive('where')
            ->once()
            ->with('address', 'like', 'foo@%')
            ->andReturnSelf();

        $user->shouldReceive('newQuery')
            ->once()
            ->andReturn($query);

        $repo->shouldReceive('createModel')->andReturn($user);

        $this->assertEquals($user, $repo->searchByEmailPrefix('foo'));
    }

    /**
     * getRepository
     *
     * @param null $model
     *
     * @return UserRepository&MockInterface
     */
    protected function makeRepository()
    {
        /** @var UserRepository&MockInterface $repo */
        $repo = Mockery::mock('\Xpressengine\User\Repositories\UserRepository');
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
     * makeEmail
     *
     * @return UserEmail&MockInterface
     */
    private function makeEmail()
    {
        return Mockery::mock('\Xpressengine\User\Models\UserEmail');
    }

    /**
     * makeQuery
     *
     * @return Builder&MockInterface
     */
    private function makeQuery()
    {
        return Mockery::mock('\Illuminate\Database\Eloquent\Builder');
    }
}
