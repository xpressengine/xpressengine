<?php

/**
 * Class AbstractTypeTest
 *
 * @category    DynamicField
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mainpage    DynamicField
 */

namespace Xpressengine\Tests\DynamicField;

use App\FieldTypes\Text;
use Closure;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder as SchemaBuilder;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Fluent;
use InvalidArgumentException;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PDO;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnection;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\DynamicField\AbstractSkin;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\ColumnEntity;
use Xpressengine\DynamicField\ConfigHandler;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler;

/**
 * Class AbstractTypeTest
 *
 * @category    DynamicField
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AbstractTypeTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var DynamicFieldHandler&m\MockInterface
     */
    protected $handler;

    /**
     * @var RegisterHandler&m\MockInterface
     */
    protected $registerHandler;

    /**
     * set up
     */
    public function setUp(): void
    {
        /** @var RegisterHandler&m\MockInterface $registerHandler */
        $registerHandler = m::mock('Xpressengine\DynamicField\RegisterHandler');
        $registerHandler->shouldReceive('fireEvent');

        $this->registerHandler = $registerHandler;

        /** @var DynamicFieldHandler&m\MockInterface $handler */
        $handler = m::mock('Xpressengine\DynamicField\DynamicFieldHandler');
        $handler->shouldReceive('getRegisterHandler')
            ->andReturn($registerHandler);

        $this->handler = $handler;
    }

    /**
     * test type interface
     */
    public function test_type_metadata(): void
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        $this->assertEquals('name', $typeInstance->name());
        $this->assertEquals('description', $typeInstance->description());
        $this->assertInstanceOf(
            'Xpressengine\DynamicField\ColumnEntity',
            $typeInstance->getColumns()[0],
        );
        $this->assertEquals(['rules'], $typeInstance->getRules());
        $this->assertEquals(['settings_rules'], $typeInstance->getSettingsRules());
        $this->assertEquals('', $typeInstance->getSettingsView());
    }

    /**
     * test skin manage
     */
    public function test_returns_the_configured_skin(): void
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);
        $skinInstance = new TestSkin($handler);

        $typeInstance->setSkin($skinInstance);

        $this->assertSame($skinInstance, $typeInstance->getSkin());
    }

    /**
     * test config
     */
    public function test_config(): void
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');

        $typeInstance->setConfig($config);

        $this->assertSame($config, $typeInstance->getConfig());
    }

    /**
     * test create by create table method
     *
     * @return void
     */
    public function test_create_field_with_new_table()
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('revision')
            ->andReturn(true);

        $typeInstance->setConfig($config);

        /** @var ColumnEntity&m\MockInterface $column */
        $column = m::mock('Xpressengine\DynamicField\ColumnEntity');
        $column->shouldReceive('add');
        $column->shouldReceive('value')
            ->with('name')
            ->andReturn('id');

        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        $configHandler->shouldReceive('isTableMethodCreate')
            ->once()
            ->andReturn(true);
        $configHandler->shouldReceive('getTableName')
            ->andReturn('tableName');
        $configHandler->shouldReceive('getRevisionTableName')
            ->andReturn('revisionTableName');

        /** @var SchemaBuilder&m\MockInterface $schemaBuilder */
        $schemaBuilder = m::mock('Illuminate\Database\Schema\Builder');
        /** @var Blueprint&m\MockInterface $table */
        $table = m::mock('Illuminate\Database\Schema\Blueprint');
        $table->shouldReceive('primary');
        $table->shouldReceive('string');
        $table->shouldReceive('index');

        /** @var Fluent&m\MockInterface $fluent */
        $fluent = m::mock('Illuminate\Support\Fluent');
        $fluent->shouldReceive('default');
        $table->shouldReceive('integer')->andReturn($fluent);

        $schemaBuilder->shouldReceive('create')
            ->with('tableName', m::on(function ($closure) use ($table) {
                call_user_func($closure, $table);

                return true;
            }));

        $schemaBuilder->shouldReceive('create')
            ->with('revisionTableName', m::on(function ($closure) use ($table) {
                call_user_func($closure, $table);

                return true;
            }));

        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $connection->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $typeInstance->create($column);
    }

    /**
     * test create by alter table method
     *
     * @return void
     */
    public function test_create_field_on_existing_table()
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('revision')
            ->andReturn(true);

        $typeInstance->setConfig($config);

        /** @var ColumnEntity&m\MockInterface $column */
        $column = m::mock('Xpressengine\DynamicField\ColumnEntity');
        $column->shouldReceive('add');

        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        $configHandler->shouldReceive('isTableMethodCreate')
            ->once()
            ->andReturn(false);
        $configHandler->shouldReceive('getTableName')
            ->andReturn('tableName');
        $configHandler->shouldReceive('getRevisionTableName')
            ->andReturn('revisionTableName');

        /** @var SchemaBuilder&m\MockInterface $schemaBuilder */
        $schemaBuilder = m::mock('Illuminate\Database\Schema\Builder');
        /** @var Blueprint&m\MockInterface $table */
        $table = m::mock('Illuminate\Database\Schema\Blueprint');
        $table->shouldReceive('primary');
        $table->shouldReceive('string');
        $table->shouldReceive('index');

        /** @var Fluent&m\MockInterface $fluent */
        $fluent = m::mock('Illuminate\Support\Fluent');
        $fluent->shouldReceive('default');
        $table->shouldReceive('integer')->andReturn($fluent);

        $schemaBuilder->shouldReceive('hasTable')->andReturn(true);
        $schemaBuilder->shouldReceive('hasColumn')->andReturn(false);

        $schemaBuilder->shouldReceive('table')
            ->with('tableName', m::on(function ($closure) use ($table) {
                call_user_func($closure, $table);

                return true;
            }));

        $schemaBuilder->shouldReceive('table')
            ->with('revisionTableName', m::on(function ($closure) use ($table) {
                call_user_func($closure, $table);

                return true;
            }));

        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $connection->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $typeInstance->create($column);
    }

    /**
     * test drop by drop table method
     */
    public function test_drop_field_with_table(): void
    {
        //        $handler = $this->handler;
        //
        //        $typeInstance = m::mock('Xpressengine\DynamicField\AbstractType', [$handler])
        //            ->shouldAllowMockingProtectedMethods()->makePartial();

        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('revision')
            ->andReturn(true);

        $typeInstance->setConfig($config);

        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        $configHandler->shouldReceive('isTableMethodCreate')
            ->once()
            ->andReturn(true);
        $configHandler->shouldReceive('getTableName')
            ->andReturn('tableName');
        $configHandler->shouldReceive('getRevisionTableName')
            ->andReturn('revisionTableName');

        /** @var SchemaBuilder&m\MockInterface $schemaBuilder */
        $schemaBuilder = m::mock('Illuminate\Database\Schema\Builder');

        $schemaBuilder->shouldReceive('hasTable')->andReturn(true);
        $schemaBuilder->shouldReceive('drop');

        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $connection->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $typeInstance->drop();
    }

    /**
     * test drop by alter table method
     *
     * @return void
     */
    public function test_drop_field_from_existing_table()
    {
        //        $handler = $this->handler;
        //
        //        $typeInstance = m::mock('Xpressengine\DynamicField\AbstractType', [$handler])
        //            ->shouldAllowMockingProtectedMethods()->makePartial();

        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('revision')
            ->andReturn(true);

        $typeInstance->setConfig($config);

        /** @var ColumnEntity&m\MockInterface $column */
        $column = m::mock('Xpressengine\DynamicField\ColumnEntity');
        $column->shouldReceive('drop');

        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        $configHandler->shouldReceive('isTableMethodCreate')
            ->once()
            ->andReturn(false);
        $configHandler->shouldReceive('getTableName')
            ->andReturn('tableName');
        $configHandler->shouldReceive('getRevisionTableName')
            ->andReturn('revisionTableName');

        /** @var SchemaBuilder&m\MockInterface $schemaBuilder */
        $schemaBuilder = m::mock('Illuminate\Database\Schema\Builder');
        /** @var Blueprint&m\MockInterface $table */
        $table = m::mock('Illuminate\Database\Schema\Blueprint');
        $table->shouldReceive('primary');
        $table->shouldReceive('string');
        $table->shouldReceive('index');

        /** @var Fluent&m\MockInterface $fluent */
        $fluent = m::mock('Illuminate\Support\Fluent');
        $fluent->shouldReceive('default');
        $table->shouldReceive('integer')->andReturn($fluent);

        $schemaBuilder->shouldReceive('hasTable')->andReturn(true);
        $schemaBuilder->shouldReceive('hasColumn')->andReturn(false);

        $schemaBuilder->shouldReceive('table')
            ->with('tableName', m::on(function ($closure) use ($table) {
                call_user_func($closure, $table);

                return true;
            }));

        $schemaBuilder->shouldReceive('table')
            ->with('revisionTableName', m::on(function ($closure) use ($table) {
                call_user_func($closure, $table);

                return true;
            }));

        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $connection->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $typeInstance->drop();
    }

    /**
     * test insert
     */
    public function test_insert_field_value(): void
    {
        //        $handler = $this->handler;
        //
        //        $typeInstance = m::mock('Xpressengine\DynamicField\AbstractType', [$handler])
        //            ->shouldAllowMockingProtectedMethods()->makePartial();

        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('instance_id');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('joinColumnName')
            ->andReturn('id');

        $typeInstance->setConfig($config);

        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        $configHandler->shouldReceive('getTableName')
            ->andReturn('tableName');

        /** @var QueryBuilder&m\MockInterface $query */
        $query = m::mock('Illuminate\Database\Query\Builder');
        $inserted = null;
        $query->shouldReceive('insert')->andReturnUsing(function (array $values) use (&$inserted) {
            $inserted = $values;

            return true;
        });

        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $connection->shouldReceive('table')->andReturn($query);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $args = [
            'id' => 'id',
            'instance_id_id' => 'value',
        ];

        $typeInstance->insert($args);

        $this->assertSame(
            [
                'field_id' => 'instance_id',
                'target_id' => 'id',
                'group' => 'group',
                'id' => 'value',
            ],
            $inserted,
        );
    }

    /**
     * test update
     */
    public function test_update_field_value(): void
    {
        $registerHandler = $this->registerHandler;
        $handler = $this->handler;
        $typeInstance = new TestType($handler);
        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('instance_id');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('joinColumnName')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn('typeId');
        $config->shouldReceive('get')
            ->with('group', null)
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('id', null)
            ->andReturn('id');

        $registerHandler->shouldReceive('getType')
            ->andReturn($typeInstance);

        $typeInstance->setConfig($config);

        /** @var QueryBuilder&m\MockInterface $query */
        $query = m::mock('Illuminate\Database\Query\Builder');
        $query->shouldReceive('where')->andReturnSelf();
        $query->shouldReceive('update');
        $query->shouldReceive('insert');
        $query->shouldReceive('first')
            ->once()
            ->andReturn(['id' => 'id']);

        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $connection->shouldReceive('table')->andReturn($query);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $args = [
            'id' => 'id',
            'instance_id_id' => 'value',
        ];

        $typeInstance->update(
            $args,
            [
                [
                    'column' => 'id',
                    'operator' => '=',
                    'value' => 'id',
                ],
            ],
        );

        // use insert query
        $query->shouldReceive('first')
            ->once()
            ->andReturn(null);

        $typeInstance->update(
            $args,
            [
                [
                    'column' => 'id',
                    'operator' => '=',
                    'value' => 'id',
                ],
            ],
        );
    }

    /**
     * test delete
     */
    public function test_delete_field_value(): void
    {
        $handler = $this->handler;
        $registerHandler = $this->registerHandler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('instance_id');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('joinColumnName')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn('typeId');
        $config->shouldReceive('get')
            ->with('group', null)
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('id', null)
            ->andReturn('id');

        $typeInstance->setConfig($config);

        $registerHandler->shouldReceive('getType')
            ->andReturn($typeInstance);

        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        $configHandler->shouldReceive('getTableName')
            ->andReturn('tableName');

        /** @var QueryBuilder&m\MockInterface $query */
        $query = m::mock('Illuminate\Database\Query\Builder');
        $where = null;
        $deletedWhere = null;

        $query->shouldReceive('where')
            ->andReturnUsing(function (array $conditions) use ($query, &$where) {
                $where = $conditions;

                return $query;
            });
        $query->shouldReceive('delete')->andReturnUsing(function () use (&$where, &$deletedWhere) {
            $deletedWhere = $where;

            return 1;
        });

        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $connection->shouldReceive('table')->andReturn($query);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $typeInstance->delete([
            [
                'column' => 'id',
                'operator' => '=',
                'value' => 'id',
            ],
        ]);

        $this->assertSame(
            [
                'target_id' => 'id',
                'group' => 'group',
                'field_id' => 'id',
            ],
            $deletedWhere,
        );
    }

    /**
     * test get
     */
    public function test_get_field_value(): void
    {
        $handler = $this->handler;
        $handler->shouldReceive('hasExistsTableName')->andReturn(false);

        $registerHandler = $this->registerHandler;
        $typeInstance = new TestType($handler);
        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        /** @var SchemaBuilder&m\MockInterface $builder */
        $builder = m::mock('\Illuminate\Database\Schema\Builder');

        $connection->shouldReceive('getSchemaBuilder')
            ->andReturn($builder);
        $connection->shouldReceive('transactionLevel')->andReturn(0);

        $builder->shouldReceive('hasTable')->andReturn(false);
        $builder->shouldReceive('create');
        $builder->shouldReceive('rename');

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('instance_id');
        $config->shouldReceive('get')
            ->with('use')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('sortable')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('joinColumnName')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn('typeId');
        $config->shouldReceive('get')
            ->with('group', null)
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('id', null)
            ->andReturn('id');

        $typeInstance->setConfig($config);

        $registerHandler->shouldReceive('getType')
            ->andReturn($typeInstance);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $connection->shouldReceive('getTablePrefix')
            ->andReturn('tablePrefix');

        /** @var DynamicQuery&m\MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');
        $query->from = 'users';
        $query->shouldReceive('hasDynamicTable')
            ->twice()
            ->with('group_instance_id')
            ->andReturn(false);
        $query->shouldReceive('setDynamicTable')
            ->twice()
            ->with('group_instance_id');

        /** @var JoinClause&m\MockInterface $join */
        $join = m::mock('Illuminate\Database\Query\JoinClause');
        $join->shouldReceive('on')
            ->twice()
            ->with('users.id', '=', 'instance_id.target_id')
            ->andReturnSelf();
        $join->shouldReceive('where')
            ->twice()
            ->with('instance_id.field_id', 'instance_id')
            ->andReturnSelf();

        $query->shouldReceive('leftJoin')
            ->twice()
            ->with($typeInstance
                ->getTableName().' as instance_id', m::type(Closure::class))
            ->andReturnUsing(function ($table, Closure $callback) use ($query, $join) {
                $callback($join);

                return $query;
            });
        $query->shouldReceive('addSelect')
            ->twice()
            ->with(['users.*', 'instance_id.id as instance_id_id'])
            ->andReturnSelf();

        $this->assertSame($query, $typeInstance->get($query));
        $this->assertSame($query, $typeInstance->first($query));
    }

    public function test_required_user_loads_without_sort_or_search(): void
    {
        $db = new SQLiteConnection(new PDO('sqlite::memory:'));
        $connection = new VirtualConnection($db, m::mock(ProxyManager::class));
        $this->handler->shouldReceive('connection')
            ->andReturn($connection);
        $this->handler->shouldReceive('hasExistsTableName')
            ->andReturn(true);

        $type = new Text($this->handler);
        $this->registerHandler->shouldReceive('getType')->andReturn($type);

        $config = new ConfigEntity;

        foreach ([
            'id' => 'nickname',
            'group' => 'user',
            'typeId' => Text::getId(),
            'joinColumnName' => 'id',
            'use' => true,
            'required' => true,
            'sortable' => false,
            'searchable' => false,
        ] as $key => $value) {
            $config->set($key, $value);
        }

        $type->setConfig($config);

        $db->statement('create table users (id integer primary key)');
        $db->statement(
            'create table '.$type->getTableName().' (field_id text, target_id integer, text text)',
        );

        $db->table('users')->insert(['id' => 1]);

        $db->table($type->getTableName())->insert([
            'field_id' => 'nickname',
            'target_id' => 1,
            'text' => 'Alice',
        ]);

        $user = $type->get($connection->table('users'))->first();

        $this->assertSame('Alice', $user->nickname_text);

        $config->set('id', 'invalid field');

        try {
            $type->join($connection->table('users'), $config);
            self::fail('An invalid field identifier must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('identifier', $exception->getMessage());
        }
        $config->set('id', 'nickname');

        $config->set('required', false);

        $this->assertObjectNotHasProperty(
            'nickname_text',
            $type->get($connection->table('users'))->first(),
        );
    }

    /**
     * test build wheres
     */
    public function test_wheres(): void
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('instance_id');
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('joinColumnName')
            ->andReturn('id');

        $typeInstance->setConfig($config);

        /** @var DynamicQuery&m\MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');
        $query->shouldReceive('where')
            ->once()
            ->with('instance_id.id', '=', 'value')
            ->andReturnSelf();

        $params = [
            'id' => 'id',
            'instance_id_id' => 'value',
        ];

        $this->assertSame($query, $typeInstance->wheres($query, $params));
    }

    /**
     * test build orders
     */
    public function test_orders(): void
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('instance_id');
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('joinColumnName')
            ->andReturn('id');

        $typeInstance->setConfig($config);

        /** @var DynamicQuery&m\MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');
        $query->shouldReceive('orderBy')
            ->once()
            ->with('instance_id_id', 'desc')
            ->andReturnSelf();

        $params = [
            'instance_id_id' => 'desc',
        ];

        $this->assertSame($query, $typeInstance->orders($query, $params));
    }

    /**
     * test insert revision
     */
    public function test_insert_revision(): void
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('instance_id');
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('joinColumnName')
            ->andReturn('id');

        $typeInstance->setConfig($config);

        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        $configHandler->shouldReceive('getRevisionTableName')
            ->andReturn('revisionTableName');

        /** @var QueryBuilder&m\MockInterface $query */
        $query = m::mock('Illuminate\Database\Query\Builder');
        $inserted = null;
        $query->shouldReceive('insert')->andReturnUsing(function (array $values) use (&$inserted) {
            $inserted = $values;

            return true;
        });

        /** @var VirtualConnectionInterface&m\MockInterface $connection */
        $connection = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $connection->shouldReceive('table')->andReturn($query);

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('connection')->andReturn($connection);

        $args = [
            'id' => 'id',
            'revision_id' => 'revisionId',
            'revision_no' => 'revisionNo',
            'instance_id_id' => 'value',
        ];

        $typeInstance->insertRevision($args);

        $this->assertSame(
            [
                'target_id' => 'id',
                'group' => 'group',
                'field_id' => 'instance_id',
                'revision_id' => 'revisionId',
                'revision_no' => 'revisionNo',
                'id' => 'value',
            ],
            $inserted,
        );
    }

    /**
     * test join revision
     */
    public function test_join_revision(): void
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        /** @var ConfigEntity&m\MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('instance_id');
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('sortable')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('joinColumnName')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group');

        $typeInstance->setConfig($config);

        /** @var ConfigHandler&m\MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        $configHandler->shouldReceive('getRevisionTableName')
            ->andReturn('revisionTableName');

        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);

        /** @var DynamicQuery&m\MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');
        $query->from = 'documents';
        $query->shouldReceive('hasDynamicTable')
            ->once()
            ->with('group_instance_id')
            ->andReturn(false);
        $query->shouldReceive('setDynamicTable')
            ->once()
            ->with('group_instance_id');

        $table = $typeInstance->getRevisionTableName();
        /** @var JoinClause&m\MockInterface $join */
        $join = m::mock('Illuminate\Database\Query\JoinClause');
        $join->shouldReceive('on')
            ->once()
            ->with('documents.id', '=', $table.'.target_id')
            ->ordered()
            ->andReturnSelf();
        $join->shouldReceive('on')
            ->once()
            ->with(
                'documents.revision_id',
                '=',
                $table.'.revision_id',
            )
            ->ordered()
            ->andReturnSelf();
        $join->shouldReceive('on')
            ->once()
            ->with($table.'.group', '=', 'group')
            ->ordered()
            ->andReturnSelf();

        $query->shouldReceive('leftJoin')
            ->once()
            ->with($table, m::type(Closure::class))
            ->andReturnUsing(function ($table, Closure $callback) use ($query, $join) {
                $callback($join);

                return $query;
            });

        $this->assertSame($query, $typeInstance->joinRevision($query));
    }

    /**
     * test get settings uri
     */
    public function test_settings_uri(): void
    {
        $handler = $this->handler;
        $typeInstance = new TestType($handler);

        $this->assertNull($typeInstance::getSettingsURI());
    }
}

/**
 * Class TestType
 *
 * @category    DynamicField
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TestType extends AbstractType
{
    /**
     * get field type name
     *
     * @return string
     */
    public function name()
    {
        return 'name';
    }

    /**
     * get field type description
     *
     * @return string
     */
    public function description()
    {
        return 'description';
    }

    /**
     * return columns
     *
     * @return array{
     *     ColumnEntity&m\MockInterface
     * }
     */
    public function getColumns()
    {
        /** @var ColumnEntity&m\MockInterface $column */
        $column = m::mock('Xpressengine\DynamicField\ColumnEntity');
        $column->shouldReceive('add');
        $column->shouldReceive('value')
            ->with('name')
            ->andReturn('id');
        $column->shouldReceive('drop');

        return [$column];
    }

    /**
     * return rules
     *
     * @return array
     */
    public function getRules()
    {
        return ['rules'];
    }

    /**
     * 다이나믹필스 생성할 때 타입 설정에 적용될 rule 반환
     *
     * @return array
     */
    public function getSettingsRules()
    {
        return ['settings_rules'];
    }

    /**
     * Dynamic Field 설정 페이지에서 각 fieldType 에 필요한 설정 등록 페이지 반환
     * return html tag string
     *
     * @param ConfigEntity|null $config config entity
     *
     * @return string
     */
    public function getSettingsView(?ConfigEntity $config = null)
    {
        return '';
    }
}

/**
 * Class TestSkin
 *
 * @category    DynamicField
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TestSkin extends AbstractSkin
{
    /**
     * get name of skin
     *
     * @return string
     */
    public function name()
    {
        return 'skin_name';
    }

    /**
     * get view file directory path
     *
     * @return string
     */
    public function getPath()
    {
        return 'skin_path';
    }

    /**
     * 다이나믹필스 생성할 때 스킨 설정에 적용될 rule 반환
     *
     * @return array
     */
    public function getSettingsRules()
    {
        return ['skin_setting_rules'];
    }
}
