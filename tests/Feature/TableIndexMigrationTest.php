<?php

/**
 * Class TableIndexMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\CoreMigrationTestCase;
use Xpressengine\Migrations\DocumentMigration;
use Xpressengine\Migrations\MenuMigration;
use Xpressengine\Migrations\RoutingMigration;
use Xpressengine\Migrations\SessionMigration;
use Xpressengine\Migrations\StorageMigration;
use Xpressengine\Migrations\TagMigration;
use Xpressengine\Migrations\WidgetboxMigration;

/**
 * Class TableIndexMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class TableIndexMigrationTest extends CoreMigrationTestCase
{
    public static function indexes(): iterable
    {
        foreach (['', 'xe_'] as $prefix) {
            yield $prefix.'ancestor' => [
                $prefix,
                MenuMigration::class,
                'menu_closure',
                'ancestor_depth_index',
                [
                    'ancestor',
                    'depth',
                ],
            ];

            yield $prefix.'descendant' => [
                $prefix,
                MenuMigration::class,
                'menu_closure',
                'descendant_depth_index',
                [
                    'descendant',
                    'depth',
                ],
            ];

            yield $prefix.'documents' => [
                $prefix,
                DocumentMigration::class,
                'documents',
                'document_instance_index',
                [
                    'instance_id',
                    'status',
                    'display',
                    'published',
                ],
            ];

            yield $prefix.'fileables' => [
                $prefix,
                StorageMigration::class,
                'fileables',
                'fileable_index',
                [
                    'fileable_id',
                    'created_at',
                ],
            ];

            yield $prefix.'routes' => [
                $prefix,
                RoutingMigration::class,
                'instance_route',
                'url_index',
                [
                    'url',
                ],
            ];

            yield $prefix.'tags' => [
                $prefix,
                TagMigration::class,
                'taggables',
                'taggable_index',
                [
                    'taggable_id',
                ],
            ];

            yield $prefix.'widgetbox' => [
                $prefix,
                WidgetboxMigration::class,
                'widgetbox_history',
                'WIDGETBOX_INDEX',
                [
                    'site_key',
                    'widgetbox_id',
                ],
            ];
        }
    }

    #[DataProvider('indexes')]
    public function test_table_installs_and_repairs_its_own_index(
        string $prefix,
        string $migrationClass,
        string $table,
        string $indexName,
        array $columns,
    ): void {
        DB::connection()->setTablePrefix($prefix);
        $migration = new $migrationClass();

        $migration->install();

        self::assertTrue(Schema::hasIndex($table, $columns));
        self::assertTrue($migration->checkUpdated());

        Schema::table(
            $table,
            static fn (Blueprint $blueprint) => $blueprint->dropIndex($indexName),
        );

        self::assertFalse($migration->checkUpdated());

        // 복구 후 다시 실행해도 같은 인덱스를 중복 생성하지 않아야 한다.
        $migration->update();
        $migration->update();

        self::assertTrue(Schema::hasIndex($table, $columns));
        self::assertTrue($migration->checkUpdated());
    }

    public function test_longer_widgetbox_index_keeps_primary_key(): void
    {
        $migration = new WidgetboxMigration();
        $migration->install();

        Schema::table('widgetbox_history', static function (Blueprint $table): void {
            $table->dropIndex('WIDGETBOX_INDEX');
            $table->index(['site_key', 'widgetbox_id', 'created_at'], 'history_by_date');
        });

        self::assertTrue($migration->checkUpdated());

        $migration->update();

        self::assertTrue(Schema::hasIndex('widgetbox', ['site_key', 'id'], 'primary'));
        self::assertTrue(Schema::hasIndex('widgetbox_history', 'history_by_date'));
        self::assertFalse(Schema::hasIndex('widgetbox_history', ['site_key', 'widgetbox_id']));
    }

    public function test_menu_preserves_equivalent_custom_index(): void
    {
        $menu = new MenuMigration();
        $menu->install();

        Schema::table('menu_closure', static function (Blueprint $table): void {
            $table->dropIndex('ancestor_depth_index');
            $table->dropIndex('descendant_depth_index');
            $table->index(['ancestor', 'depth', 'descendant'], 'custom_tree');
        });

        $menu->update();

        self::assertTrue($menu->checkUpdated());
        self::assertTrue(Schema::hasIndex('menu_closure', 'custom_tree'));
        self::assertFalse(Schema::hasIndex('menu_closure', ['ancestor', 'depth']));
        self::assertTrue(Schema::hasIndex('menu_closure', ['descendant', 'depth']));
    }

    public function test_sessions_index_requires_existing_db_table(): void
    {
        DB::connection()->setTablePrefix('xe_');

        config([
            'session.driver' => 'database',
            'session.table' => 'custom_sessions',
        ]);

        $sessions = new SessionMigration();

        $sessions->install();

        self::assertFalse(Schema::hasTable('custom_sessions'));

        Schema::create(
            'custom_sessions',
            static fn (Blueprint $table) => $table->integer('last_activity'),
        );

        config(['session.driver' => 'file']);

        $sessions->update();

        self::assertFalse(Schema::hasIndex('custom_sessions', ['last_activity']));

        config(['session.driver' => 'database']);

        self::assertFalse($sessions->checkUpdated());

        $sessions->update();

        self::assertTrue(Schema::hasIndex('custom_sessions', ['last_activity']));
        self::assertTrue($sessions->checkUpdated());
    }
}
