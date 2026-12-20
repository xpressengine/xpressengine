<?php

/**
 * Class InstallTest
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
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\Install;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

/**
 * Class InstallTest
 *
 * @category    Tests
 * @package     Tests\Browser
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstallTest extends DuskTestCase
{
    #[Group('install')]
    public function test_installation_redirects_home(): void
    {
        self::assertFileDoesNotExist(storage_path('app/installed'));

        $this->browse(function (Browser $browser) {
            $browser->visit(new Install)
                ->click('.start_content .__xe_btn_next')
                ->waitFor('.__xe_step[data-step="1"] .__xe_btn_next', 15)
                ->click('.__xe_step[data-step="1"] .__xe_btn_next')
                ->waitFor('.agree-area .xe-label-text')
                ->click('.agree-area .xe-label-text')
                ->assertChecked('#__xe_agree')
                ->click('.__xe_step[data-step="2"] .btn-next')
                ->waitFor('input[name="database_name"]')
                ->type('database_host', static::$browserSettings['database_host'])
                ->type('database_port', (string) static::$browserSettings['database_port'])
                ->type('database_name', static::$browserSettings['database_name'])
                ->type('database_user_name', static::$browserSettings['database_user_name'])
                ->type('database_password', static::$browserSettings['database_password'])
                ->click('.__xe_btn_db_test')
                ->waitForTextIn('.db-test-result', 'Connection successful!', 15)
                ->type('web_url', static::$browserSettings['url'])
                ->type('admin_email', static::$browserSettings['admin_email'])
                ->type('admin_login_id', static::$browserSettings['admin_login_id'])
                ->type('admin_display_name', static::$browserSettings['admin_display_name'])
                ->type('admin_password', static::$browserSettings['admin_password'])
                ->type(
                    'admin_password_confirmation',
                    static::$browserSettings['admin_password']
                )
                ->click('.__xe_btn_submit')
                ->waitForLocation('/', 60)
                ->assertPathIs('/')
                ->screenshot('installation-complete')
                ->storeConsoleLog('installation-complete');
        });

        clearstatcache();

        self::assertFileExists(storage_path('app/installed'));
    }

    #[Group('install')]
    #[Depends('test_installation_redirects_home')]
    public function test_login_form_after_installation(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(new Login)
                ->waitFor('input[name="email"]')
                ->assertPresent('input[name="password"]')
                ->assertPresent('button[type="submit"]');
        });
    }
}
