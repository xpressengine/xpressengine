<?php

/**
 * Class SiteMigration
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
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Xpressengine\Support\Migration;

/**
 * Class SiteMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SiteMigration extends Migration
{
    private const string SITE_TABLE = 'site';

    private const string SITE_KEY_COLUMN = 'site_key';

    private const string HOST_COLUMN = 'host';

    private const string CREATED_AT_COLUMN = 'created_at';

    private const string UPDATED_AT_COLUMN = 'updated_at';

    private const string DEFAULT_SITE_KEY = 'default';

    public function install(): void
    {
        $this->createSite();
    }

    public function installed(string|bool $siteKey = false): void
    {
        if ($siteKey !== false && $siteKey !== self::DEFAULT_SITE_KEY) {
            return;
        }

        $this->storeDefaultSite();
    }

    public function checkUpdated($installedVersion = null): bool
    {
        return $this->hasCreatedAtColumn()
            && Schema::hasColumn(self::SITE_TABLE, self::UPDATED_AT_COLUMN);
    }

    private function hasCreatedAtColumn(): bool
    {
        return Schema::hasColumn(
            table: self::SITE_TABLE,
            column: self::CREATED_AT_COLUMN,
        );
    }

    public function update($installedVersion = null): void
    {
        if (! $this->checkUpdated($installedVersion)) {
            $this->createTimestampColumns();
        }
    }

    private function createSite(): void
    {
        if (Schema::hasTable(self::SITE_TABLE)) {
            return;
        }

        Schema::create(
            table: self::SITE_TABLE,
            callback: function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string(self::SITE_KEY_COLUMN)
                    ->comment('site key');

                $blueprint->string(self::HOST_COLUMN)
                    ->comment('host');

                $this->addTimestampColumns($blueprint);

                $blueprint->primary(self::SITE_KEY_COLUMN);
            },
        );
    }

    private function storeDefaultSite(): void
    {
        $url = (string) Config::get('app.url');
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            throw new RuntimeException('Unable to extract a host from app.url.');
        }

        $port = parse_url($url, PHP_URL_PORT);

        if ($port !== null) {
            $host .= ':'.$port;
        }

        DB::table(self::SITE_TABLE)->insertOrIgnore([
            self::HOST_COLUMN => $host,
            self::SITE_KEY_COLUMN => self::DEFAULT_SITE_KEY,
        ]);
    }

    private function createTimestampColumns(): void
    {
        Schema::table(
            table: self::SITE_TABLE,
            callback: function (Blueprint $blueprint): void {
                $this->addTimestampColumns(
                    $blueprint,
                    Schema::getConnection()->getDriverName() !== 'sqlite'
                );
            },
        );
    }

    private function addTimestampColumns(Blueprint $blueprint, bool $currentDefault = true): void
    {
        if (! Schema::hasColumn(self::SITE_TABLE, self::CREATED_AT_COLUMN)) {
            $createdAt = $blueprint->timestamp(self::CREATED_AT_COLUMN)
                ->nullable()
                ->comment('site created date');

            if ($currentDefault) {
                $createdAt->useCurrent();
            }
            $blueprint->index(self::CREATED_AT_COLUMN);
        }

        if (! Schema::hasColumn(self::SITE_TABLE, self::UPDATED_AT_COLUMN)) {
            $updatedAt = $blueprint->timestamp(self::UPDATED_AT_COLUMN)
                ->nullable()
                ->comment('site updated date');

            if ($currentDefault) {
                $updatedAt->useCurrent();
            }

            if (in_array(Schema::getConnection()->getDriverName(), [
                'mysql',
                'mariadb',
            ], true)) {
                $updatedAt->useCurrentOnUpdate();
            }

            $blueprint->index(self::UPDATED_AT_COLUMN);
        }
    }
}
