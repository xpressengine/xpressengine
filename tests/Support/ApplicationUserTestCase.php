<?php

/**
 * Class ApplicationUserTestCase
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Support;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

/**
 * Class ApplicationUserTestCase
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class ApplicationUserTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function user(string $rating = Rating::USER): User
    {
        $id = (string) Str::uuid();

        DB::table('user')->insert([
            'id' => $id,
            'login_id' => $id,
            'display_name' => 'Member'.Str::random(8),
            'rating' => $rating,
            'status' => User::STATUS_ACTIVATED,
        ]);

        return User::findOrFail($id);
    }
}
