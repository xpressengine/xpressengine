<?php

/**
 * Class UserProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\User;

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Builder;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\User\Events\UserRetrievedEvent;
use Xpressengine\User\Repositories\UserRepositoryInterface;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserInterface;
use Xpressengine\User\UserProvider;

/**
 * Class UserProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserProviderTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_retrieve_by_credentials_returns_user(): void
    {
        $user = $this->getUser();
        $query = $this->makeQuery();

        $query->shouldReceive('where')
            ->once()
            ->with('id', 1)
            ->andReturnSelf();
        $query->shouldReceive('first')
            ->once()
            ->andReturn($user);

        $user->shouldReceive('newQuery')
            ->once()
            ->andReturn($query);

        $user->id = 1;

        $credentials = [
            'id' => 1,
            'password' => 'foo',
        ];

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($user);

        /** @var Dispatcher&MockInterface $dispatcher */
        $dispatcher = $provider->dispatcher;
        $dispatcher->shouldReceive('dispatch')->once();

        $this->assertEquals($user, $provider->retrieveByCredentials($credentials));
    }

    public function test_retrieves_user_by_email()
    {
        $email = 'foo@xpressengine.com';
        $user = $this->getUser();
        $query = $this->makeQuery();

        $validator = function ($callback) use ($query, $email) {
            $query->shouldReceive('where')
                ->once()
                ->with('address', $email)
                ->andReturnSelf();
            $callback($query);

            return true;
        };

        $query->shouldReceive('whereHas')
            ->once()
            ->with('emails', m::on($validator))
            ->andReturnSelf();
        $query->shouldReceive('first')
            ->once()
            ->andReturn($user);

        $user->shouldReceive('newQuery')
            ->once()
            ->andReturn($query);

        $user->id = 1;

        $credentials = [
            'email' => $email,
            'id' => 1,
            'password' => 'foo',
        ];

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($user);

        /** @var Dispatcher&MockInterface $dispatcher */
        $dispatcher = $provider->dispatcher;
        $dispatcher->shouldReceive('dispatch')->once();

        $this->assertEquals($user, $provider->retrieveByCredentials($credentials));
    }

    public function test_retrieves_user_by_login_id(): void
    {
        $user = $this->getUser();
        $query = $this->makeQuery();

        $user->shouldReceive('newQuery')
            ->once()
            ->andReturn($query);

        $user->id = 1;

        $credentials = [
            'email' => 'foo',
            'id' => 1,
            'password' => 'foo',
        ];

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($user);

        /** @var Dispatcher&MockInterface $dispatcher */
        $dispatcher = $provider->dispatcher;
        $dispatcher->shouldReceive('dispatch')->once();

        $query->shouldReceive('where')
            ->once()
            ->with('login_id', $credentials['email'])
            ->andReturnSelf();
        $query->shouldReceive('first')
            ->once()
            ->andReturn($user);

        /** @var UserHandler&MockInterface $handler */
        $handler = m::mock(UserHandler::class);
        $handler->shouldReceive('isUseLoginId')
            ->once()
            ->andReturn(true);

        $container = new Container();
        $container->instance(UserHandler::class, $handler);

        $previous = Container::getInstance();

        Container::setInstance($container);

        try {
            $this->assertEquals($user, $provider->retrieveByCredentials($credentials));
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_listener_replaces_user_on_email_mismatch(): void
    {
        $credentials = [
            'email' => 'member@example.org',
            'id' => '7',
            'status' => 'activated',
        ];

        $candidate = $this->getUser();
        $candidate->id = 7;
        $candidate->status = 'activated';

        $replacement = $this->getUser();
        $query = $this->makeQuery();
        $query->shouldReceive('whereHas')
            ->once()
            ->andReturnSelf();
        $query->shouldReceive('first')
            ->once()
            ->andReturn($candidate);
        $candidate->shouldReceive('newQuery')
            ->once()
            ->andReturn($query);

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($candidate);

        /** @var Dispatcher&MockInterface $dispatcher */
        $dispatcher = $provider->dispatcher;
        $dispatcher->shouldReceive('dispatch')
            ->once()
            ->andReturnUsing(
                function (UserRetrievedEvent $event) use ($credentials, $replacement) {
                    $this->assertNull($event->user);
                    $this->assertSame($credentials, $event->credentials);

                    $event->user = $replacement;
                },
            );

        $this->assertSame($replacement, $provider->retrieveByCredentials($credentials));
    }

    public function test_filters_by_status_and_ignores_passwords(): void
    {
        $user = $this->getUser();
        $query = $this->makeQuery();
        $query->shouldReceive('whereIn')
            ->once()
            ->with('status', ['activated'])
            ->andReturnSelf();
        $query->shouldReceive('first')
            ->once()
            ->andReturn($user);
        $user->shouldReceive('newQuery')
            ->once()
            ->andReturn($query);

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($user);
        /** @var Dispatcher&MockInterface $dispatcher */
        $dispatcher = $provider->dispatcher;
        $dispatcher->shouldReceive('dispatch')->once();

        $this->assertSame($user, $provider->retrieveByCredentials([
            'status' => 'activated',
            'password_confirmation' => 'ignored',
        ]));
    }

    /**
     * @return UserProvider&MockInterface
     */
    protected function getProvider($model = 'UserModel', $hasher = null, $dispatcher = null)
    {
        if ($hasher === null) {
            $hasher = $this->getHasher();
        }

        if ($dispatcher === null) {
            /** @var Dispatcher&MockInterface $dispatcher */
            $dispatcher = m::mock('Illuminate\Contracts\Events\Dispatcher');
        }

        /** @var UserProvider&MockInterface $provider */
        $provider = m::mock(
            UserProvider::class,
            [
                $hasher,
                $model,
                $dispatcher,
            ],
        );

        $provider->makePartial();

        return $provider;
    }

    /**
     * getHasher
     *
     * @return Hasher&MockInterface
     */
    protected function getHasher()
    {
        return m::mock('Illuminate\Contracts\Hashing\Hasher');
    }

    /**
     * getRepo
     *
     * @return UserRepositoryInterface&MockInterface
     */
    protected function getRepo()
    {
        return m::mock('\Xpressengine\User\Repositories\UserRepositoryInterface');
    }

    /**
     * @return UserInterface&Authenticatable&MockInterface
     */
    private function getUser()
    {
        return m::mock(UserInterface::class, Authenticatable::class);
    }

    /**
     * makeQuery
     *
     * @return Builder&MockInterface
     */
    private function makeQuery()
    {
        return m::mock('\Illuminate\Database\Eloquent\Builder');
    }
}
