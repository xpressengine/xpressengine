<?php

/**
 * Class LoginRehashTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Events\UserPasswordResettingEvent;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Passwords\PasswordBroker as ResetPasswordBroker;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use Xpressengine\User\Models\User;

/**
 * Class LoginRehashTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LoginRehashTest extends TestCase
{
    use DatabaseTransactions;

    private string $id;

    private string $originalHash;

    private array $credentials;

    public function test_login_rehash_keeps_password_age(): void
    {
        $guard = Auth::guard('web');

        $this->assertFalse($guard->attempt(['password' => 'wrong'] + $this->credentials));
        $this->assertSame($this->originalHash, User::findOrFail($this->id)->password);
        $this->assertSame(0, $this->loginCount());

        $this->assertTrue($guard->attempt($this->credentials));

        $user = User::findOrFail($this->id);

        $this->assertNotSame($this->originalHash, $user->password);
        $this->assertFalse(Hash::needsRehash($user->password));
        $this->assertTrue(Hash::check($this->credentials['password'], $user->password));
        $this->assertSame(
            '2024-03-14 09:26:53',
            $user->password_updated_at->toDateTimeString(),
        );
        $this->assertSame(1, $this->loginCount());

        $guard->logout();

        $this->assertTrue($guard->attempt($this->credentials));
        $this->assertSame($user->password, User::findOrFail($this->id)->password);
        $this->assertSame(2, $this->loginCount());
    }

    public function test_disabled_rehash_keeps_old_hash(): void
    {
        config(['hashing.rehash_on_login' => false]);

        $this->assertTrue(Auth::guard('web')->attempt($this->credentials));
        $this->assertSame($this->originalHash, User::findOrFail($this->id)->password);
        $this->assertSame(1, $this->loginCount());
    }

    public function test_old_reset_token_leaves_new_token_valid(): void
    {
        /** @var ResetPasswordBroker $broker */
        $broker = Password::broker();
        $email = $this->credentials['email'];
        /** @var User $user */
        $user = $broker->getUser(['email' => $email]);

        $oldToken = $broker->createToken($user);
        $newToken = $broker->createToken($user);

        $this->post(
            '/auth/password',
            [
                'email' => $email,
                'token' => $oldToken,
                'password' => 'Reset!42Secure',
                'password_confirmation' => 'Reset!42Secure',
            ],
        )
            ->assertSessionHas('alert.message', xe_trans('xe::msgTokenIsInvalid'))
            ->assertSessionHas('_old_input', ['email' => $email]);

        self::assertGuest();
        self::assertSame($this->originalHash, $user->fresh()->password);
        self::assertTrue($broker->tokenExists($user, $newToken));
    }

    public function test_reset_token_respects_configured_expiry(): void
    {
        $issuedAt = $this->freezeSecond();
        /** @var ResetPasswordBroker $broker */
        $broker = Password::broker();
        /** @var User $user */
        $user = $broker->getUser(['email' => $this->credentials['email']]);
        $token = $broker->createToken($user);

        $expiresAt = $issuedAt->copy()
            ->addMinutes(config('auth.passwords.users.expire'));

        $this->travelTo($expiresAt->copy()->subSecond());

        $this->assertTrue($broker->tokenExists($user, $token));

        $this->travelTo($expiresAt->addSecond());

        $this->assertFalse($broker->tokenExists($user, $token));

        Event::listen(PasswordReset::class, function (): void {
            $this->fail('An expired token must not dispatch PasswordReset.');
        });

        $this->post(
            '/auth/password',
            [
                'email' => $this->credentials['email'],
                'token' => $token,
                'password' => 'Reset!42Secure',
                'password_confirmation' => 'Reset!42Secure',
            ],
        )->assertSessionHas('alert.message', xe_trans('xe::msgTokenIsInvalid'));

        $this->assertSame($this->originalHash, $user->fresh()->password);
    }

    #[TestWith([true], 'automatic login')]
    #[TestWith([false], 'manual login')]
    public function test_verified_email_reset_updates_password_age(bool $autoLogin): void
    {
        config(['xe.user.registrationAutoLogin' => $autoLogin]);

        $email = $this->credentials['email'];
        /** @var ResetPasswordBroker $broker */
        $broker = Password::broker();
        /** @var User $user */
        $user = $broker->getUser(['email' => $email]);

        $this->assertSame($email, $user->getEmailForPasswordReset());

        $password = 'Reset!42Secure';

        $credentials = [
            'email' => $email,
            'token' => $broker->createToken($user),
            'password' => $password,
            'password_confirmation' => $password,
        ];

        $events = [];
        Event::listen(
            [
                UserPasswordResettingEvent::class,
                PasswordReset::class,
                Login::class,
                Authenticated::class,
            ],
            function ($event) use (&$events, $password): void {
                $events[] = $event::class;

                if ($event instanceof PasswordReset) {
                    $this->assertSame($this->id, $event->user->getAuthIdentifier());
                    $this->assertTrue(Hash::check($password, User::findOrFail($this->id)->password));
                }
            },
        );

        $this->post('/auth/password', $credentials)
            ->assertSessionHas(
                'status',
                PasswordBroker::PASSWORD_RESET,
            );

        $expected = [
            UserPasswordResettingEvent::class,
            PasswordReset::class,
        ];

        if ($autoLogin) {
            $expected[] = Login::class;
            $expected[] = Authenticated::class;
        }

        $this->assertSame($expected, $events);

        $saved = User::findOrFail($this->id);

        $this->assertTrue(Hash::check($password, $saved->password));
        $this->assertFalse(Hash::check($this->credentials['password'], $saved->password));
        $this->assertFalse(Hash::needsRehash($saved->password));
        $this->assertTrue($saved->password_updated_at->greaterThan($user->password_updated_at));

        if ($autoLogin) {
            $this->assertAuthenticatedAs($saved);
        } else {
            $this->assertGuest();
        }

        $this->assertSame($autoLogin ? 1 : 0, $this->loginCount());

        $this->assertDatabaseMissing('user_password_resets', ['email' => $email]);

        $this->assertSame(PasswordBroker::INVALID_TOKEN, Password::broker()->reset($credentials, function () {
            $this->fail('A used token must not allow a second password reset.');
        }));
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'hashing.driver' => 'bcrypt',
            'hashing.bcrypt.rounds' => 5,
            'hashing.rehash_on_login' => true,
        ]);

        Hash::forgetDrivers();
        Auth::forgetGuards();

        request()->headers->set('User-Agent', 'XE test');
        request()->server->set('REMOTE_ADDR', '127.0.0.1');

        $this->id = (string) Str::uuid();

        $this->credentials = [
            'email' => $this->id.'@example.org',
            'password' => 'Original!73X',
            'status' => [
                User::STATUS_ACTIVATED,
            ],
        ];

        $this->originalHash = Hash::make($this->credentials['password'], ['rounds' => 4]);

        DB::table('user')->insert([
            'id' => $this->id,
            'login_id' => $this->id,
            'display_name' => 'Rehash test',
            'status' => User::STATUS_ACTIVATED,
            'password' => $this->originalHash,
            'password_updated_at' => '2024-03-14 09:26:53',
        ]);

        DB::table('user_email')->insert([
            'user_id' => $this->id,
            'address' => $this->credentials['email'],
        ]);
    }

    private function loginCount(): int
    {
        return DB::table('user_login_log')
            ->where('user_id', $this->id)
            ->count();
    }
}
