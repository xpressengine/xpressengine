<?php

/**
 * Class CounterMigration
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

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Xpressengine\Support\Migration;

/**
 * Class CounterMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CounterMigration extends Migration
{
    private const string TABLE = 'counter_log';

    public function install(): void
    {
        $this->createCounterLog();
    }

    public function installed(string $siteKey = 'default'): void
    {
        $this->storeCounterConfig($siteKey);

    }

    public function checkUpdated($installedVersion = null): bool
    {
        return Schema::hasColumn(self::TABLE, 'site_key');
    }

    public function update($installedVersion = null): void
    {
        $this->ensureSiteKeyColumn();
    }

    private function createCounterLog(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            return;
        }

        Schema::create(
            self::TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->bigIncrements('id')
                    ->comment('ID');

                $blueprint->string('counter_name', 36)
                    ->comment('counter name');

                $blueprint->string('counter_option', 36)
                    ->comment('counter option');

                $blueprint->string('target_id', 36)
                    ->comment('target ID');

                $blueprint->string('user_id', 36)
                    ->comment('user ID');

                $blueprint->integer('point')
                    ->default(1)
                    ->comment('point');

                $blueprint->string('ipaddress', 16)
                    ->comment('IP address');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
                $blueprint->index([
                    'target_id',
                    'user_id',
                ]);
                $blueprint->index([
                    'target_id',
                    'counter_name',
                ]);
            }
        );
    }

    private function storeCounterConfig(string $siteKey): void
    {
        DB::table('config')->insertOrIgnore([
            'name' => 'counter',
            'vars' => '{}',
            'site_key' => $siteKey,
        ]);
    }

    private function ensureSiteKeyColumn(): void
    {
        if (Schema::hasColumn(self::TABLE, 'site_key')) {
            return;
        }

        Schema::table(
            self::TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
            }
        );
    }
}
