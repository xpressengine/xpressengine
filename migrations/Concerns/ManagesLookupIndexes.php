<?php

/**
 * Trait ManagesLookupIndexes
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Trait ManagesLookupIndexes
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ManagesLookupIndexes
{
    private static function addLookupIndexes(Blueprint $table, array $indexes): void
    {
        foreach ($indexes as $name => $columns) {
            $table->index($columns, $name);
        }
    }

    private function missingLookupIndexes(string $table, array $indexes, ?Builder $schema = null): array
    {
        $schema ??= Schema::getFacadeRoot();

        return self::uncoveredLookupIndexes($indexes, $schema->getIndexes($table));
    }

    private static function uncoveredLookupIndexes(array $missing, array $existing): array
    {
        foreach ($existing as $index) {
            foreach ($missing as $name => $columns) {
                // 더 긴 복합 인덱스도 선두 열이 같으면 같은 조회를 지원한다.
                if (array_slice($index['columns'], 0, count($columns)) === $columns) {
                    unset($missing[$name]);
                }
            }
        }

        return $missing;
    }

    private function ensureLookupIndexes(string $table, array $indexes, ?Builder $schema = null): void
    {
        $schema ??= Schema::getFacadeRoot();

        $existing = $schema->getIndexes($table);
        $missing = self::uncoveredLookupIndexes($indexes, $existing);

        if ($missing === []) {
            return;
        }

        $schema->table($table, static function (Blueprint $blueprint) use ($existing, $missing): void {
            // 3.2.4의 WIDGETBOX_INDEX처럼 이름은 같고 열 순서만 다른 일반 인덱스를 교체한다.
            foreach ($existing as $index) {
                if ($index['primary'] || $index['unique']) {
                    continue;
                }

                foreach ($missing as $name => $columns) {
                    if (
                        strcasecmp($index['name'], $name) === 0
                        && count($index['columns']) === count($columns)
                        && array_diff($index['columns'], $columns) === []
                    ) {
                        $blueprint->dropIndex($index['name']);
                    }
                }
            }

            self::addLookupIndexes($blueprint, $missing);
        });
    }
}
