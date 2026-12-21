<?php

declare(strict_types=1);

namespace Xpressengine\Migrations;

use Generator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\DB;
use Xpressengine\Support\Migration;

final class TableIndexMigration extends Migration
{
    private const array INDEXES = [
        'menu_closure' => [
            'ancestor_depth_index' => ['ancestor', 'depth'],
            'descendant_depth_index' => ['descendant', 'depth'],
        ],
        'documents' => [
            'document_instance_index' => ['instance_id', 'status', 'display', 'published']
        ],
        'fileables' => [
            'fileable_index' => ['fileable_id', 'created_at']
        ],
        'instance_route' => [
            'url_index' => ['url']
        ],
        'taggables' => [
            'taggable_index' => ['taggable_id']
        ],
    ];

    public function install(): void
    {
        $this->update();
    }

    public function checkUpdated($installedVersion = null): bool
    {
        return ! $this->missingIndexes()->valid();
    }

    public function update($installedVersion = null): void
    {
        foreach ($this->missingIndexes() as [$schema, $table, $name, $columns]) {
            $schema->table($table, static function (Blueprint $blueprint) use ($columns, $name): void {
                $blueprint->index($columns, $name);
            });
        }
    }

    private function missingIndexes(): Generator
    {
        $schema = DB::connection()->getSchemaBuilder();
        foreach (self::INDEXES as $table => $indexes) {
            yield from $this->missingForTable($schema, $table, $indexes);
        }

        // DB 세션 테이블은 별도 연결에서 운영하거나 외부에서 관리할 수 있다.
        if (config('session.driver') === 'database') {
            $sessions = DB::connection(config('session.connection'))->getSchemaBuilder();
            $table = config('session.table', 'sessions');
            if ($sessions->hasTable($table) && $sessions->hasColumn($table, 'last_activity')) {
                yield from $this->missingForTable($sessions, $table, ['last_activity_index' => ['last_activity']]);
            }
        }
    }

    private function missingForTable(Builder $schema, string $table, array $indexes): Generator
    {
        $existing = $schema->getIndexes($table);
        foreach ($indexes as $name => $columns) {
            foreach ($existing as $index) {
                // 더 긴 복합 인덱스도 선두 열이 같으면 같은 조회를 지원한다.
                if (array_slice($index['columns'], 0, count($columns)) === $columns) {
                    continue 2;
                }
            }

            yield [$schema, $table, $name, $columns];
        }
    }
}
