<?php

/**
 * Class PluginMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use Illuminate\Support\Facades\DB;
use Xpressengine\Support\Migration;

/**
 * Class PluginMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginMigration extends Migration
{
    public function installed(string $siteKey = 'default'): void
    {
        $this->seedPluginConfig(
            $siteKey,
        );
    }

    private function seedPluginConfig(string $siteKey): void
    {
        $pluginConfigVars = json_encode(
            value: ['composer_home' => 'storage/framework/.composer'],
            flags: JSON_THROW_ON_ERROR,
        );

        DB::table('config')->insertOrIgnore([
            'name' => 'plugin',
            'vars' => $pluginConfigVars,
            'site_key' => $siteKey,
        ]);
    }
}
