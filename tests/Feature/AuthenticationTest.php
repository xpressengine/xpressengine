<?php

/**
 * Class AuthenticationTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_registered_delivers_the_created_user_after_email_registration(): void
    {
        $registered = [];
        Event::listen(Registered::class, function (Registered $event) use (&$registered): void {
            $this->assertDatabaseHas('user_email', [
                'user_id' => $event->user->id,
                'address' => $event->user->email,
            ]);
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

    public function test_guest_can_open_login_form(): void
    {
        $this->get('/auth/login')
            ->assertStatus(200)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_retired_pre_registration_email_confirmation_is_unavailable(): void
    {
        $this->post('/auth/register/confirm', ['email' => 'retired@example.test'])
            ->assertNotFound();
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/settings/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', url('/settings/dashboard'))
            ->assertSessionHas('alert', [
                'type' => 'warning',
                'message' => xe_trans('xe::tryAfterLogin'),
            ]);

        $this->getJson('/settings/dashboard')->assertUnauthorized();
    }
}
