<?php

/**
 * Class GuardTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\User;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Session\Session;
use Illuminate\Cookie\CookieJar;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Xpressengine\User\Guard;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Models\User;

/**
 * Class GuardTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GuardTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_check_authenticates_assigned_user(): void
    {
        /** @var User&MockInterface $user */
        $user = m::mock(User::class);
        $user->shouldReceive('getStatus')->andReturn(User::STATUS_ACTIVATED);
        $mock = $this->getGuard();
        $mock->setUser($user);

        $this->assertTrue($mock->check());
        $this->assertFalse($mock->guest());
    }

    public function test_denied_user_loses_member_and_admin_session(): void
    {
        $guard = $this->getGuard();
        $guard->setCookieJar(new \Illuminate\Cookie\CookieJar);
        $session = $guard->getSession();
        $session->shouldReceive('remove')->once()->with($guard->getName());
        $session->shouldReceive('remove')->once()->with('auth.admin');
        $user = m::mock(User::class);
        $user->shouldReceive('getStatus')->andReturn(User::STATUS_DENIED);
        $guard->setUser($user);

        self::assertFalse($guard->check());
        self::assertNull($guard->id());
        self::assertInstanceOf(Guest::class, $guard->user());
    }

    public function test_admin_hash_supersedes_legacy_and_refreshes_only_on_success(): void
    {
        $session = $this->createMock(Session::class);
        $session->method('get')->willReturn(false);
        $session->expects(self::once())->method('put')->with('auth.admin', self::greaterThan(time()));
        $hash = password_hash('secondary', PASSWORD_BCRYPT, ['cost' => 4]);
        $guard = new Guard('xe', $this->createStub(UserProvider::class), $session, [
            'session' => 'auth.admin',
            'expire' => 30,
            'password_hash' => $hash,
            'password' => 'previous',
        ]);

        self::assertFalse($guard->attemptAdminAuth([]));
        self::assertFalse($guard->attemptAdminAuth(['password' => []]));
        self::assertFalse($guard->attemptAdminAuth(['password' => 'previous']));
        self::assertFalse($guard->attemptAdminAuth(['password' => $hash]));
        self::assertTrue($guard->attemptAdminAuth(['password' => 'secondary']));
    }

    public function test_legacy_admin_password_works_only_without_a_configured_hash(): void
    {
        $session = $this->createMock(Session::class);
        $session->method('get')->willReturn(false);
        $session->expects(self::once())->method('put');

        foreach (['', 'invalid', false, null] as $hash) {
            $guard = new Guard('xe', $this->createStub(UserProvider::class), $session, [
                'session' => 'auth.admin',
                'expire' => 30,
                'password_hash' => $hash,
                'password' => 'legacy',
            ]);

            self::assertFalse($guard->attemptAdminAuth(['password' => 'wrong']));
            self::assertSame($hash === null, $guard->attemptAdminAuth(['password' => 'legacy']));
        }
    }

    public function test_user_returns_cached_user(): void
    {
        /** @var User&MockInterface $user */
        $user = m::mock(User::class);
        $user->shouldReceive('getStatus')->andReturn(User::STATUS_ACTIVATED);
        $mock = $this->getGuard();
        $mock->setUser($user);

        $this->assertEquals($user, $mock->user());
    }

    public function test_user_returns_guest_without_session(): void
    {
        $mock = $this->getGuard();
        /** @var Session&MockInterface $session */
        $session = $mock->getSession();
        $session->shouldReceive('get')
            ->once()
            ->andReturn(null);

        $this->assertInstanceOf(Guest::class, $mock->user());
    }

    public function test_user_caches_retrieved_user(): void
    {
        $mock = $this->getGuard();
        /** @var Session&MockInterface $session */
        $session = $mock->getSession();
        $session->shouldReceive('get')
            ->once()
            ->andReturn(1);

        /** @var User&MockInterface $user */
        $user = m::mock(User::class);
        $user->shouldReceive('getStatus')->andReturn(User::STATUS_ACTIVATED);
        /** @var UserProvider&MockInterface $provider */
        $provider = $mock->getProvider();
        $provider->shouldReceive('retrieveById')
            ->once()
            ->with(1)
            ->andReturn($user);

        $this->assertEquals($user, $mock->user());
        $this->assertEquals($user, $mock->getUser());
    }

    public function test_id_returns_assigned_user_identifier(): void
    {
        /** @var User&MockInterface $user */
        $user = m::mock(User::class);
        $user->shouldReceive('getStatus')->andReturn(User::STATUS_ACTIVATED);
        $user->shouldReceive('getAuthIdentifier')
            ->once()
            ->andReturn(1);

        $mock = $this->getGuard();
        $mock->setUser($user);

        $this->assertEquals(1, $mock->id());
    }

    public function test_id_returns_null_without_user(): void
    {
        $mock = $this->getGuard();
        /** @var Session&MockInterface $session */
        $session = $mock->getSession();
        $session->shouldReceive('get')
            ->once()
            ->andReturn(null);

        $this->assertEquals(null, $mock->id());
    }

    public function test_logout_clears_session_token_and_cookie(): void
    {
        list($session, $provider, $adminAuth, $request) = $this->getMocks();

        $mock = $this->getMockBuilder(Guard::class)
            ->onlyMethods(['clearUserDataFromStorage'])
            ->setConstructorArgs([
                'xe',
                $provider,
                $session,
                $adminAuth,
                $request,
            ])
            ->getMock();

        $mock->setCookieJar(new CookieJar);

        /** @var Authenticatable&MockInterface $user */
        $user = m::mock(Authenticatable::class);
        $user->shouldReceive('setRememberToken');

        $mock->expects($this->once())
            ->method('clearUserDataFromStorage')
            ->willReturn(null);

        /** @var m\MockInterface $session */
        $session->shouldReceive('remove')
            ->once()
            ->with('auth.admin')
            ->andReturnNull();

        $provider->shouldReceive('updateRememberToken');

        $mock->setUser($user);
        $mock->logout();

        $this->assertNull($mock->getUser());
        $this->assertFalse($mock->hasUser());
        $this->assertFalse($mock->check());
        $this->assertNull($mock->id());
        $this->assertInstanceOf(Guest::class, $mock->user());
    }

    protected function getGuard()
    {
        list($session, $provider, $adminAuth, $request) = $this->getMocks();

        return new Guard('xe', $provider, $session, $adminAuth, $request);
    }

    /**
     * @return array{
     *     0: Session&MockInterface,
     *     1: UserProvider&MockInterface,
     *     2: array{
     *         session: string,
     *         expire: int,
     *         password: string
     *     },
     *     3: Request
     * }
     */
    protected function getMocks()
    {
        /** @var Session&MockInterface $session */
        $session = m::mock(Session::class);
        /** @var UserProvider&MockInterface $provider */
        $provider = m::mock(UserProvider::class);

        return [
            $session,
            $provider,
            [
                'session' => 'auth.admin',
                'expire' => 30,
                'password' => 'password',
            ],
            Request::create('/', 'GET'),
        ];
    }
}
