<?php

/**
 * Class AuthenticationTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\User\UserHandler;

/**
 * Class AuthenticationTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_email_registration_emits_created_user(): void
    {
        $registered = [];
        Event::listen(Registered::class, function (Registered $event) use (&$registered): void {
            $this->assertDatabaseHas(
                'user_email',
                [
                    'user_id' => $event->user->id,
                    'address' => $event->user->email,
                ],
            );

            $registered[] = $event->user;
        });

        $login = 'member'.Str::lower(Str::random(10));
        $user = app(UserHandler::class)->create([
            'login_id' => $login,
            'display_name' => $login,
            'email' => $login.'@example.org',
            'password' => 'Register!47Secure',
        ]);

        $this->assertSame([$user], $registered);
    }

    #[\PHPUnit\Framework\Attributes\TestWith([true])]
    #[\PHPUnit\Framework\Attributes\TestWith([false])]
    public function test_active_member_reset_respects_auto_login(bool $autoLogin): void
    {
        config(['xe.user.registrationAutoLogin' => $autoLogin]);
        $login = 'member'.Str::lower(Str::random(10));
        $user = app(UserHandler::class)->create([
            'login_id' => $login,
            'display_name' => $login,
            'email' => $login.'@example.org',
            'password' => 'Register!47Secure',
        ]);
        $password = 'Changed!73Secure';
        /** @var \Illuminate\Auth\Passwords\PasswordBroker $broker */
        $broker = \Illuminate\Support\Facades\Password::broker();
        $this->post(route('auth.password.update'), [
            'email' => $user->email,
            'token' => $broker->createToken($user),
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasNoErrors()->assertRedirect($autoLogin ? '/' : route('login'));

        self::assertTrue(\Illuminate\Support\Facades\Hash::check($password, $user->fresh()->getAuthPassword()));

        if ($autoLogin) {
            $this->assertAuthenticatedAs($user);
        } else {
            $this->assertGuest();
        }
    }

    public function test_guest_can_open_login_form(): void
    {
        $this->get('/auth/login')
            ->assertStatus(200)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_pre_registration_confirmation_is_disabled(): void
    {
        $this->post('/auth/register/confirm', ['email' => 'retired@example.test'])
            ->assertNotFound();
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/settings/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', url('/settings/dashboard'))
            ->assertSessionHas(
                'alert',
                [
                    'type' => 'warning',
                    'message' => xe_trans('xe::tryAfterLogin'),
                ],
            );

        $this->getJson('/settings/dashboard')->assertUnauthorized();
    }
}
