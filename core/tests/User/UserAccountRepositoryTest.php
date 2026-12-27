<?php

/**
 * Class UserAccountRepositoryTest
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
use Xpressengine\User\Models\User;
use Xpressengine\User\Repositories\UserAccountRepository;

/**
 * Class UserAccountRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserAccountRepositoryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_create_user_account(): void
    {
        $data = [
            'foo' => 'foo',
        ];

        $repo = $this->makeRepository();

        $user = $this->makeUser();

        $account = $this->makeAccount();
        $account->shouldReceive('create')
            ->withArgs([$data])
            ->once()
            ->andReturn($account);

        $accounts = Mockery::mock('\Illuminate\Database\Eloquent\Relations\HasOne');
        $accounts->shouldReceive('save')
            ->with($account)
            ->andReturn($user);

        $user->shouldReceive('accounts')
            ->once()
            ->andReturn($accounts);

        $repo->shouldReceive('createModel')->andReturn($account);

        /** @var UserAccountRepository $repo */
        /** @var User $user */
        $this->assertEquals($account, $repo->create($user, $data));
    }

    public function test_find_by_user_id(): void
    {
        $userId = '123';
        $accounts = ['foo'];
        $repo = $this->makeRepository();

        $account = $this->makeAccount();
        $account->shouldReceive('newQuery')
            ->once()
            ->andReturnSelf();
        $account->shouldReceive('where')
            ->once()
            ->with('user_id', $userId)
            ->andReturnSelf();
        $account->shouldReceive('get')
            ->once()
            ->withNoArgs()
            ->andReturn($accounts);

        $repo->shouldReceive('createModel')->andReturn($account);

        /** @var UserAccountRepository $repo */
        /** @var User $user */
        $this->assertEquals($accounts, $repo->findByUserId($userId));
    }

    public function test_delete_by_user_ids(): void
    {
        $userId = '123';
        $repo = $this->makeRepository();

        $account = $this->makeAccount();
        $account->shouldReceive('newQuery')
            ->once()
            ->andReturnSelf();
        $account->shouldReceive('whereIn')
            ->once()
            ->with('user_id', ['123'])
            ->andReturnSelf();
        $account->shouldReceive('delete')
            ->once()
            ->withNoArgs()
            ->andReturn(1);

        $repo->shouldReceive('createModel')->andReturn($account);

        /** @var UserAccountRepository $repo */
        /** @var User $user */
        $this->assertEquals(1, $repo->deleteByUserIds($userId));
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
        $repo = Mockery::mock('\Xpressengine\User\Repositories\UserAccountRepository')
            ->makePartial();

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
     * makeAccount
     *
     * @return MockInterface
     */
    private function makeAccount()
    {
        return Mockery::mock('\Xpressengine\User\Models\UserAccount');
    }
}
