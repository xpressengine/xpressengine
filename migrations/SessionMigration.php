<?php

/**
 * Class SessionMigration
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

use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\DB;
use Xpressengine\Support\Migration;

/**
 * Class SessionMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SessionMigration extends Migration
{
    use Concerns\ManagesLookupIndexes;

    private const array LOOKUP_INDEXES = [
        'last_activity_index' => ['last_activity'],
    ];

    public function install(): void
    {
        $this->update();
    }

    public function checkUpdated($installedVersion = null): bool
    {
        $table = config('session.table', 'sessions');
        $schema = $this->sessionSchema($table);

        return $schema === null || $this->missingLookupIndexes($table, self::LOOKUP_INDEXES, $schema) === [];
    }

    public function update($installedVersion = null): void
    {
        $table = config('session.table', 'sessions');
        $schema = $this->sessionSchema($table);

        if ($schema !== null) {
            $this->ensureLookupIndexes($table, self::LOOKUP_INDEXES, $schema);
        }
    }

    private function sessionSchema(string $table): ?Builder
    {
        if (config('session.driver') !== 'database') {
            return null;
        }

        $schema = DB::connection(config('session.connection'))->getSchemaBuilder();

        return $schema->hasTable($table) && $schema->hasColumn(
            $table,
            'last_activity'
        ) ? $schema : null;
    }
}
