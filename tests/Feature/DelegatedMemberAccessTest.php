<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Facades\XePermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Permission\Grant;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\UserHandler;

final class DelegatedMemberAccessTest extends ApplicationUserTestCase
{
    public function test_list_access_allows_search_but_not_changes(): void
    {
        $this->managerWith('list');
        $member = $this->user();
        $this->getJson(route('settings.user.search'))->assertOk();
        $this->postJson(route('settings.user.store'), $this->creationFields())->assertUnauthorized();
        $this->putJson(route('settings.user.update', $member->id), $this->fields())->assertUnauthorized();
        $this->deleteJson(route('settings.user.destroy'), ['userId' => [$member->id]])->assertUnauthorized();
        self::assertSame(User::STATUS_ACTIVATED, $member->fresh()->status);
    }

    #[TestWith(['startDate', '2027-13-01'])]
    #[TestWith(['startDate', '2027-02-29'])]
    #[TestWith(['startDate', 'invalid'])]
    #[TestWith(['endDate', '2027-13-01'])]
    #[TestWith(['endDate', '2027-02-29'])]
    #[TestWith(['endDate', 'invalid'])]
    public function test_invalid_signup_date_keeps_the_filter_without_returning_the_member_list(string $field, string $value): void
    {
        $this->managerWith('list');
        $member = $this->user();
        $index = route('settings.user.index');
        $url = $index.'?'.http_build_query([$field => $value] + ['startDate' => '2027-03-01', 'endDate' => '2027-03-01']);

        $this->from($index)->get($url)
            ->assertUnprocessable()
            ->assertSee('Y-m-d')
            ->assertSee('aria-describedby="'.$field.'-error"', false)
            ->assertSee('value="'.$value.'"', false)
            ->assertSee('value="2027-03-01"', false)
            ->assertDontSee($member->display_name)
            ->assertDontSee('name="userId[]"', false);

        $this->getJson($url)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_signup_date_filters_can_be_cleared_and_include_both_boundaries(): void
    {
        $this->managerWith('list');
        $first = $this->user();
        $last = $this->user();
        DB::table('user')->where('id', $first->id)->update(['created_at' => '2024-02-29 00:00:00']);
        DB::table('user')->where('id', $last->id)->update(['created_at' => '2024-03-01 23:59:59']);
        $url = route('settings.user.index');

        $this->get($url.'?endDate=invalid')->assertUnprocessable()->assertDontSee($first->display_name);
        $this->get($url.'?startDate=&endDate=')->assertOk()->assertSee($first->display_name)->assertSee($last->display_name);
        $this->get($url.'?startDate=2024-03-01')->assertOk()->assertDontSee($first->display_name)->assertSee($last->display_name);
        $this->get($url.'?endDate=2024-02-29')->assertOk()->assertSee($first->display_name)->assertDontSee($last->display_name);
        $this->get($url.'?startDate=2024-02-29&endDate=2024-03-01')
            ->assertOk()->assertSee($first->display_name)->assertSee($last->display_name);
        $this->get($url.'?startDate=2037-12-31&endDate=2037-12-31')
            ->assertOk()->assertDontSee('name="userId[]"', false);
    }

    public function test_editor_can_change_ordinary_members_without_changing_their_groups(): void
    {
        $this->managerWith('edit');
        $member = $this->user();
        $group = (string) Str::uuid();
        DB::table('user_group')->insert(['id' => $group, 'name' => 'Members', 'description' => '']);
        DB::table('user_group_user')->insert(['user_id' => $member->id, 'group_id' => $group]);
        $this->putJson(route('settings.user.update', $member->id), $this->fields())->assertRedirect();
        self::assertSame(User::STATUS_DENIED, $member->fresh()->status);
        self::assertTrue(DB::table('user_group_user')->where('user_id', $member->id)->where('group_id', $group)->exists());

        $this->deleteJson(route('settings.user.destroy'), ['userId' => [$member->id]])->assertRedirect();
        self::assertNull($member->fresh());
    }

    public function test_editor_cannot_promote_self_or_another_member_or_edit_an_administrator(): void
    {
        $editor = $this->managerWith('edit');
        $member = $this->user();
        $super = $this->user(Rating::SUPER);
        $fields = $this->fields();
        $this->putJson(route('settings.user.update', $editor->id), ['rating' => Rating::SUPER] + $fields)->assertUnauthorized();
        $this->putJson(route('settings.user.update', $member->id), ['rating' => Rating::MANAGER] + $fields)->assertUnauthorized();
        $this->putJson(route('settings.user.update', $member->id), ['group_id' => ['staff']] + $fields)->assertUnauthorized();
        $this->putJson(route('settings.user.update', $super->id), $fields)->assertUnauthorized();
        $this->getJson(route('settings.user.edit', $super->id))->assertUnauthorized();
        self::assertSame(Rating::MANAGER, $editor->fresh()->rating);
        self::assertSame(Rating::USER, $member->fresh()->rating);
        self::assertSame(Rating::SUPER, $super->fresh()->rating);
        self::assertSame(User::STATUS_ACTIVATED, $super->fresh()->status);
    }

    #[TestWith([[]])]
    #[TestWith([['group_id' => '']])]
    #[TestWith([['group_id' => []]])]
    public function test_editor_without_list_access_lands_on_the_created_member(array $groups): void
    {
        $this->managerWith('edit');
        $fields = $this->creationFields();
        $response = $this->post(route('settings.user.store'), $groups + $fields)->assertSessionHasNoErrors();
        $member = User::where('email', $fields['email'])->firstOrFail();
        self::assertSame(Rating::USER, $member->rating);
        $response->assertRedirect(route('settings.user.edit', $member->id));
        $this->get($response->headers->get('Location'))->assertOk()->assertSee($member->display_name);
        $this->getJson(route('settings.user.index'))->assertUnauthorized();
    }

    public function test_editor_with_list_access_returns_to_the_member_list_after_creation(): void
    {
        $this->managerWith('edit');
        XePermission::register('settings.user.list', (new Grant)->setAction('access', [Grant::RATING_TYPE => Rating::MANAGER]));
        $fields = $this->creationFields();
        $this->post(route('settings.user.store'), $fields)->assertRedirect(route('settings.user.index'));
        $this->get(route('settings.user.index'))->assertOk()->assertSee($fields['display_name']);
    }

    public function test_editor_cannot_create_privileged_accounts(): void
    {
        $this->managerWith('edit');
        $fields = $this->creationFields();
        $this->postJson(route('settings.user.store'), ['rating' => Rating::SUPER] + $fields)->assertUnauthorized();
        $this->postJson(route('settings.user.store'), ['group_id' => ['staff']] + $fields)->assertUnauthorized();
        self::assertFalse(User::where('email', $fields['email'])->exists());
    }

    public function test_bulk_deletion_rejects_the_entire_selection_if_a_manager_is_included(): void
    {
        $this->managerWith('edit');
        $member = $this->user();
        $otherManager = $this->user(Rating::MANAGER);
        $ids = [$member->id, $otherManager->id];
        $this->getJson(route('settings.user.delete', ['userIds' => implode(',', $ids)]))->assertUnauthorized();
        $this->deleteJson(route('settings.user.destroy'), ['userId' => $ids])->assertUnauthorized();
        self::assertNotNull($member->fresh());
        self::assertNotNull($otherManager->fresh());
    }

    public function test_mail_actions_check_the_actual_owner_including_pending_addresses(): void
    {
        $this->managerWith('edit');
        $member = $this->user();
        $super = $this->user(Rating::SUPER);
        $handler = app(UserHandler::class);
        $confirmed = $handler->createEmail($super, ['address' => Str::random(12).'@example.org']);
        $pending = $handler->createEmail($super, ['address' => Str::random(12).'@example.org'], false);
        $this->getJson(route('settings.user.mail.list', ['userId' => $super->id]))->assertUnauthorized();
        $this->postJson(route('settings.user.mail.add'), [
            'userId' => $super->id, 'address' => Str::random(12).'@example.org',
        ])->assertUnauthorized();
        $this->postJson(route('settings.user.mail.confirm'), [
            'userId' => $member->id, 'id' => $pending->id,
        ])->assertUnauthorized();
        $this->postJson(route('settings.user.mail.delete'), [
            'userId' => $member->id, 'address' => $confirmed->getAddress(),
        ])->assertUnauthorized();
        self::assertNotNull($confirmed->fresh());
        self::assertNotNull($pending->fresh());
    }

    public function test_super_administrator_retains_role_management(): void
    {
        $this->actingAs($this->user(Rating::SUPER));
        $this->withSession([config('auth.admin.session') => time() + 60]);
        $member = $this->user();
        $this->putJson(route('settings.user.update', $member->id), ['rating' => Rating::MANAGER] + $this->fields())->assertRedirect();
        self::assertSame(Rating::MANAGER, $member->fresh()->rating);
    }

    private function managerWith(string $permission): User
    {
        $manager = $this->user(Rating::MANAGER);
        $this->actingAs($manager);
        $this->withSession([config('auth.admin.session') => time() + 60]);
        XePermission::register('settings.user.'.$permission, (new Grant)->setAction('access', [Grant::RATING_TYPE => Rating::MANAGER]));

        return $manager;
    }

    /**
     * @return array<string, string>
     */
    private function creationFields(): array
    {
        $fields = $this->fields();
        $fields['status'] = User::STATUS_ACTIVATED;
        $fields['password'] = 'Aa!2'.bin2hex(random_bytes(8));
        $fields['email'] = $fields['login_id'].'@example.org';

        return $fields;
    }

    /**
     * @return array<string, string>
     */
    private function fields(): array
    {
        return [
            'login_id' => 'member'.bin2hex(random_bytes(4)),
            'display_name' => 'Member'.Str::random(8),
            'rating' => Rating::USER,
            'status' => User::STATUS_DENIED,
        ];
    }
}
