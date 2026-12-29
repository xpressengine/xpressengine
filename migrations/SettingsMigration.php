<?php

/**
 * Class SettingsMigration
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

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Xpressengine\Support\Migration;

/**
 * Class SettingsMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingsMigration extends Migration
{
    private const string ADMIN_LOG_TABLE = 'admin_log';

    private const string ADMIN_LOG_TARGET_ID_COLUMN = 'target_id';

    public function install(): void
    {
        $this->createAdminLogTable();
    }

    public function installed(string $siteKey = 'default'): void
    {
        $this->seedSettingsConfig($siteKey);
        $this->seedSettingsPermissions($siteKey);

    }

    private function createAdminLogTable(): void
    {
        if (Schema::hasTable(self::ADMIN_LOG_TABLE)) {
            return;
        }

        Schema::create(
            table: self::ADMIN_LOG_TABLE,
            callback: static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('Log ID');

                $blueprint->string('type', 255)
                    ->comment('logger type');

                $blueprint->string('user_id', 36)
                    ->comment('user id');

                $blueprint->char('method', 10)
                    ->comment('http method of request');

                $blueprint->string('url', 1_000)
                    ->comment('url of request');

                $blueprint->text('parameters')
                    ->comment('parameters of request');

                $blueprint->string('summary', 2_000)
                    ->comment('summary for request');

                $blueprint->text('data')
                    ->comment('extra data for request');

                $blueprint->string(self::ADMIN_LOG_TARGET_ID_COLUMN, 1_000)
                    ->nullable()
                    ->comment('target ID');

                $blueprint->string('ipaddress', 16)
                    ->comment('ip address');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->index()
                    ->comment('created date');

                $blueprint->timestamp('updated_at')
                    ->nullable()
                    ->index()
                    ->comment('updated date');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
                $blueprint->primary('id');
            },
        );
    }

    private function seedSettingsConfig(string $siteKey): void
    {
        DB::table('config')->insertOrIgnore([
            'name' => 'settings',
            'vars' => json_encode([], flags: JSON_THROW_ON_ERROR),
            'site_key' => $siteKey,
        ]);
    }

    private function seedSettingsPermissions(string $siteKey): void
    {
        $timestamp = $this->nowTimestamp();

        DB::table('permissions')->insertOrIgnore([
            [
                'site_key' => $siteKey,
                'name' => 'settings',
                'grants' => json_encode([], flags: JSON_THROW_ON_ERROR),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'site_key' => $siteKey,
                'name' => 'settings.user',
                'grants' => json_encode([], flags: JSON_THROW_ON_ERROR),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ]);
    }

    public function checkUpdated($installedVersion = null): bool
    {
        return $this->hasAdminLogTargetIdColumn()
            && $this->hasAdminLogSiteKeyColumn();
    }

    public function update($installedVersion = null): void
    {
        if (! $this->hasAdminLogTargetIdColumn()) {
            $this->createAdminLogTargetIdColumn();
        }

        if (! $this->hasAdminLogSiteKeyColumn()) {
            $this->createAdminLogSiteKeyColumn();
        }
    }

    private function hasAdminLogTargetIdColumn(): bool
    {
        return Schema::hasColumn(
            table: self::ADMIN_LOG_TABLE,
            column: self::ADMIN_LOG_TARGET_ID_COLUMN,
        );
    }

    private function hasAdminLogSiteKeyColumn(): bool
    {
        return Schema::hasColumn(
            table: self::ADMIN_LOG_TABLE,
            column: 'site_key',
        );
    }

    private function createAdminLogTargetIdColumn(): void
    {
        Schema::table(
            table: self::ADMIN_LOG_TABLE,
            callback: static function (Blueprint $blueprint): void {
                $blueprint->string(self::ADMIN_LOG_TARGET_ID_COLUMN, length: 1_000)
                    ->nullable()
                    ->comment('target ID')
                    ->after('data');
            },
        );
    }

    private function createAdminLogSiteKeyColumn(): void
    {
        Schema::table(
            table: self::ADMIN_LOG_TABLE,
            callback: static function (Blueprint $blueprint): void {
                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
            },
        );
    }

    private function nowTimestamp(): string
    {
        return Carbon::now()->format('Y-m-d H:i:s');
    }
}
