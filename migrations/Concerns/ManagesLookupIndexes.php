<?php

declare(strict_types=1);

namespace Xpressengine\Migrations\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;

trait ManagesLookupIndexes
{
    private static function addLookupIndexes(Blueprint $table, array $indexes = self::LOOKUP_INDEXES): void
    {
        foreach ($indexes as $name => $columns) {
            $table->index($columns, $name);
        }
    }

    private function missingLookupIndexes(string $table, ?Builder $schema = null): array
    {
        $schema ??= Schema::getFacadeRoot();
        $missing = self::LOOKUP_INDEXES;

        foreach ($schema->getIndexes($table) as $index) {
            foreach ($missing as $name => $columns) {
                // 더 긴 복합 인덱스도 선두 열이 같으면 같은 조회를 지원한다.
                if (array_slice($index['columns'], 0, count($columns)) === $columns) {
                    unset($missing[$name]);
                }
            }
        }

        return $missing;
    }

    private function ensureLookupIndexes(string $table, ?Builder $schema = null): void
    {
        $schema ??= Schema::getFacadeRoot();

        $missing = $this->missingLookupIndexes(
            $table,
            $schema,
        );

        if ($missing !== []) {
            $schema->table(
                $table,
                static fn (Blueprint $blueprint) => self::addLookupIndexes($blueprint, $missing),
            );
        }
    }
}
