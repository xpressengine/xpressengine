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

use Tests\TestCase;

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
