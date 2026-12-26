<?php

/**
 * Class UserProfileTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Http\Middleware\Purifying;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Storage\Storage as StorageStorage;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\UserHandler;

/**
 * Class UserProfileTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guests_and_other_users_cannot_change_profile(): void
    {
        $target = $this->user();
        $disk = Storage::fake(config('xe.user.profileImage.storage.disk'));

        $data = [
            'display_name' => 'Another name',
            'introduction' => 'Another introduction',
            'profile_img_file' => UploadedFile::fake()->image('photo.png'),
        ];

        $headers = ['Accept' => 'application/json'];

        $this->post('/@'.$target->id, $data, $headers)
            ->assertUnauthorized();

        $this->actingAs($this->user())
            ->post('/@'.$target->display_name, $data, $headers)
            ->assertForbidden();

        $this->assertDatabaseHas(
            'user',
            [
                'id' => $target->id,
                'display_name' => $target->display_name,
                'introduction' => 'Original',
                'profile_image_id' => null,
            ],
        );

        $this->assertSame([], $disk->allFiles());
    }

    public function test_owner_updates_ignore_query_and_extra_fields(): void
    {
        $owner = $this->user();
        $disk = Storage::fake(config('xe.user.profileImage.storage.disk'));

        $query = http_build_query([
            'display_name' => 'Query name',
            'introduction' => '<b>Query</b>',
        ]);

        $this->actingAs($owner)
            ->post(
                '/@'.$owner->id.'?'.$query,
                [
                    'display_name' => '새 이름',
                    'introduction' => '<strong onclick="alert(1)">안녕하세요</strong>',
                    'profile_img_file' => UploadedFile::fake()->image('photo.png', 80, 32),
                    'rating' => Rating::SUPER,
                ],
            )
            ->assertRedirect(route('user.profile', [$owner->id]));

        $saved = $owner->fresh();

        $this->assertSame('새 이름', $saved->display_name);
        $this->assertSame('<strong>안녕하세요</strong>', $saved->introduction);
        $this->assertSame(Rating::USER, $saved->rating);
        $this->assertNotNull($saved->profile_image_id);

        $path = app(StorageStorage::class)
            ->find($saved->profile_image_id)
            ->getPathname();

        $disk->assertExists($path);

        $encoded = getimagesizefromstring($disk->get($path));

        $this->assertSame(IMAGETYPE_PNG, $encoded[2]);
        $this->assertSame(config('xe.user.profileImage.size.width'), $encoded[0]);
        $this->assertSame(config('xe.user.profileImage.size.height'), $encoded[1]);
    }

    public function test_invalid_upload_or_intro_keeps_profile(): void
    {
        $owner = $this->user();
        $url = '/@'.$owner->id;

        $this->actingAs($owner)
            ->post(
                $url,
                [
                    'display_name' => 'New name',
                    'profile_img_file' => UploadedFile::fake()->create('photo.txt', 1, 'text/plain'),
                ],
                ['Accept' => 'application/json'],
            )
            ->assertUnprocessable();

        $this->postJson(
            $url,
            [
                'display_name' => 'New name',
                'introduction' => [
                    'invalid',
                ],
            ],
        )->assertUnprocessable();

        $this->postJson(
            $url.'?display_name=Query',
            ['introduction' => 'Changed'],
        )
            ->assertUnprocessable();

        $this->assertDatabaseHas(
            'user',
            [
                'id' => $owner->id,
                'display_name' => $owner->display_name,
                'introduction' => 'Original',
                'profile_image_id' => null,
            ],
        );
    }

    public function test_user_edit_rights_do_not_imply_ownership(): void
    {
        $target = $this->user();
        $manager = $this->user(Rating::MANAGER);
        $permissions = app(PermissionHandler::class);
        $grant = (new Grant())->set('access', 'user', [$manager->id]);
        $permissions->register('settings.user.edit', $grant, 'other-site');
        $permissions->register('settings.user.edit', (new Grant())->set(
            'access',
            'rating',
            Rating::SUPER,
        ));

        $data = [
            'display_name' => 'Updated',
            'introduction' => '<em onclick="alert(1)">소개</em>',
        ];

        $url = '/@'.$target->id.'?introduction=Query';

        $this->actingAs($manager)
            ->postJson($url, $data)
            ->assertForbidden();

        $this->assertSame('Original', $target->fresh()->introduction);

        $permissions->register('settings.user.edit', $grant);

        $this->postJson($url, $data)->assertForbidden();

        $this->assertSame('Original', $target->fresh()->introduction);
    }

    public function test_sanitizes_intros_without_web_middleware(): void
    {
        $user = $this->user();

        app(UserHandler::class)->update(
            $user,
            ['introduction' => '<b onclick="alert(1)">서식</b>'],
        );

        $this->assertDatabaseHas(
            'user',
            [
                'id' => $user->id,
                'introduction' => '<b>서식</b>',
            ],
        );
    }

    public function test_stored_markup_keeps_safe_formatting(): void
    {
        $user = $this->user();

        DB::table('user')
            ->where('id', $user->id)
            ->update([
                'introduction' => '<em onclick="legacyProfile()">소개글</em><script>legacyProfile()</script>',
            ]);

        $this->get('/@'.$user->id)
            ->assertOk()
            ->assertSee('<em>소개글</em>', false)
            ->assertDontSee('legacyProfile()', false);
    }

    public function test_sanitizes_query_and_body_separately(): void
    {
        $this->app
            ->make('router')
            ->post('/profile-input', function () {
                return [
                    'query' => request()->query('item'),
                    'body' => request()->input('item'),
                    'queryOnly' => request()->post('queryOnly'),
                ];
            })
            ->middleware(Purifying::class);

        $query = http_build_query([
            'item' => '<b onclick="alert(1)">query</b>',
            'queryOnly' => 'value',
        ]);

        $this->postJson(
            '/profile-input?'.$query,
            [
                'item' => [
                    '<em onclick="alert(1)">body</em>',
                    2,
                    null,
                ],
            ],
        )
            ->assertExactJson([
                'query' => '<b>query</b>',
                'body' => [
                    '<em>body</em>',
                    2,
                    null,
                ],
                'queryOnly' => null,
            ]);
    }

    public function test_password_change_requires_current_password(): void
    {
        $owner = $this->user();
        $hash = app('hash')->make('Original123!');

        DB::table('user')
            ->where('id', $owner->id)
            ->update(['password' => $hash]);

        $this->actingAs($owner->fresh());

        foreach ([
            null,
            '',
            'Wrong123!',
        ] as $current) {
            $this->postJson(
                route('user.settings.password.update'),
                [
                    'current_password' => $current,
                    'password' => 'Replacement123!',
                    'password_confirmation' => 'Replacement123!',
                ],
            )
                ->assertOk()
                ->assertJsonFragment(['result' => false]);

            $this->assertSame($hash, $owner->fresh()->password);
        }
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
