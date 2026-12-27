<?php

/**
 * Class RegistrationAuthorizationTest
 *
 * @category    Feature
 * @package     Tests\Feature\Security
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\User\Models\User;
use Xpressengine\User\Parts\RegisterFormPart;
use Xpressengine\User\Rating;
use Xpressengine\User\UserHandler;

/**
 * Class RegistrationAuthorizationTest
 *
 * @category    Feature
 * @package     Tests\Feature\Security
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegistrationAuthorizationTest extends ApplicationUserTestCase
{
    #[TestWith([User::STATUS_ACTIVATED, true], 'immediate membership')]
    #[TestWith([User::STATUS_PENDING_ADMIN, false], 'administrator approval')]
    public function test_registration_auto_login_follows_the_site_approval_policy(string $status, bool $signedIn): void
    {
        $this->configureRegistration($status, true);
        $email = Str::random(16).'@example.org';

        $this->post(route('auth.register.store'), [
            'email' => $email,
            'display_name' => 'Member'.Str::random(8),
            'password' => 'Register!47Secure',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $member = User::where('email', $email)->firstOrFail();
        self::assertSame($status, $member->status);
        self::assertSame(Rating::USER, $member->rating);

        if ($signedIn) {
            $this->assertAuthenticatedAs($member);
        } else {
            $this->assertGuest();
        }
    }

    #[TestWith([false], 'default form')]
    #[TestWith([true], 'extension with reserved field names')]
    public function test_server_controls_approval_and_group(bool $extended): void
    {
        $this->configureRegistration(User::STATUS_PENDING_ADMIN, false);

        $email = Str::random(16).'@example.org';
        $parts = UserHandler::getRegisterParts();

        if ($extended) {
            UserHandler::addRegisterPart(RegistrationProfilePart::class);
        }

        try {
            $this->post(
                route('auth.register.store'),
                [
                    'email' => $email,
                    'display_name' => 'Member'.Str::random(8),
                    'password' => 'Register!47Secure',
                    'rating' => Rating::SUPER,
                    'status' => User::STATUS_ACTIVATED,
                    'group_id' => [
                        'unassigned',
                    ],
                    'account' => [
                        'provider' => 'untrusted',
                    ],
                    'profile_image_id' => 'not-owned',
                    'introduction' => 'Hello',
                ],
            )
                ->assertSessionHasNoErrors()
                ->assertRedirect();
        } finally {
            UserHandler::setRegisterParts($parts);
        }

        $user = User::where('email', $email)->firstOrFail();

        self::assertSame(Rating::USER, $user->rating);
        self::assertSame(User::STATUS_PENDING_ADMIN, $user->status);
        self::assertNull($user->profile_image_id);
        self::assertSame($extended ? 'Hello' : null, $user->introduction);
        self::assertFalse($user->allSiteGroups()->exists());
        self::assertFalse($user->accounts()->exists());
    }

    public function test_mass_assignment_cannot_change_access(): void
    {
        $user = $this->user();

        $changes = [
            'rating' => Rating::MANAGER,
            'status' => User::STATUS_DENIED,
        ];

        $user->update($changes + ['introduction' => 'Updated']);
        $user->refresh();

        self::assertSame('Updated', $user->introduction);
        self::assertSame(Rating::USER, $user->rating);
        self::assertSame(User::STATUS_ACTIVATED, $user->status);

        app(UserHandler::class)->update($user, $changes);
        $user->refresh();

        self::assertSame(Rating::MANAGER, $user->rating);
        self::assertSame(User::STATUS_DENIED, $user->status);
    }

    public function test_import_needs_known_target_and_scalar_path(): void
    {
        $this->actingAs($this->user(Rating::SUPER));
        $url = route('settings.lang.import.store');

        $this->postJson($url, ['name' => 'unknown-'.Str::random(12)])
            ->assertForbidden();

        $this->postJson(
            $url,
            [
                'name' => 'xe',
                'path' => [
                    'invalid',
                ],
            ],
        )
            ->assertUnprocessable();
    }

    private function configureRegistration(string $status, bool $autoLogin): void
    {
        $configs = app(ConfigManager::class);
        $config = $configs->get('user.register');
        $config->set('joinable', true);
        $config->set('register_process', $status);
        $config->set('joinGroup', null);
        $config->set('forms', []);
        $config->set('use_display_name', true);
        $config->set('use_login_id', false);
        $configs->modify($config);

        config(['xe.user.registrationAutoLogin' => $autoLogin]);
    }
}

/**
 * Class RegistrationProfilePart
 *
 * @category    Feature
 * @package     Tests\Feature\Security
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegistrationProfilePart extends RegisterFormPart
{
    public const string ID = 'registration-profile';

    protected static $implicit = true;

    public function rules(): array
    {
        return [
            'introduction' => 'string',
            'rating' => 'string',
            'status' => 'string',
            'group_id' => 'array',
            'account' => 'array',
            'profile_image_id' => 'string',
        ];
    }
}
