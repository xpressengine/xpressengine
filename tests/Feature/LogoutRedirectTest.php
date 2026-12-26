<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Facades\XePresenter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use Xpressengine\Presenter\Presenter;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\UserHandler;

final class LogoutRedirectTest extends TestCase
{
    use DatabaseTransactions;

    #[TestWith([false], 'guest logout')]
    #[TestWith([true], 'protected destination before guest logout')]
    public function test_guest_logout_preserves_login_and_protected_destination(bool $visitDashboard): void
    {
        $name = 'member'.Str::lower(Str::random(10));

        $credentials = [
            'email' => $name.'@example.org',
            'password' => 'Login!47Secure',
        ];

        $user = app(UserHandler::class)->create(
            $credentials + [
                'login_id' => $name,
                'display_name' => $name,
                'rating' => Rating::SUPER,
                'status' => User::STATUS_ACTIVATED,
            ]
        );

        $dashboard = route('settings.dashboard');

        if ($visitDashboard) {
            $this->get($dashboard)->assertRedirect(route('login'));
        }

        $this->get(route('logout'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
        $this->post(route('login.store'), $credentials)
            ->assertRedirect($visitDashboard ? $dashboard : '/');

        $this->app['auth']->forgetGuards();

        // Do not reuse the login page's skin when rendering the dashboard.
        $this->app->forgetInstance(Presenter::class);
        XePresenter::clearResolvedInstance(Presenter::class);

        $this->get($dashboard)->assertOk();
        $this->assertAuthenticatedAs($user);
    }
}
