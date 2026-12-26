<?php

/**
 * Class AuthEventTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\UserPasswordResettingEvent;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Validated;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Mime\Email;
use Tests\TestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Log\Models\Log;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\UserHandler;

/**
 * Class AuthEventTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AuthEventTest extends TestCase
{
    use DatabaseTransactions;

    private const array LOGIN_EVENTS = [
        Attempting::class,
        Validated::class,
        Login::class,
        Authenticated::class,
    ];

    private array $events = [];

    #[TestWith([Rating::USER, false], 'member')]
    #[TestWith([Rating::MANAGER, true], 'manager')]
    #[TestWith([Rating::SUPER, true], 'super administrator')]
    public function test_single_login_and_manager_only_audit(string $rating, bool $audited): void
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
                'rating' => $rating,
                'status' => User::STATUS_ACTIVATED,
            ],
        );

        $this->observeAuthEvents();

        $this->post(route('login.store'), $credentials)->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertEvents(self::LOGIN_EVENTS, $user);
        $this->get(route('logout'))->assertRedirect('/');

        $this->assertGuest();
        $this->assertEvents([Logout::class], $user);

        $logs = Log::query()
            ->where('type', 'auth')
            ->where('user_id', $user->id)
            ->get();

        self::assertCount($audited ? 2 : 0, $logs);

        if ($audited) {
            self::assertEqualsCanonicalizing(
                ['로그인', '로그아웃'],
                $logs->pluck('summary')->all(),
            );

            $loginLog = $logs->firstWhere('summary', '로그인');

            self::assertSame('[REDACTED]', $loginLog->parameters['password']);
            self::assertSame($credentials['email'], $loginLog->parameters['email']);

            foreach ($logs as $log) {
                self::assertStringNotContainsString(
                    $credentials['password'],
                    json_encode($log->getRawOriginal(), JSON_THROW_ON_ERROR),
                );
            }
        }
    }

    public function test_registration_password_reset_and_relogin(): void
    {
        $configs = app(ConfigManager::class);

        $registration = $configs->get('user.register');
        $registration->set('joinable', true);
        $registration->set('register_process', User::STATUS_ACTIVATED);
        $registration->set('use_login_id', false);
        $registration->set('use_display_name', true);
        $registration->set('useCaptcha', false);
        $registration->set('forms', []);

        $configs->modify($registration);

        config([
            'xe.user.registrationAutoLogin' => false,
            'mail.driver' => null,
            'mail.default' => 'array',
            'mail.mailers.array' => [
                'transport' => 'array',
            ],
            'mail.from.address' => 'xe@example.org',
        ]);

        $transport = app('mail.manager')->mailer()->getSymfonyTransport();

        self::assertInstanceOf(ArrayTransport::class, $transport);
        $this->observeAuthEvents();

        $email = Str::random(16).'@example.org';

        $credentials = [
            'email' => $email,
            'password' => 'First!47Secure',
        ];

        $this->post(
            route('auth.register.store'),
            $credentials + [
                'display_name' => 'Member'.Str::random(8),
                'password_confirmation' => $credentials['password'],
            ],
        )->assertSessionHasNoErrors()->assertRedirect();

        $user = User::where('email', $email)->firstOrFail();

        $this->assertEvents([Registered::class], $user);

        $this->post(
            route('login.store'),
            [
                'email' => $email,
                'password' => 'incorrect',
                'remember' => '1',
            ],
        )
            ->assertSessionHas('alert.type', 'danger')
            ->assertSessionHas('_old_input', ['email' => $email, 'remember' => '1']);

        $this->assertGuest();

        $this->assertEvents(
            [
                Attempting::class,
                Failed::class,
            ],
            $user,
            remember: true,
        );

        $this->post(route('login.store'), $credentials)->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertEvents(self::LOGIN_EVENTS, $user);
        $this->get(route('logout'))->assertRedirect('/');

        $this->assertEvents([Logout::class], $user);

        $this->post(route('auth.reset.store'), ['email' => $email])
            ->assertSessionHas('status', PasswordBroker::RESET_LINK_SENT);

        $this->assertEvents([PasswordResetLinkSent::class], $user);

        $message = $transport
            ->messages()
            ->sole()
            ->getOriginalMessage();

        self::assertInstanceOf(Email::class, $message);
        self::assertSame($email, $message->getTo()[0]->getAddress());
        self::assertSame(1, preg_match('~href="([^"]*[?&]token=[^"]+)"~', $message->getHtmlBody(), $match));

        $link = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5);
        $this->get($link)->assertOk();

        $this->assertEvents([], $user);
        parse_str(parse_url($link, PHP_URL_QUERY), $query);

        self::assertSame($email, $query['email']);

        $storedToken = DB::table('user_password_resets')
            ->where('email', $email)
            ->value('token');

        self::assertIsString($storedToken);
        self::assertNotSame($query['token'], $storedToken);
        self::assertTrue(Hash::check($query['token'], $storedToken));

        $password = 'Next!89Secure';

        $reset = [
            'email' => $email,
            'token' => $query['token'],
            'password' => $password,
            'password_confirmation' => $password,
        ];

        $this->post(route('auth.password.update'), $reset)
            ->assertSessionHas('status', PasswordBroker::PASSWORD_RESET);

        $this->assertGuest();
        $this->assertEvents([UserPasswordResettingEvent::class, PasswordReset::class], $user);

        self::assertTrue(Hash::check($password, $user->fresh()->password));

        $this->assertDatabaseMissing('user_password_resets', ['email' => $email]);
        $this->post(route('auth.password.update'), $reset)
            ->assertSessionHas('alert.message', xe_trans('xe::msgTokenIsInvalid'))
            ->assertSessionHas('_old_input', ['email' => $email]);

        $this->assertEvents([UserPasswordResettingEvent::class], $user);
        $this->post(route('login.store'), $credentials)
            ->assertSessionHas('alert.type', 'danger');

        $this->assertGuest();
        $this->assertEvents([Attempting::class, Failed::class], $user);

        $this->post(
            route('login.store'),
            [
                'email' => $email,
                'password' => $password,
            ],
        )
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertEvents(self::LOGIN_EVENTS, $user);
    }

    private function observeAuthEvents(): void
    {
        Event::listen(
            [
                ...self::LOGIN_EVENTS,
                Failed::class,
                Logout::class,
                Registered::class,
                PasswordResetLinkSent::class,
                UserPasswordResettingEvent::class,
                PasswordReset::class,
            ],
            function (object $event): void {
                $this->events[] = $event;
            },
        );
    }

    private function assertEvents(array $expected, User $user, bool $remember = false): void
    {
        self::assertSame($expected, array_map(get_class(...), $this->events));

        foreach ($this->events as $event) {
            if (property_exists($event, 'guard')) {
                self::assertSame('web', $event->guard);
            }

            if ($event instanceof Attempting || $event instanceof Login) {
                self::assertSame($remember, $event->remember);
            }

            if ($event instanceof Attempting || $event instanceof Failed || $event instanceof UserPasswordResettingEvent) {
                self::assertSame($user->email, $event->credentials['email']);
            }

            if (property_exists($event, 'user') && ! ($event instanceof Failed && $event->user === null)) {
                self::assertInstanceOf(User::class, $event->user);
                self::assertSame($user->id, $event->user->getAuthIdentifier());
            }
        }

        $this->events = [];
    }
}
