<?php

/**
 * Class LoginTest
 *
 * @category    Tests
 * @package     Tests\Browser
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

/**
 * Class LoginTest
 *
 * @category    Tests
 * @package     Tests\Browser
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LoginTest extends DuskTestCase
{
    #[Group('login')]
    public function test_dashboard_access_before_and_after_logout(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(new Login)
                ->waitFor('input[name="email"]')
                ->type('email', static::$browserSettings['admin_email'])
                ->type('password', static::$browserSettings['admin_password'])
                ->click('button[type="submit"]')
                ->waitUntilMissing('input[name="password"]')
                ->visit('/settings/dashboard')
                ->waitForLocation('/settings/dashboard')
                ->assertSee(static::$browserSettings['admin_display_name'])
                ->screenshot('authenticated-dashboard')
                ->storeConsoleLog('authenticated-dashboard')
                ->visit('/auth/logout')
                ->visit('/settings/dashboard')
                ->waitForLocation('/auth/login')
                ->assertPresent('input[name="password"]')
                ->screenshot('logged-out-login')
                ->storeConsoleLog('logged-out-login');
        });
    }
}
