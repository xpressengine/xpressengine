<?php

/**
 * Class PendingEmailRepositoryTest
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
use Xpressengine\User\Models\PendingEmail;
use Xpressengine\User\Models\User;
use Xpressengine\User\Repositories\PendingEmailRepository;

/**
 * Class PendingEmailRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PendingEmailRepositoryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_create_pending_email()
    {
        $data = [
            'foo' => 'foo',
        ];

        $repo = $this->makeRepository();

        $user = $this->makeUser();

        $email = $this->makeEmail();
        $self = $this;

        $relation = Mockery::mock('\Illuminate\Database\Eloquent\Relations\HasOne');

        $relation->shouldReceive('create')
            ->with(Mockery::on(function ($d) use ($self) {
                $self->assertArrayHasKey('confirmation_code', $d);

                return true;
            }))
            ->once()
            ->andReturn($email);

        $user->shouldReceive('pendingEmail')
            ->once()
            ->andReturn($relation);

        /** @var PendingEmailRepository $repo */
        /** @var User $user */
        $this->assertEquals($email, $repo->create($user, $data));
    }

    public function test_find_by_user_id(): void
    {
        $userId = '123';
        $repo = $this->makeRepository();

        $email = $this->makeEmail();
        $email->shouldReceive('newQuery')
            ->once()
            ->andReturnSelf();
        $email->shouldReceive('where')
            ->once()
            ->with('user_id', $userId)
            ->andReturnSelf();
        $email->shouldReceive('first')
            ->once()
            ->withNoArgs()
            ->andReturnSelf();

        $repo->shouldReceive('createModel')->andReturn($email);

        /** @var PendingEmailRepository $repo */
        /** @var User $user */
        $this->assertEquals($email, $repo->findByUserId($userId));
    }

    public function test_find_by_address(): void
    {
        $address = 'email@address.com';
        $expected = 'foo';
        $repo = $this->makeRepository();

        $email = $this->makeEmail();
        $email->shouldReceive('newQuery')
            ->once()
            ->andReturnSelf();
        $email->shouldReceive('where')
            ->once()
            ->with('address', $address)
            ->andReturnSelf();
        $email->shouldReceive('first')
            ->once()
            ->withNoArgs()
            ->andReturn($expected);

        $repo->shouldReceive('createModel')->andReturn($email);

        /** @var PendingEmailRepository $repo */
        /** @var User $user */
        $this->assertEquals($expected, $repo->findByAddress($address));
    }

    public function test_delete_by_user_ids(): void
    {
        $userId = '123';
        $repo = $this->makeRepository();

        $email = $this->makeEmail();
        $email->shouldReceive('newQuery')
            ->once()
            ->andReturnSelf();
        $email->shouldReceive('whereIn')
            ->once()
            ->with('user_id', ['123'])
            ->andReturnSelf();
        $email->shouldReceive('delete')
            ->once()
            ->withNoArgs()
            ->andReturn(2);

        $repo->shouldReceive('createModel')->andReturn($email);

        /** @var PendingEmailRepository $repo */
        /** @var User $user */
        $this->assertEquals(2, $repo->deleteByUserIds($userId));
    }

    /**
     * getRepository
     *
     * @param null $model
     *
     * @return MockInterface
     */
    protected function makeRepository()
    {
        $repo = Mockery::mock(PendingEmailRepository::class)->makePartial();

        return $repo;
    }

    /**
     * makeUser
     *
     * @return MockInterface
     */
    private function makeUser()
    {
        return Mockery::mock(User::class);
    }

    /**
     * makeEmail
     *
     * @return MockInterface
     */
    private function makeEmail()
    {
        return Mockery::mock(PendingEmail::class);
    }
}
