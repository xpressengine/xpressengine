<?php

/**
 * Class LoginTest
 *
 * @category    Tests
 * @package     Tests\Browser
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LoginTest extends DuskTestCase
{
    #[Group('login')]
    public function test_dashboard_access_across_logout(): void
    {
        $this->browse(function (Browser $browser) {
            $browser
                ->visit(new Login)
                ->waitFor('input[name="email"]')
                ->type('email', self::$browserSettings['admin_email'])
                ->type('password', self::$browserSettings['admin_password'])
                ->click('button[type="submit"]')
                ->waitUntilMissing('input[name="password"]')
                ->visit('/settings/dashboard')
                ->waitForLocation('/settings/dashboard')
                ->assertSee(self::$browserSettings['admin_display_name'])
                ->screenshot('authenticated-dashboard')
                ->storeConsoleLog('authenticated-dashboard');

            foreach (['desktop' => [1_440, 900], 'mobile' => [390, 844]] as $mode => [$width, $height]) {
                $browser->resize($width, $height);

                foreach ([
                    'setting' => 'form',
                    'register' => 'input[name="password_rules[min]"]',
                    'captcha' => '#captcha-default',
                    'extension/installed' => '.panel',
                    'category' => '.panel',
                    'menu' => '#menuContainer',
                ] as $page => $selector) {
                    $path = '/settings/'.$page;
                    $name = $mode.'-'.str_replace('/', '-', $page);
                    $browser->visit($path)->waitForLocation($path)->assertPresent($selector)
                        ->screenshot($name)->storeConsoleLog($name);
                }
            }

            $browser->resize(1_440, 900)
                ->visit('/auth/logout')
                ->visit('/settings/dashboard')
                ->waitForLocation('/auth/login')
                ->assertPresent('input[name="password"]')
                ->screenshot('logged-out-login')
                ->storeConsoleLog('logged-out-login');
        });
    }
}
