<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\User\EmailBroker;
use Xpressengine\User\Models\User;
use Xpressengine\User\Repositories\RegisterTokenRepository;
use Xpressengine\User\UserHandler;

class EmailApprovalTest extends ApplicationUserTestCase
{
    public function test_member_approves_once_before_pending_page(): void
    {
        [$user, $link] = $this->pendingRegistration();

        $this->get(route('auth.approve_email', $link))->assertOk();

        self::assertSame(User::STATUS_ACTIVATED, $user->fresh()->status);
        self::assertFalse(app(RegisterTokenRepository::class)->exists($link['token']));

        $this->get(route('auth.approve_email', $link))->assertBadRequest();
    }

    public function test_old_link_cannot_reverse_a_rejection(): void
    {
        [$user, $link] = $this->pendingRegistration();
        $user->status = User::STATUS_DENIED;
        $user->save();

        $this->get(route('auth.approve_email', $link))->assertForbidden();
        self::assertSame(User::STATUS_DENIED, $user->fresh()->status);
    }

    public function test_switching_to_admin_approval_revokes_outstanding_links(): void
    {
        [$user, $link] = $this->pendingRegistration();
        $handler = app(UserHandler::class);
        $handler->update($user, ['status' => User::STATUS_PENDING_ADMIN]);

        self::assertFalse(app(RegisterTokenRepository::class)->exists($link['token']));
        self::assertNull($handler->pendingEmails()->findByUserId($user->getId()));
        $this->get(route('auth.approve_email', $link))->assertBadRequest();
        self::assertSame(User::STATUS_PENDING_ADMIN, $user->fresh()->status);
    }

    public function test_wrong_code_keeps_member_token_valid(): void
    {
        [$user, $link] = $this->pendingRegistration();

        $this->get(route('auth.approve_email', ['code' => 'wrong'] + $link))
            ->assertForbidden();

        self::assertSame(User::STATUS_PENDING_EMAIL, $user->fresh()->status);
        self::assertTrue(app(RegisterTokenRepository::class)->exists($link['token']));
    }

    public function test_unknown_token_cannot_activate_member(): void
    {
        [$user, $link] = $this->pendingRegistration();

        $this->get(route('auth.approve_email', ['token' => Str::random(32)] + $link))
            ->assertBadRequest();

        self::assertSame(User::STATUS_PENDING_EMAIL, $user->fresh()->status);
        self::assertTrue(app(RegisterTokenRepository::class)->exists($link['token']));
    }

    public function test_expired_link_cannot_activate_member(): void
    {
        $issuedAt = now()->subMinutes(config('auth.register.expire') + 1);
        [$user, $link] = $this->travelTo($issuedAt, fn () => $this->pendingRegistration());

        $this->get(route('auth.approve_email', $link))->assertBadRequest();

        self::assertSame(User::STATUS_PENDING_EMAIL, $user->fresh()->status);
    }

    public function test_logged_in_members_cannot_register_or_resend(): void
    {
        $this->actingAs($this->user());

        $this->get(route('auth.register'))->assertRedirect('/');
        $this->post(route('auth.register.store'))->assertRedirect('/');
        $this->post(route('auth.send_approve_email'))->assertRedirect('/');
    }

    public function test_confirmation_escapes_the_display_name(): void
    {
        [$user, $link] = $this->pendingRegistration();
        $user->display_name = 'Member<em>test</em>';
        $user->save();

        $this->get(route('auth.approve_email', $link))
            ->assertOk()
            ->assertSee($user->display_name)
            ->assertDontSee($user->display_name, false);
    }

    public function test_approval_ignores_another_members_old_record_and_preserves_login(): void
    {
        $other = $this->user();
        $address = Str::random(12).'@example.org';
        $old = app(UserHandler::class)
            ->createEmail($other, ['address' => $address], false);

        [$user, $link] = $this->pendingRegistration($address);
        $otherEmail = $other->email;
        $this->actingAs($other);

        $this->get(route('auth.approve_email', $link))->assertOk();

        $this->assertAuthenticatedAs($other);
        $user->refresh();
        self::assertSame(User::STATUS_ACTIVATED, $user->status);
        self::assertSame($otherEmail, $other->fresh()->email);
        self::assertSame($address, $old->fresh()->getAddress());
        self::assertFalse(app(RegisterTokenRepository::class)->exists($link['token']));
    }

    public function test_another_members_code_for_the_same_address_is_rejected(): void
    {
        $address = Str::random(12).'@example.org';
        $old = app(UserHandler::class)
            ->createEmail($this->user(), ['address' => $address], false);

        [$user, $link] = $this->pendingRegistration($address);

        $this->get(route('auth.approve_email', [
            'code' => $old->getConfirmationCode(),
        ] + $link))->assertForbidden();

        self::assertSame(User::STATUS_PENDING_EMAIL, $user->fresh()->status);
        self::assertTrue(app(RegisterTokenRepository::class)->exists($link['token']));
    }

    public function test_token_address_must_match_the_pending_record(): void
    {
        [$user, $link] = $this->pendingRegistration();
        $tokens = app(RegisterTokenRepository::class);

        $token = $tokens->create(
            'register',
            [
                'user_id' => $user->id,
                'email' => 'other@example.org',
            ],
        );

        $this->get(route('auth.approve_email', ['token' => $token->id] + $link))
            ->assertForbidden();

        self::assertSame(User::STATUS_PENDING_EMAIL, $user->fresh()->status);
        self::assertTrue($tokens->exists($token->id));
    }

    public function test_resend_targets_pending_member_even_without_a_pending_record(): void
    {
        $this->mock(EmailBroker::class)
            ->shouldReceive('sendEmailForRegisterApprove')
            ->once();

        $user = $this->user();
        $user->email = Str::random(12).'@example.org';
        $user->status = User::STATUS_PENDING_EMAIL;
        $user->save();

        $old = app(UserHandler::class)
            ->createEmail($this->user(), ['address' => $user->email], false);

        $this->post(route('auth.send_approve_email'), ['email' => $user->email])
            ->assertRedirect('/')
            ->assertSessionHas('alert.type', 'success');

        self::assertSame($user->email, $user->fresh()->getPendingEmail()->getAddress());
        self::assertNotNull($old->fresh());
    }

    public function test_resend_rejects_an_active_member(): void
    {
        Notification::fake();
        $user = $this->user();
        $user->email = Str::random(12).'@example.org';
        $user->save();

        $this->post(route('auth.send_approve_email'), ['email' => $user->email])
            ->assertRedirect('/')
            ->assertSessionHas('alert.type', 'danger');

        Notification::assertNothingSent();
    }

    private function pendingRegistration(?string $address = null): array
    {
        $user = $this->user();
        $user->status = User::STATUS_PENDING_EMAIL;
        $user->save();

        $address ??= Str::random(12).'@example.org';
        $email = app(UserHandler::class)
            ->createEmail($user, ['address' => $address], false);

        $token = app(RegisterTokenRepository::class)->create(
            'register',
            [
                'email' => $address,
                'user_id' => $user->id,
            ],
        );

        $this->actingAs($user);

        return [
            $user,
            [
                'token' => $token->id,
                'code' => $email->getConfirmationCode(),
            ],
        ];
    }
}
