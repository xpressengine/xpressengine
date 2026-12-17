<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\User;

use Illuminate\Container\Container;
use Illuminate\Contracts\Hashing\Hasher;
use Mockery as m;
use Xpressengine\User\Events\UserRetrievedEvent;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserInterface;
use Xpressengine\User\UserProvider;

class UserProviderTest extends \PHPUnit\Framework\TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testRetrieveByCredentialsReturnsUser()
    {

        $user = $this->getUser();
        $query = $this->makeQuery();

        $query->shouldReceive('where')->once()->with('id', 1)->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn($user);

        $user->shouldReceive('newQuery')->once()->andReturn($query);
        $user->id = 1;

        $credentials = [
            'id' => 1,
            'password' => 'foo',
        ];

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($user);

        $provider->dispatcher->shouldReceive('dispatch')->once();
        $this->assertEquals($user, $provider->retrieveByCredentials($credentials));
    }

    public function testRetrieveByCredentialsWithEmailReturnsUser()
    {
        $email = 'foo@xpressengine.com';
        $user = $this->getUser();
        $query = $this->makeQuery();

        $validator = function ($callback) use ($query, $email) {
            $query->shouldReceive('where')->once()->with('address', $email)->andReturnSelf();
            $callback($query);

            return true;
        };

        $query->shouldReceive('whereHas')->once()->with('emails', m::on($validator))->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn($user);

        $user->shouldReceive('newQuery')->once()->andReturn($query);
        $user->id = 1;

        $credentials = [
            'email' => $email,
            'id' => 1,
            'password' => 'foo',
        ];

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($user);

        $provider->dispatcher->shouldReceive('dispatch')->once();
        $this->assertEquals($user, $provider->retrieveByCredentials($credentials));
    }

    public function testRetrieveByCredentialsWithLoginIdReturnsUser()
    {
        $user = $this->getUser();
        $query = $this->makeQuery();

        $user->shouldReceive('newQuery')->once()->andReturn($query);
        $user->id = 1;

        $credentials = [
            'email' => 'foo',
            'id' => 1,
            'password' => 'foo',
        ];

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($user);

        $provider->dispatcher->shouldReceive('dispatch')->once();
        $query->shouldReceive('where')->once()->with('login_id', $credentials['email'])->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn($user);

        $handler = m::mock(UserHandler::class);
        $handler->shouldReceive('isUseLoginId')->once()->andReturn(true);
        $container = new Container;
        $container->instance('xe.user', $handler);
        $previous = Container::getInstance();
        Container::setInstance($container);

        try {
            $this->assertEquals($user, $provider->retrieveByCredentials($credentials));
        } finally {
            Container::setInstance($previous);
        }
    }

    public function testListenerCanReplaceUserAfterEmailConditionsRejectTheMatch(): void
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
        $query->shouldReceive('whereHas')->once()->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn($candidate);
        $candidate->shouldReceive('newQuery')->once()->andReturn($query);

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($candidate);

        $provider->dispatcher->shouldReceive('dispatch')->once()->andReturnUsing(
            function (UserRetrievedEvent $event) use ($credentials, $replacement) {
                $this->assertNull($event->user);
                $this->assertSame($credentials, $event->credentials);
                $event->user = $replacement;
            },
        );

        $this->assertSame($replacement, $provider->retrieveByCredentials($credentials));
    }

    public function testStatusIsAListAndPasswordFieldsAreNotQueryConditions(): void
    {
        $user = $this->getUser();
        $query = $this->makeQuery();
        $query->shouldReceive('whereIn')->once()->with('status', ['activated'])->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn($user);
        $user->shouldReceive('newQuery')->once()->andReturn($query);

        $provider = $this->getProvider();
        $provider->shouldReceive('createModel')->andReturn($user);
        $provider->dispatcher->shouldReceive('dispatch')->once();

        $this->assertSame($user, $provider->retrieveByCredentials([
            'status' => 'activated',
            'password_confirmation' => 'ignored',
        ]));
    }

    protected function getProvider($model = 'UserModel', $hasher = null, $dispatcher = null)
    {
        if ($hasher === null) {
            $hasher = $this->getHasher();
        }

        if ($dispatcher === null) {
            $dispatcher = m::mock('Illuminate\Contracts\Events\Dispatcher');
        }

        /** @var Hasher $hasher */
        return m::mock(UserProvider::class, [
            $hasher,
            $model,
            $dispatcher,
        ])->makePartial();
    }

    /**
     * getHasher
     *
     * @return m\MockInterface
     */
    protected function getHasher()
    {
        return m::mock('Illuminate\Contracts\Hashing\Hasher');
    }

    /**
     * getRepo
     *
     * @return m\MockInterface
     */
    protected function getRepo()
    {
        return m::mock('\Xpressengine\User\Repositories\UserRepositoryInterface');
    }

    private function getUser()
    {
        return m::mock(UserInterface::class);
    }

    /**
     * makeQuery
     *
     * @return m\MockInterface
     */
    private function makeQuery()
    {
        return m::mock('\Illuminate\Database\Eloquent\Builder');
    }
}
