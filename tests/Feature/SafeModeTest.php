<?php

/**
 * Class SafeModeTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Providers\SafeModeServiceProvider;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

/**
 * Class SafeModeTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SafeModeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_https_policy_applies_before_rendering_recovery_login(): void
    {
        $this->app->register(SafeModeServiceProvider::class);
        $this->app->make('router')->getRoutes()->refreshNameLookups();
        config(['xe.ssl.always' => true]);
        $path = route('__safe_mode.auth', [], false);
        $this->get('http://localhost'.$path)->assertRedirect('https://localhost'.$path);
    }

    public function test_active_administrator_can_sign_in_and_leave_recovery(): void
    {
        $this->app->register(SafeModeServiceProvider::class);
        $this->app->make('router')->getRoutes()->refreshNameLookups();
        $login = 'admin'.Str::lower(Str::random(10));
        $password = 'Recovery!47Secure';
        $user = app(\Xpressengine\User\UserHandler::class)->create([
            'login_id' => $login,
            'display_name' => $login,
            'email' => $login.'@example.org',
            'password' => $password,
            'rating' => Rating::SUPER,
            'status' => User::STATUS_ACTIVATED,
        ]);

        $this->post(route('__safe_mode.login'), ['email' => $user->email, 'password' => $password])
            ->assertRedirect(route('__safe_mode.dashboard'));
        self::assertSame($user->getAuthIdentifier(), auth('safe')->id());
        $this->get(route('__safe_mode.logout'))->assertMethodNotAllowed();
        $this->assertAuthenticated('safe');
        $this->post(route('__safe_mode.logout'))->assertRedirect(route('__safe_mode.auth'));
        $this->assertGuest('safe');
    }

    public function test_recovery_groups_plugins_by_active_state(): void
    {
        $this->app->register(SafeModeServiceProvider::class);
        $this->app
            ->make('router')
            ->getRoutes()
            ->refreshNameLookups();

        $id = (string) Str::uuid();

        DB::table('user')->insert([
            'id' => $id,
            'login_id' => $id,
            'display_name' => 'Safe mode administrator',
            'rating' => Rating::SUPER,
            'status' => User::STATUS_ACTIVATED,
        ]);

        $query = DB::table('config')
            ->where('site_key', 'default')
            ->where('name', 'plugin');

        $vars = json_decode($query->value('vars'), true, 512, JSON_THROW_ON_ERROR);

        $vars['list'] = [
            'enabled-z' => [
                'status' => 'activated',
            ],
            'disabled-z' => [
                'status' => 'deactivated',
            ],
            'enabled-a' => [
                'status' => 'activated',
            ],
            'disabled-a' => [
                'status' => 'deactivated',
            ],
            'pending-plugin' => [
                'status' => 'installed',
            ],
        ];

        $query->update(['vars' => json_encode($vars, JSON_THROW_ON_ERROR)]);

        $this->actingAs(User::findOrFail($id), 'safe')
            ->get(route('__safe_mode.dashboard'))
            ->assertOk()
            ->assertViewIs('safeMode.dashboard')
            ->assertViewHas(
                'activatedPluginList',
                static fn (array $plugins): bool => array_values($plugins) === ['enabled-a', 'enabled-z'],
            )
            ->assertViewHas(
                'deactivatedPluginList',
                static fn (array $plugins): bool => array_values($plugins) === ['disabled-a', 'disabled-z'],
            )
            ->assertSee('value="enabled-a"', false)
            ->assertSee('value="enabled-z"', false)
            ->assertSee('value="disabled-a"', false)
            ->assertSee('value="disabled-z"', false)
            ->assertDontSee('pending-plugin');

        DB::table('user')->where('id', $id)->update(['rating' => Rating::USER]);
        $this->get(route('__safe_mode.dashboard'))->assertRedirect(route('__safe_mode.auth'));
        $this->assertGuest('safe');
    }
}
