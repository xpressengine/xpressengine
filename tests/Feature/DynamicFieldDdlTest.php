<?php

namespace Tests\Feature;

use App\FieldTypes\Text;
use Composer\Autoload\ClassLoader;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Repositories\CacheDecorator;
use Xpressengine\Config\Repositories\DatabaseRepository;
use Xpressengine\DynamicField\ColumnDataType;
use Xpressengine\DynamicField\ColumnEntity;
use Xpressengine\DynamicField\ConfigHandler;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler;
use Xpressengine\Translation\Loaders\LangFileLoader;
use Xpressengine\Translation\Loaders\LangURLLoader;
use Xpressengine\Translation\TransCachedDatabase;
use Xpressengine\Translation\Translator;

class DynamicFieldDdlTest extends TestCase
{
    private $db;
    private $handler;
    private $type;
    private $defaultConnection;
    private $importerLoader;
    private $importerStatics = [];
    private $trigger;

    public static function transactionOutcomes(): array
    {
        return ['commit' => [true], 'rollback' => [false]];
    }

    #[DataProvider('transactionOutcomes')]
    public function testFirstFieldDdlDoesNotCommitCallerWrites(bool $commit): void
    {
        $this->assertCallerOutcome(fn () => $this->handler->create($this->field('first')), $commit);
        if (! $commit) {
            $this->handler->create($this->field('first'));
            $this->assertSame(1, count($this->handler->gets('user')));
        }
    }

    public static function missingTables(): array
    {
        return ['type missing' => [false], 'revision missing' => [true]];
    }

    #[DataProvider('missingTables')]
    public function testMissingTableIsRepairedWithoutReplacingExistingData(bool $keepType): void
    {
        $this->type->createTypeTable();
        $kept = $keepType ? $this->type->getTableName() : $this->type->getRevisionTableName();
        $missing = $keepType ? $this->type->getRevisionTableName() : $this->type->getTableName();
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

    public function testSecondTableFailureCanBeRetriedWithoutLosingFirstTable(): void
    {
        $this->handler->getRegisterHandler()->add(RevisionFailureText::class);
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
            $schema->getTableListing(), fn ($table) => str_starts_with($table, $pendingPrefix),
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

    public function testConfigFailureRollsBackParentAndRetryPreservesBothTables(): void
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

        $this->assertSame(0, $this->db->table('config')->where('name', '<>', 'dynamicField')->count());
        $this->assertSame(1, $this->db->table('config')->where('name', 'dynamicField')->count());
        $this->assertNull($this->handler->getConfigHandler()->get('user', 'first'));
        $this->assertNull($this->handler->getConfigHandler()->parent('user'));
        $before = $this->seedBothTables();
        $this->db->unprepared('DROP TRIGGER `'.$this->trigger.'`');
        $this->trigger = null;

        $this->handler->create($this->field('first'));
        $this->handler->create($this->field('second'));

        $this->assertSame(1, $this->db->table('config')->where('name', 'dynamicField.user.first')->count());
        $this->assertSame(2, count($this->handler->gets('user')));
        $this->assertBothTablesUnchanged($before);
    }

    public function testExistingSharedTablesAndRevisionsSurviveAnotherField(): void
    {
        $this->handler->create($this->field('first'));
        $before = $this->seedBothTables();

        $this->handler->create($this->field('second'));

        $this->assertBothTablesUnchanged($before);
        $this->assertSame(2, count($this->handler->gets('user')));
    }

    public static function importerTableStates(): array
    {
        return [
            'new tables commit' => [true, null],
            'new tables rollback' => [false, null],
            'type only commit' => [true, true],
            'type only rollback' => [false, true],
            'revision only commit' => [true, false],
            'revision only rollback' => [false, false],
        ];
    }

    #[DataProvider('importerTableStates')]
    public function testRealImporterFirstFieldHonorsCallerTransaction(bool $commit, ?bool $keepType): void
    {
        $source = getenv('XE_IMPORTER_PATH') ?: base_path('plugins/importer');
        if (! is_file($source.'/src/Importers/DynamicFieldResolveTrait.php')) {
            $this->markTestSkipped('Requires the real Importer plugin; set XE_IMPORTER_PATH to its checkout.');
        }

        $this->importerLoader = new ClassLoader;
        $this->importerLoader->addPsr4('Xpressengine\\Plugins\\Importer\\', $source.'/src');
        $this->importerLoader->register();
        $namespace = 'Xpressengine\\Plugins\\Importer\\';
        $importerClass = $namespace.'Importers\\UserImporter';
        $passwordClass = $namespace.'PasswordManager';
        $importer = new $importerClass(app('xe.user'), app('xe.user.image'), new $passwordClass);
        foreach (['handler', 'revision'] as $name) {
            $property = new \ReflectionProperty($importer, $name);
            $this->importerStatics[] = [$property, $property->getValue()];
        }
        $importer->setRevision(1);
        $handlerClass = $namespace.'Handler';
        $syncClass = $namespace.'Synchronizer';
        $loggerClass = $namespace.'Logger';
        $importer::setHandler(new $handlerClass(
            new $syncClass,
            new $loggerClass(sys_get_temp_dir().'/xe-ddl-unused.log'),
        ));

        $schema = $this->db->getSchemaBuilder();
        $before = [];
        if ($keepType !== null) {
            $this->type->createTypeTable();
            $before = $this->seedBothTables();
            $missing = $keepType ? $this->type->getRevisionTableName() : $this->type->getTableName();
            $schema->drop($missing);
            unset($before[$missing]);
        }
        $schema->create('translation', function (Blueprint $table) {
            $table->increments('id');
            $table->string('namespace', 50);
            $table->string('item', 100);
            $table->string('locale', 6);
            $table->text('value');
            $table->boolean('multiline')->default(false);
            $table->unique(['namespace', 'item', 'locale']);
        });
        $schema->create('importer_sync', function (Blueprint $table) {
            $table->string('origin_id', 100)->primary();
            $table->string('new_id', 36);
            $table->text('data');
            $table->timestamps();
            $table->integer('revision')->default(1);
        });
        app()->instance('xe.dynamicField', $this->handler);
        app()->instance('xe.translator', new Translator(
            config('xe.lang'), app('xe.keygen'), new TransCachedDatabase($this->db),
            new LangFileLoader(app('files')), new LangURLLoader,
        ));
        DB::setDefaultConnection('dynamic_field_test');
        $values = ['id' => 'source-first', 'name' => 'first', 'title' => 'Imported field',
            'type' => Text::getId(), 'required' => 'false'];
        $xml = '<user_field>';
        foreach ($values as $key => $value) {
            $xml .= '<'.$key.'>'.base64_encode($value).'</'.$key.'>';
        }
        $xmlClass = $namespace.'XMLElement';
        $info = new $xmlClass($xml.'</user_field>');
        $method = new \ReflectionMethod($importer, 'importField');

        $this->assertCallerOutcome(fn () => $method->invoke($importer, $info), $commit);
        $this->assertSame($commit ? 1 : 0, $this->db->table('importer_sync')->count());
        $this->assertSame($commit ? 1 : 0, $this->db->table('translation')->count());
        $this->assertBothTablesUnchanged($before);
        $method->invoke($importer, $info);
        $this->assertSame(1, $this->db->table('importer_sync')->count());
        $this->assertSame(1, count($this->handler->gets('user')));
        $this->assertBothTablesUnchanged($before);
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
        $this->assertSame($commit, $this->handler->getConfigHandler()->get('user', 'first') !== null);
        $this->assertTrue($this->db->getSchemaBuilder()->hasTable($this->type->getTableName()));
        $this->assertTrue($this->db->getSchemaBuilder()->hasTable($this->type->getRevisionTableName()));
    }

    private function field(string $id, string $type = 'fieldType/xpressengine@Text'): ConfigEntity
    {
        $config = $this->handler->getConfigHandler()->getDefault();
        foreach ([
            'id' => $id, 'group' => 'user', 'typeId' => $type,
            'skinId' => 'fieldType/xpressengine@Text/fieldSkin/xpressengine@TextDefault',
        ] as $key => $value) {
            $config->set($key, $value);
        }
        return $config;
    }

    private function valueRow(bool $revision): array
    {
        $row = ['field_id' => 'existing', 'target_id' => 'target', 'group' => 'user', 'text' => 'preserved'];
        return $revision ? $row + ['revision_id' => 'revision', 'revision_no' => 3] : $row;
    }

    private function seedBothTables(): array
    {
        $before = [];
        foreach ([$this->type->getTableName(), $this->type->getRevisionTableName()] as $revision => $table) {
            $this->db->table($table)->insert($this->valueRow((bool) $revision));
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

    protected function setUp(): void
    {
        parent::setUp();
        $connection = DB::connection();
        if (! $connection instanceof MySqlConnection) {
            $this->markTestSkipped('Requires MySQL or MariaDB.');
        }
        $this->defaultConnection = DB::getDefaultConnection();
        $config = $connection->getConfig();
        unset($config['name']);
        $config['prefix'] = 'xe_ddl_'.bin2hex(random_bytes(6)).'_';
        config(['database.connections.dynamic_field_test' => $config]);
        $this->db = app('xe.db')->connection('dynamic_field_test');
        $schema = $this->db->getSchemaBuilder();
        $schema->create('config', function (Blueprint $table) {
            $table->string('site_key', 50)->default('default');
            $table->string('name');
            $table->longText('vars');
            $table->primary(['site_key', 'name']);
        });
        $schema->create('caller_writes', fn (Blueprint $table) => $table->integer('id')->primary());
        $manager = new ConfigManager(new CacheDecorator(
            new DatabaseRepository($this->db), new Repository(new ArrayStore),
        ));
        $manager->add('dynamicField', []);
        $register = app('xe.pluginRegister');
        $this->handler = new DynamicFieldHandler(
            $this->db, new ConfigHandler($this->db, $manager),
            new RegisterHandler($register, app('events')), app('view'), $register,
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
            foreach ([$this->type->getTableName(), $this->type->getRevisionTableName(),
                $failureType->getTableName(), $failureType->getRevisionTableName(),
                'config', 'caller_writes', 'translation', 'importer_sync'] as $table) {
                $schema->dropIfExists($table);
            }
            DB::setDefaultConnection($this->defaultConnection);
            DB::purge('dynamic_field_test');
        }
        foreach ($this->importerStatics as [$property, $value]) {
            $property->setValue(null, $value);
        }
        if ($this->importerLoader) {
            $this->importerLoader->unregister();
        }
        RevisionFailureText::$failRevision = false;
        parent::tearDown();
    }
}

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
