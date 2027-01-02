<?php

/**
 * Class DynamicFieldDdlTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Facades\XeConfig;
use App\FieldTypes\Text;
use Error;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Repositories\CacheDecorator;
use Xpressengine\Config\Repositories\DatabaseRepository;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\DynamicField\ColumnDataType;
use Xpressengine\DynamicField\ColumnEntity;
use Xpressengine\DynamicField\ConfigHandler;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler;
use Xpressengine\Migrations\DynamicFieldMigration;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container;

/**
 * Class DynamicFieldDdlTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DynamicFieldDdlTest extends TestCase
{
    private $db;

    private $handler;

    private $type;

    private $trigger;

    private ConfigManager $configManager;

    public static function transactionOutcomes(): array
    {
        return [
            'commit' => [
                true,
            ],
            'rollback' => [
                false,
            ],
        ];
    }

    #[DataProvider('transactionOutcomes')]
    public function test_field_ddl_preserves_pending_writes(bool $commit): void
    {
        $this->assertCallerOutcome(
            fn () => $this->handler->create($this->field('first')),
            $commit,
        );

        if (! $commit) {
            $this->handler->create($this->field('first'));

            $this->assertSame(1, count($this->handler->gets('user')));
        }
    }

    public static function missingTables(): array
    {
        return [
            'type missing' => [
                false,
            ],
            'revision missing' => [
                true,
            ],
        ];
    }

    #[DataProvider('missingTables')]
    public function test_missing_table_repair_preserves_data(bool $keepType): void
    {
        $this->type->createTypeTable();
        $kept = $keepType ? $this->type->getTableName() : $this->type->getRevisionTableName();
        $missing = $keepType
            ? $this->type->getRevisionTableName()
            : $this->type->getTableName();

        $row = $this->valueRow(! $keepType);
        $this->db->table($kept)->insert($row);
        $before = (array) $this->db->table($kept)->first();

        $this->db->getSchemaBuilder()->drop($missing);

        $this->handler->create($this->field('first'));
        $this->handler->create($this->field('second'));

        $this->assertTrue($this->db->getSchemaBuilder()->hasTable($missing));
        $this->assertSame($before, (array) $this->db->table($kept)->first());
        $this->assertSame(1, $this->db->table($kept)->count());
        $this->assertSame(2, count($this->handler->gets('user')));
    }

    public function test_second_table_failure_allows_lossless_retry(): void
    {
        // RegisterHandler::add() accepts a class name, not an instance as its PHPDoc implies.
        /** @noinspection PhpParamsInspection */
        $this->handler->getRegisterHandler()
            ->add(RevisionFailureText::class);

        $type = new RevisionFailureText($this->handler);

        RevisionFailureText::$failRevision = true;

        $this->db->beginTransaction();
        $this->db->table('caller_writes')->insert(['id' => 1]);

        try {
            $this->handler->create($this->field('first', RevisionFailureText::getId()));

            $this->fail('The duplicate revision column must fail in the database.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('revision_id', $e->getMessage());
        } finally {
            RevisionFailureText::$failRevision = false;
        }

        $this->assertTrue($this->db->getPdo()->inTransaction());

        $this->assertSame(1, $this->db->transactionLevel());

        $this->db->rollBack();

        $this->assertSame(0, $this->db->table('caller_writes')->count());

        // Finish the failed caller transaction before inspecting/reusing newly published DDL.
        $schema = $this->db->getSchemaBuilder();

        $this->assertTrue($schema->hasTable($type->getTableName()));
        $this->assertFalse($schema->hasTable($type->getRevisionTableName()));
        $this->assertNull($this->handler->getConfigHandler()->get('user', 'first'));

        $pendingPrefix = $this->db->getTablePrefix().'pending_';

        $this->assertSame([], array_values(array_filter(
            $schema->getTableListing(),
            fn ($table) => str_starts_with($table, $pendingPrefix),
        )));

        $row = $this->valueRow(false) + ['revision_id' => 'retained'];
        $this->db->table($type->getTableName())->insert($row);
        $before = (array) $this->db->table($type->getTableName())->first();

        $this->db->beginTransaction();
        $this->db->table('caller_writes')->insert(['id' => 1]);

        $this->handler->create($this->field('first', RevisionFailureText::getId()));

        $this->assertTrue($this->db->getPdo()->inTransaction());

        $this->db->commit();

        $this->assertTrue($schema->hasTable($type->getRevisionTableName()));
        $this->assertSame($before, (array) $this->db->table($type->getTableName())->first());
        $this->assertSame(1, count($this->handler->gets('user')));
        $this->assertSame(1, $this->db->table('caller_writes')->count());
    }

    public function test_config_error_reverts_parent_keeps_tables(): void
    {
        $prefix = $this->db->getTablePrefix();
        $this->trigger = $prefix.'reject_field';
        $this->db->unprepared('CREATE TRIGGER `'.$this->trigger.'` BEFORE INSERT ON `'.$prefix.'config` '
            ."FOR EACH ROW BEGIN IF NEW.name = 'dynamicField.user.first' THEN "
            ."SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'reject field config'; END IF; END");

        try {
            $this->handler->create($this->field('first'));

            $this->fail('The field configuration insert must fail.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('reject field config', $e->getMessage());
        }

        $this->assertSame(0, $this->db
            ->table('config')
            ->where(
                'name',
                '<>',
                'dynamicField',
            )
            ->count());

        $this->assertSame(
            1,
            $this->db->table('config')->where('name', 'dynamicField')->count(),
        );
        $this->assertNull($this->handler->getConfigHandler()->get('user', 'first'));
        $this->assertNull($this->handler->getConfigHandler()->parent('user'));

        $before = $this->seedBothTables();

        $this->db->unprepared('DROP TRIGGER `'.$this->trigger.'`');

        $this->trigger = null;

        $this->handler->create($this->field('first'));
        $this->handler->create($this->field('second'));

        $this->assertSame(
            1,
            $this->db->table('config')->where('name', 'dynamicField.user.first')->count(),
        );
        $this->assertSame(2, count($this->handler->gets('user')));
        $this->assertBothTablesUnchanged($before);
    }

    public function test_failed_removal_allows_board_rollback(): void
    {
        $this->handler->create($this->field('first'));
        $this->db->getSchemaBuilder()->drop($this->type->getTableName());
        $this->db->beginTransaction();
        $this->db->table('caller_writes')->insert(['id' => 1]);

        try {
            $this->handler->drop($this->handler->getConfigHandler()->get('user', 'first'));

            $this->fail('Removing data from a missing table must fail.');
        } catch (QueryException $error) {
            $this->assertSame('42S02', $error->getCode());
        }

        $this->assertSame(1, $this->db->transactionLevel());

        $this->assertNotNull($this->handler->getConfigHandler()->get('user', 'first'));

        $this->db->rollBack();

        $this->assertSame(0, $this->db->table('caller_writes')->count());
    }

    public function test_new_field_keeps_shared_tables_and_revisions(): void
    {
        $this->handler->create($this->field('first'));

        $before = $this->seedBothTables();

        $this->handler->create($this->field('second'));

        $this->assertBothTablesUnchanged($before);
        $this->assertSame(2, count($this->handler->gets('user')));
    }

    public function test_migration_repairs_current_values_used_only_by_secondary_sites(): void
    {
        $this->configManager->set('dynamicField', ['protect' => false]);

        foreach (['secondary', 'third'] as $site) {
            $this->configManager->add('dynamicField', ['protect' => false], $site);
            $field = $this->field('existing');
            $field->set('migration', true);
            $this->handler->getConfigHandler()->add($field, $site);
        }

        $this->type->createTypeTable();
        $current = $this->type->getTableName();
        $revision = $this->type->getRevisionTableName();
        $schema = $this->db->getSchemaBuilder();
        $identity = ['group', 'field_id', 'target_id'];
        $index = collect($schema->getIndexes($current))->sole('unique', true);
        $schema->table($current, fn (Blueprint $table) => $table->dropUnique($index['name']));
        $before = $this->seedBothTables();
        $this->db->table($current)->insert($this->valueRow(false));

        $originalConfig = app(ConfigManager::class);
        $originalHandler = app(DynamicFieldHandler::class);

        try {
            XeConfig::swap($this->configManager);
            $this->app->instance(DynamicFieldHandler::class, $this->handler);
            $migration = new DynamicFieldMigration;
            self::assertFalse($migration->checkUpdated('3.2.7'));
            $migration->update('3.2.7');
            self::assertTrue($schema->hasIndex($current, $identity, 'unique'));
            self::assertFalse($schema->hasIndex($revision, $identity, 'unique'));
            $this->assertBothTablesUnchanged($before);
            self::assertTrue($migration->checkUpdated('3.2.7'));

            $this->type->setConfig($this->handler->getConfigHandler()->get('user', 'existing', 'secondary'));

            foreach (['changed', 'latest'] as $value) {
                $this->type->update(['existing_text' => $value], [
                    ['column' => 'id', 'operator' => '=', 'value' => 'target'],
                ]);
            }

            self::assertSame('latest', $this->db->table($current)->sole()->text);
            self::assertSame($before[$revision], (array) $this->db->table($revision)->sole());
        } finally {
            XeConfig::swap($originalConfig);
            $this->app->instance(DynamicFieldHandler::class, $originalHandler);
        }
    }

    public function test_migration_revisits_unregistered_secondary_fields_after_reactivation(): void
    {
        $this->configManager->set('dynamicField', ['protect' => false]);
        $inactive = new RevisionFailureText($this->handler);
        $schema = $this->db->getSchemaBuilder();
        $identity = ['group', 'field_id', 'target_id'];

        foreach (['secondary' => $inactive, 'third' => $this->type] as $site => $type) {
            $this->configManager->add('dynamicField', ['protect' => false], $site);
            $field = $this->field('existing', $type::getId());
            $field->set('migration', true);
            $this->handler->getConfigHandler()->add($field, $site);
            $type->createTypeTable();
            $current = $type->getTableName();
            $index = collect($schema->getIndexes($current))->sole('unique', true);
            $schema->table($current, fn (Blueprint $table) => $table->dropUnique($index['name']));
        }

        $deferred = $inactive->getTableName();
        $revision = $inactive->getRevisionTableName();
        $before = $this->seedBothTables($inactive);
        $warnings = [];
        Log::listen(static function (MessageLogged $event) use (&$warnings) {
            if ($event->level === 'warning') {
                $warnings[] = $event->message;
            }
        });

        $originalConfig = app(ConfigManager::class);
        $originalHandler = app(DynamicFieldHandler::class);

        try {
            XeConfig::swap($this->configManager);
            $this->app->instance(DynamicFieldHandler::class, $this->handler);
            $migration = new DynamicFieldMigration;
            self::assertFalse($migration->checkUpdated('3.2.7'));
            $migration->update('3.2.7');
            self::assertTrue($schema->hasIndex($this->type->getTableName(), $identity, 'unique'));
            self::assertFalse($schema->hasIndex($deferred, $identity, 'unique'));
            self::assertTrue($migration->checkUpdated('3.2.7'));
            $log = implode("\n", $warnings);
            self::assertStringContainsString('secondary', $log);
            self::assertStringContainsString($inactive::getId(), $log);
            $this->assertBothTablesUnchanged($before);

            // A registered plugin with a broken autoload target must still fail the upgrade.
            app(Container::class)->set($inactive::getId(), 'MissingPluginFieldType');

            try {
                $migration->checkUpdated('3.2.8');
                self::fail('A broken registration must not be treated as an inactive plugin.');
            } catch (Error $error) {
                self::assertStringContainsString('MissingPluginFieldType', $error->getMessage());
            }

            $this->handler->getRegisterHandler()->add(RevisionFailureText::class);
            self::assertFalse($migration->checkUpdated('3.2.8'));
            $migration->update('3.2.8');
            self::assertTrue($migration->checkUpdated('3.2.8'));
            self::assertTrue($schema->hasIndex($deferred, $identity, 'unique'));
            self::assertFalse($schema->hasIndex($revision, $identity, 'unique'));
            $this->assertBothTablesUnchanged($before);
        } finally {
            XeConfig::swap($originalConfig);
            $this->app->instance(DynamicFieldHandler::class, $originalHandler);
        }
    }

    public function test_migration_keeps_legacy_rows_and_revisions(): void
    {
        $this->handler->create($this->field('legacy'));

        $fieldConfig = $this->handler->getConfigHandler()
            ->get('user', 'legacy');

        $fieldConfig->set('revision', true);
        $fieldConfig->set('migration', false);
        $this->handler->getConfigHandler()->put($fieldConfig);

        $schema = $this->db->getSchemaBuilder();
        $current = $this->type->getTableName();
        $schema->drop($current);
        $schema->create($current, function (Blueprint $table) {
            $table->string('group');
            $table->string('field_id', 36);
            $table->string('target_id', 36);
            $table->text('text');
        });
        $row = $this->valueRow(false);
        $this->db->table($current)->insert([$row, $row, array_replace($row, ['group' => 'other'])]);

        $schema->create('field_user_legacy', function (Blueprint $table) {
            $table->string('dynamic_field_target_id');
            $table->string('legacy_text');
        });

        $schema->create('field_revision_user_legacy', function (Blueprint $table) {
            $table->string('dynamic_field_target_id');
            $table->string('legacy_text');
            $table->string('revision_id');
            $table->integer('revision_no');
        });

        $this->db->table('field_user_legacy')->insert([
            'dynamic_field_target_id' => 'target',
            'legacy_text' => 'original',
        ]);

        $this->db->table('field_revision_user_legacy')->insert([
            'dynamic_field_target_id' => 'target',
            'legacy_text' => 'historical',
            'revision_id' => 'revision',
            'revision_no' => 3,
        ]);

        $originalConfig = app(ConfigManager::class);
        $originalHandler = app(DynamicFieldHandler::class);

        try {
            XeConfig::swap($this->configManager);

            $this->app->instance(DynamicFieldHandler::class, $this->handler);

            $migration = new DynamicFieldMigration;
            $this->db->table($current)->insert(array_replace($row, ['text' => 'conflicting']));

            try {
                $migration->update();
                self::fail('Conflicting field values must not be silently discarded.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('conflicting current field values', $exception->getMessage());
            }
            self::assertSame(3, $this->db->table($current)->where('group', 'user')->where('field_id', 'existing')->count());
            $this->db->table($current)->where('text', 'conflicting')->delete();
            $migration->update();
            $migration->update();

            $this->assertTrue($schema->hasIndex($current, ['group', 'field_id', 'target_id'], 'unique'));
            $this->assertSame(
                ['other', 'user'],
                $this->db->table($current)->where('field_id', 'existing')->orderBy('group')->pluck('group')->all(),
            );

            $values = $this->db->table($this->type->getTableName())
                ->where('field_id', 'legacy');

            $revisions = $this->db->table($this->type->getRevisionTableName())
                ->where(
                    'field_id',
                    'legacy',
                );

            $this->assertSame(1, $values->count());
            $this->assertSame('original', $values->value('text'));
            $this->assertSame(1, $revisions->count());
            $this->assertSame('historical', $revisions->value('text'));
            $this->assertSame('revision', $revisions->value('revision_id'));
            $this->assertSame(3, (int) $revisions->value('revision_no'));
            $this->assertTrue($this->handler
                ->getConfigHandler()
                ->get(
                    'user',
                    'legacy',
                )
                ->get('migration'));
            $this->assertSame(
                'original',
                $this->db->table('field_user_legacy')->value('legacy_text'),
            );
            $this->assertSame(
                'historical',
                $this->db->table('field_revision_user_legacy')->value('legacy_text'),
            );
        } finally {
            XeConfig::swap($originalConfig);

            $this->app->instance(DynamicFieldHandler::class, $originalHandler);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();

        if (! $connection instanceof MySqlConnection) {
            $this->markTestSkipped('Requires MySQL or MariaDB.');
        }

        $config = $connection->getConfig();

        unset($config['name']);

        $config['prefix'] = 'xe_ddl_'.bin2hex(random_bytes(6)).'_';

        config(['database.connections.dynamic_field_test' => $config]);

        $this->db = app(DatabaseHandler::class)->connection('dynamic_field_test');
        $schema = $this->db->getSchemaBuilder();
        $schema->create('config', function (Blueprint $table) {
            $table->string('site_key', 50)->default('default');
            $table->string('name');
            $table->longText('vars');

            $table->primary([
                'site_key',
                'name',
            ]);
        });

        $schema->create(
            'caller_writes',
            fn (Blueprint $table) => $table
                ->integer('id')
                ->primary(),
        );

        $manager = new ConfigManager(new CacheDecorator(
            new DatabaseRepository($this->db),
            new Repository(new ArrayStore),
        ));

        $manager->add('dynamicField', []);
        $this->configManager = $manager;
        $register = app(PluginRegister::class);
        $this->handler = new DynamicFieldHandler(
            $this->db,
            new ConfigHandler($this->db, $manager),
            new RegisterHandler($register, app('events')),
            app('view'),
            $register,
        );

        $this->type = new Text($this->handler);
    }

    protected function tearDown(): void
    {
        if ($this->db) {
            while ($this->db->transactionLevel() > 0) {
                $this->db->rollBack();
            }

            if ($this->trigger) {
                $this->db->unprepared('DROP TRIGGER IF EXISTS `'.$this->trigger.'`');
            }

            $schema = $this->db->getSchemaBuilder();
            $failureType = new RevisionFailureText($this->handler);

            foreach ([
                $this->type->getTableName(),
                $this->type->getRevisionTableName(),
                $failureType->getTableName(),
                $failureType->getRevisionTableName(),
                'field_user_legacy',
                'field_revision_user_legacy',
                'config',
                'caller_writes',
            ] as $table) {
                $schema->dropIfExists($table);
            }

            DB::purge('dynamic_field_test');
        }

        RevisionFailureText::$failRevision = false;

        parent::tearDown();
    }

    private function assertCallerOutcome(callable $create, bool $commit): void
    {
        $this->db->beginTransaction();
        $this->db->table('caller_writes')->insert(['id' => 1]);

        $create();

        $this->assertSame(1, $this->db->transactionLevel());
        $this->assertTrue($this->db->getPdo()->inTransaction());
        $this->assertNotNull($this->handler->getConfigHandler()->get('user', 'first'));

        if ($commit) {
            $this->db->commit();
        } else {
            $this->db->rollBack();
        }

        $this->assertSame(0, $this->db->transactionLevel());

        $this->assertSame($commit ? 1 : 0, $this->db->table('caller_writes')->count());
        $this->assertSame(
            $commit,
            $this->handler->getConfigHandler()->get('user', 'first') !== null,
        );
        $this->assertTrue($this->db
            ->getSchemaBuilder()
            ->hasTable($this->type->getTableName()));
        $this->assertTrue(
            $this->db->getSchemaBuilder()->hasTable($this->type->getRevisionTableName()),
        );
    }

    private function field(
        string $id,
        string $type = 'fieldType/xpressengine@Text',
    ): ConfigEntity {
        $config = $this->handler->getConfigHandler()->getDefault();

        foreach ([
            'id' => $id,
            'group' => 'user',
            'typeId' => $type,
            'skinId' => 'fieldType/xpressengine@Text/fieldSkin/xpressengine@TextDefault',
        ] as $key => $value) {
            $config->set($key, $value);
        }

        return $config;
    }

    private function valueRow(bool $revision): array
    {
        $row = [
            'field_id' => 'existing',
            'target_id' => 'target',
            'group' => 'user',
            'text' => 'preserved',
        ];

        return $revision ? $row + [
            'revision_id' => 'revision',
            'revision_no' => 3,
        ] : $row;
    }

    private function seedBothTables(?Text $type = null): array
    {
        $type ??= $this->type;
        $before = [];

        foreach ([
            $type->getTableName(),
            $type->getRevisionTableName(),
        ] as $revision => $table) {
            $this->db->table($table)
                ->insert($this->valueRow((bool) $revision));

            $before[$table] = (array) $this->db->table($table)->first();
        }

        return $before;
    }

    private function assertBothTablesUnchanged(array $before): void
    {
        foreach ($before as $table => $row) {
            $this->assertSame(1, $this->db->table($table)->count());
            $this->assertSame($row, (array) $this->db->table($table)->first());
        }
    }
}

/**
 * Class RevisionFailureText
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class RevisionFailureText extends Text
{
    protected static $id = 'fieldType/ddl@Failure';

    public static bool $failRevision = false;

    public function getColumns()
    {
        $columns = parent::getColumns();

        if (self::$failRevision) {
            $columns['revision_id'] = new ColumnEntity('revision_id', ColumnDataType::STRING);
        }

        return $columns;
    }
}
