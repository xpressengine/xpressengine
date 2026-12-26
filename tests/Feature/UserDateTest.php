<?php

/**
 * Class UserDateTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\User\Guard;
use Xpressengine\User\Models\User;

/**
 * Class UserDateTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserDateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_saves_dates_but_hides_them_from_json(): void
    {
        $id = (string) Str::uuid();

        DB::table('user')->insert([
            'id' => $id,
            'login_id' => $id,
            'display_name' => 'Date test',
            'status' => User::STATUS_ACTIVATED,
        ]);

        /** @var Guard $guard */
        $guard = Auth::guard('web');
        /** @var User $user */
        $user = $guard->getProvider()->retrieveById($id);

        $this->assertNull($user->login_at);
        $this->assertNull($user->password_updated_at);

        $passwordTime = Carbon::parse('2024-03-14 09:26:53');
        $loginTime = $passwordTime->copy()->addDay();

        $user->password_updated_at = $passwordTime;
        $user->save();

        request()->headers->set('User-Agent', 'XE test');
        request()->server->set('REMOTE_ADDR', '127.0.0.1');

        Carbon::withTestNow($loginTime, fn () => $guard->login($user));

        /** @var User $saved */
        $saved = $guard->getProvider()->retrieveById($id);

        $this->assertInstanceOf(Carbon::class, $saved->login_at);
        $this->assertInstanceOf(Carbon::class, $saved->password_updated_at);
        $this->assertTrue($loginTime->equalTo($saved->login_at));
        $this->assertTrue($passwordTime->equalTo($saved->password_updated_at));

        $public = json_decode($saved->toJson(), true);

        $this->assertSame($id, $public['id']);
        $this->assertArrayNotHasKey('login_at', $public);
        $this->assertArrayNotHasKey('password_updated_at', $public);

        $saved->makeVisible([
            'login_at',
            'password_updated_at',
        ]);

        $dates = json_decode($saved->toJson(), true);

        $this->assertSame($loginTime->toJSON(), $dates['login_at']);
        $this->assertSame($passwordTime->toJSON(), $dates['password_updated_at']);
    }

    public function test_legacy_zero_dates_are_not_recorded_events(): void
    {
        // 엄격 모드에서도 기존 DB의 0 날짜를 그대로 읽는다.
        $user = (new User())->newFromBuilder([
            'login_at' => '0000-00-00 00:00:00',
            'password_updated_at' => '0000-00-00 00:00:00',
        ]);

        $user->setVisible([
            'login_at',
            'password_updated_at',
        ]);

        $this->assertNull($user->login_at);
        $this->assertNull($user->password_updated_at);

        $this->assertSame(
            [
                'login_at' => null,
                'password_updated_at' => null,
            ],
            json_decode($user->toJson(), true),
        );
    }
}
