<?php

/**
 * Class RegistrationRequestTest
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

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\Repositories\RegisterTokenRepository;
use Xpressengine\User\UserHandler;

/**
 * Class RegistrationRequestTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegistrationRequestTest extends ApplicationUserTestCase
{
    public function test_closed_registration_redirects_before_validating_the_form(): void
    {
        app(ConfigManager::class)->setVal('user.register.joinable', false);

        $this->from('/')->get(route('auth.register'))
            ->assertRedirect('/')
            ->assertSessionHas('alert.type', 'danger');

        $this->from('/')->post(route('auth.register.store'))
            ->assertRedirect('/')
            ->assertSessionHasNoErrors();
    }

    public function test_required_and_optional_agreements_survive_the_redirect_without_unrelated_input(): void
    {
        DB::table('user_terms')->update(['is_enabled' => false]);

        $required = (string) Str::uuid();
        $optional = (string) Str::uuid();

        DB::table('user_terms')->insert([
            ['id' => $required, 'title' => 'Required', 'is_enabled' => true, 'is_require' => true],
            ['id' => $optional, 'title' => 'Optional', 'is_enabled' => true, 'is_require' => false],
        ]);

        $url = route('auth.register.term_agree');

        $this->postJson($url, [$optional => 'on'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($required);

        $answers = [$required => 'on', $optional => 'on'];

        $response = $this->post($url, $answers + ['rating' => Rating::SUPER])
            ->assertRedirect();

        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        self::assertEquals(
            $answers,
            $query,
        );
    }

    public function test_registration_form_renders_without_validating_post_fields(): void
    {
        app(ConfigManager::class)->setVal('user.register.joinable', true);

        DB::table('user_terms')->update([
            'is_enabled' => false,
        ]);

        $this->get(route('auth.register'))->assertOk()->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_form_part_validation_does_not_consume_agreements_on_failure(): void
    {
        app(ConfigManager::class)->setVal('user.register.joinable', true);

        $terms = [(string) Str::uuid()];

        $this->withSession(['user_agree_terms' => $terms])->postJson(route('auth.register.store'), [
            'email' => 'invalid',
            'password' => 'Register!47Secure',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password'])
            ->assertSessionHas('user_agree_terms', $terms);
    }

    public function test_additional_information_cannot_overwrite_account_fields(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('auth.register.add.store'), [
            'rating' => Rating::SUPER,
            'status' => User::STATUS_DENIED,
            'display_name' => 'Unexpected',
        ])->assertRedirect();

        $saved = $user->fresh();

        self::assertSame(Rating::USER, $saved->rating);
        self::assertSame(User::STATUS_ACTIVATED, $saved->status);
        self::assertSame($user->display_name, $saved->display_name);
    }

    public function test_availability_checks_preserve_the_api_result_for_taken_and_usable_values(): void
    {
        $user = $this->user();

        $email = Str::random(12).'@example.org';
        $login = 'member'.Str::lower(Str::random(8));

        DB::table('user')->where('id', $user->id)->update([
            'email' => $email,
            'login_id' => $login,
        ]);

        app(ConfigManager::class)->setVal('user.register.display_name_unique', true);

        foreach (
            [
                ['email', 'email', $email, 'email'],
                ['login_id', 'login_id', $login, 'login_id'],
                ['name', 'display_name', $user->display_name, 'displayName'],
            ] as [$route, $key, $value, $responseKey]
        ) {
            $url = route('auth.register.check.'.$route);
            $this->postJson($url, [$key => $value, 'except_id' => $user->id])
                ->assertOk()->assertJsonFragment([$responseKey => $value, 'valid' => false]);
            $this->postJson($url, [$key => 'x'.$value])
                ->assertOk()->assertJsonFragment([$responseKey => 'x'.$value, 'valid' => true]);
        }
    }

    public function test_approval_requires_a_token_and_resend_requires_an_email_address(): void
    {
        $this->get(route('auth.approve_email'))->assertBadRequest();

        $this->postJson(route('auth.send_approve_email'), ['email' => ['not-an-address']])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    #[TestWith([true], 'matching confirmation code')]
    #[TestWith([false], 'incorrect confirmation code')]
    public function test_only_a_matching_code_activates_the_pending_account(bool $matches): void
    {
        $user = $this->user();
        $user->status = User::STATUS_PENDING_EMAIL;
        $user->save();

        $address = Str::random(12).'@example.org';

        $email = app(UserHandler::class)->createEmail($user, ['address' => $address], false);

        $tokens = app(RegisterTokenRepository::class);

        $token = $tokens->create('register', [
            'email' => $address,
            'user_id' => $user->id,
        ]);

        $response = $this->get(route('auth.approve_email', [
            'token' => $token->id,
            'code' => $matches ? $email->getConfirmationCode() : 'wrong',
        ]));

        $response->assertStatus($matches ? 200 : 403);

        self::assertSame($matches ? User::STATUS_ACTIVATED : User::STATUS_PENDING_EMAIL, $user->fresh()->status);
        self::assertSame(! $matches, $tokens->exists($token->id));
    }
}
