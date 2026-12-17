<?php

namespace Tests\Feature;

use App\Http\Middleware\Purifying;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Permission\Grant;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

class UserProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function testGuestAndOtherUserCannotChangeProfileOrUploadAnImage(): void
    {
        $target = $this->user();
        $disk = Storage::fake(config('xe.user.profileImage.storage.disk'));
        $data = [
            'display_name' => 'Another name',
            'introduction' => 'Another introduction',
            'profile_img_file' => UploadedFile::fake()->image('photo.png'),
        ];
        $headers = ['Accept' => 'application/json'];

        $this->post('/@'.$target->id, $data, $headers)->assertUnauthorized();
        $this->actingAs($this->user())->post('/@'.$target->display_name, $data, $headers)->assertForbidden();

        $this->assertDatabaseHas('user', [
            'id' => $target->id,
            'display_name' => $target->display_name,
            'introduction' => 'Original',
            'profile_image_id' => null,
        ]);
        $this->assertSame([], $disk->allFiles());
    }

    public function testOwnerCanSubmitFormAndImageWithoutQueryOrExtraFieldsOverridingThem(): void
    {
        $owner = $this->user();
        $disk = Storage::fake(config('xe.user.profileImage.storage.disk'));
        $query = http_build_query(['display_name' => 'Query name', 'introduction' => '<b>Query</b>']);
        $this->actingAs($owner)->post('/@'.$owner->id.'?'.$query, [
            'display_name' => '새 이름',
            'introduction' => '<strong onclick="alert(1)">안녕하세요</strong>',
            'profile_img_file' => UploadedFile::fake()->image('photo.png', 32, 32),
            'rating' => Rating::SUPER,
        ])->assertRedirect(route('user.profile', [$owner->id]));

        $saved = $owner->fresh();
        $this->assertSame('새 이름', $saved->display_name);
        $this->assertSame('<strong>안녕하세요</strong>', $saved->introduction);
        $this->assertSame(Rating::USER, $saved->rating);
        $this->assertNotNull($saved->profile_image_id);
        $this->assertTrue($disk->exists(app('xe.storage')->find($saved->profile_image_id)->getPathname()));
    }

    public function testInvalidUploadAndNonStringIntroductionLeaveTheProfileIntact(): void
    {
        $owner = $this->user();
        $url = '/@'.$owner->id;
        $this->actingAs($owner)->post($url, [
            'display_name' => 'New name',
            'profile_img_file' => UploadedFile::fake()->create('photo.txt', 1, 'text/plain'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->postJson($url, ['display_name' => 'New name', 'introduction' => ['invalid']])->assertUnprocessable();
        $this->postJson($url.'?display_name=Query', ['introduction' => 'Changed'])->assertUnprocessable();
        $this->assertDatabaseHas('user', [
            'id' => $owner->id,
            'display_name' => $owner->display_name,
            'introduction' => 'Original',
            'profile_image_id' => null,
        ]);
    }

    public function testManagerNeedsUserEditPermissionOnTheCurrentSite(): void
    {
        $target = $this->user();
        $manager = $this->user(Rating::MANAGER);
        $permissions = app('xe.permission');
        $grant = (new Grant)->set('access', 'user', [$manager->id]);
        $permissions->register('settings.user.edit', $grant, 'other-site');
        $permissions->register('settings.user.edit', (new Grant)->set('access', 'rating', Rating::SUPER));
        $data = ['display_name' => 'Updated', 'introduction' => '<em onclick="alert(1)">소개</em>'];
        $url = '/@'.$target->id.'?introduction=Query';

        $this->actingAs($manager)->postJson($url, $data)->assertForbidden();
        $this->assertSame('Original', $target->fresh()->introduction);

        $permissions->register('settings.user.edit', $grant);
        $this->postJson($url, $data)->assertRedirect(route('user.profile', [$target->id]));
        $this->assertSame('<em>소개</em>', $target->fresh()->introduction);
    }

    public function testStoredIntroductionsArePurifiedEvenWithoutTheWebMiddleware(): void
    {
        $user = $this->user();
        app('xe.user')->update($user, ['introduction' => '<b onclick="alert(1)">서식</b>']);
        $this->assertDatabaseHas('user', ['id' => $user->id, 'introduction' => '<b>서식</b>']);
    }

    public function testPublicProfileFiltersPreviouslyStoredMarkupAndKeepsFormatting(): void
    {
        $user = $this->user();
        DB::table('user')->where('id', $user->id)->update([
            'introduction' => '<em onclick="legacyProfile()">소개글</em><script>legacyProfile()</script>',
        ]);
        $this->get('/@'.$user->id)->assertOk()
            ->assertSee('<em>소개글</em>', false)
            ->assertDontSee('legacyProfile()', false);
    }

    public function testPurifyingKeepsQueryAndBodySeparateAndSanitizesBoth(): void
    {
        $this->app->make('router')->post('/profile-input', function () {
            return [
                'query' => request()->get('item'),
                'body' => request()->input('item'),
                'queryOnly' => request()->post('queryOnly'),
            ];
        })->middleware(Purifying::class);

        $query = http_build_query(['item' => '<b onclick="alert(1)">query</b>', 'queryOnly' => 'value']);
        $this->postJson('/profile-input?'.$query, ['item' => ['<em onclick="alert(1)">body</em>', 2, null]])
            ->assertExactJson(['query' => '<b>query</b>', 'body' => ['<em>body</em>', 2, null], 'queryOnly' => null]);
    }

    private function user(string $rating = Rating::USER): User
    {
        $id = (string) Str::uuid();
        DB::table('user')->insert([
            'id' => $id,
            'login_id' => $id,
            'display_name' => 'Profile'.Str::random(8),
            'introduction' => 'Original',
            'rating' => $rating,
            'status' => User::STATUS_ACTIVATED,
        ]);

        return User::findOrFail($id);
    }
}
