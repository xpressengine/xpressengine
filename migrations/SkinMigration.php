<?php

/**
 * Class SkinMigration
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
 * Class SkinMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinMigration extends Migration
{
    public function installed(string $siteKey = 'default'): void
    {
        $this->seedSkinDefaults(
            $siteKey,
        );
    }

    private function seedSkinDefaults(string $siteKey = 'default'): void
    {
        $configs = [
            'skins' => '[]',
            'skins.selected' => '[]',
            'skins.configs' => '[]',
        ];

        $rows = [];

        foreach ($configs as $name => $vars) {
            $rows[] = [
                'name' => $name,
                'vars' => $vars,
                'site_key' => $siteKey,
            ];
        }

        DB::table('config')->insertOrIgnore(
            $rows,
        );
    }
}
