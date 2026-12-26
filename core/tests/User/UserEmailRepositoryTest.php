<?php

/**
 * Class UserEmailRepositoryTest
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
use Xpressengine\User\Exceptions\CannotDeleteMainEmailOfUserException;
use Xpressengine\User\Models\User;
use Xpressengine\User\Models\UserEmail;
use Xpressengine\User\Repositories\UserEmailRepository;

/**
 * Class UserEmailRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserEmailRepositoryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_create_user_email(): void
    {
        $data = [
            'foo' => 'foo',
        ];

        $repo = $this->makeRepository();

        $user = $this->makeUser();
        $user->shouldReceive('getId')->andReturn('identifier');

        $email = $this->makeEmail();
        $email->shouldReceive('create')
            ->with([
                'foo' => 'foo',
                'user_id' => 'identifier',
            ])
            ->once()
            ->andReturnSelf();

        $repo->shouldReceive('createModel')->andReturn($email);

        /** @var UserEmailRepository $repo */
        /** @var User $user */
        $this->assertEquals($email, $repo->create($user, $data));
    }

    public function test_find_by_user_id(): void
    {
        $userId = '123';
        $emails = ['foo'];
        $repo = $this->makeRepository();

        $email = $this->makeEmail();
        $email->shouldReceive('newQuery')
            ->once()
            ->andReturnSelf();
        $email->shouldReceive('where')
            ->once()
            ->with('user_id', $userId)
            ->andReturnSelf();
        $email->shouldReceive('get')
            ->once()
            ->withNoArgs()
            ->andReturn($emails);

        $repo->shouldReceive('createModel')->andReturn($email);

        /** @var UserEmailRepository $repo */
        /** @var User $user */
        $this->assertEquals($emails, $repo->findByUserId($userId));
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

        /** @var UserEmailRepository $repo */
        /** @var User $user */
        $this->assertEquals($expected, $repo->findByAddress($address));
    }

    public function test_delete_when_email_is_main_email(): void
    {
        $this->expectException(CannotDeleteMainEmailOfUserException::class);

        $user = $this->makeUser();
        $user->shouldReceive('hasMacro')->andReturn(false);
        $user->shouldReceive('getAttribute')
            ->with('email')
            ->once()
            ->andReturn('foo@email.com');

        $repo = $this->makeRepository();

        $email = $this->makeEmail();
        $email->shouldReceive('hasMacro')->andReturn(false);
        $email->shouldReceive('getAttribute')
            ->with('user')
            ->once()
            ->andReturn($user);
        // $email->shouldReceive('delete')->once()->withNoArgs()->andReturn(2);
        $email->shouldReceive('getAddress')
            ->once()
            ->withNoArgs()
            ->andReturn('foo@email.com');

        /** @var UserEmailRepository $repo */
        $repo->delete($email);
    }

    public function test_delete_user_email(): void
    {
        $user = $this->makeUser();
        $user->shouldReceive('hasMacro')->andReturn(false);
        $user->shouldReceive('getAttribute')
            ->with('email')
            ->once()
            ->andReturn('foo@email.com');

        $repo = $this->makeRepository();

        $email = $this->makeEmail();
        $email->shouldReceive('hasMacro')->andReturn(false);
        $email->shouldReceive('getAttribute')
            ->with('user')
            ->once()
            ->andReturn($user);
        $email->shouldReceive('delete')
            ->once()
            ->withNoArgs()
            ->andReturn(2);
        $email->shouldReceive('getAddress')
            ->once()
            ->withNoArgs()
            ->andReturn('bar@email.com');

        /** @var UserEmailRepository $repo */
        $repo->delete($email);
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

        /** @var UserEmailRepository $repo */
        /** @var User $user */
        $this->assertEquals(2, $repo->deleteByUserIds($userId));
    }

    /**
     * getRepository
     *
     * @param null $model
     *
     * @return UserEmailRepository&MockInterface
     */
    protected function makeRepository()
    {
        /** @var UserEmailRepository&MockInterface $repo */
        $repo = Mockery::mock('\Xpressengine\User\Repositories\UserEmailRepository');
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
        return Mockery::mock('\Xpressengine\User\Models\User');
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
}
