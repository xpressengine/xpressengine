<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\CoreMigrationTestCase;
use Xpressengine\Migrations\DocumentMigration;
use Xpressengine\Migrations\MenuMigration;
use Xpressengine\Migrations\RoutingMigration;
use Xpressengine\Migrations\StorageMigration;
use Xpressengine\Migrations\TableIndexMigration;
use Xpressengine\Migrations\TagMigration;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class TableIndexMigrationTest extends CoreMigrationTestCase
{
    #[TestWith([''])]
    #[TestWith(['xe_'])]
    public function test_install_and_update_preserve_equivalent_indexes(string $prefix): void
    {
        DB::connection()->setTablePrefix($prefix);
        foreach ([new MenuMigration, new DocumentMigration, new StorageMigration, new RoutingMigration, new TagMigration] as $migration) {
            $migration->install();
        }
        $indexes = new TableIndexMigration;
        self::assertFalse($indexes->checkUpdated());
        $indexes->install();
        self::assertTrue($indexes->checkUpdated());
        self::assertTrue(Schema::hasIndex('menu_closure', ['ancestor', 'depth']));
        self::assertTrue(Schema::hasIndex('menu_closure', ['descendant', 'depth']));
        self::assertTrue(Schema::hasIndex('documents', ['instance_id', 'status', 'display', 'published']));
        self::assertTrue(Schema::hasIndex('fileables', ['fileable_id', 'created_at']));
        self::assertTrue(Schema::hasIndex('instance_route', ['url']));
        self::assertTrue(Schema::hasIndex('taggables', ['taggable_id']));

        Schema::table('menu_closure', static function (Blueprint $table): void {
            $table->dropIndex('ancestor_depth_index');
            $table->dropIndex('descendant_depth_index');
            $table->index(['ancestor', 'depth', 'descendant'], 'custom_tree');
        });
        self::assertFalse($indexes->checkUpdated());
        $indexes->update();
        $indexes->update();
        self::assertTrue($indexes->checkUpdated());
        self::assertTrue(Schema::hasIndex('menu_closure', 'custom_tree'));
        self::assertFalse(Schema::hasIndex('menu_closure', ['ancestor', 'depth']));
        self::assertTrue(Schema::hasIndex('menu_closure', ['descendant', 'depth']));

        config(['session.driver' => 'database', 'session.table' => 'custom_sessions']);
        $indexes->update();
        self::assertFalse(Schema::hasTable('custom_sessions'));
        Schema::create('custom_sessions', static fn (Blueprint $table) => $table->integer('last_activity'));
        self::assertFalse($indexes->checkUpdated());
        $indexes->update();
        self::assertTrue(Schema::hasIndex('custom_sessions', ['last_activity']));
        self::assertTrue($indexes->checkUpdated());
    }
}
