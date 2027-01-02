<?php

/**
 * Class DynamicQueryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Database;

use Illuminate\Database\Connection;
use Illuminate\Database\MultipleColumnsSelectedException;
use Illuminate\Database\Query\Grammars\Grammar;
use Illuminate\Database\Query\Processors\Processor;
use Illuminate\Database\Schema\Builder as SchemaBuilder;
use Illuminate\Database\SQLiteConnection;
use LogicException;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnection;
use Xpressengine\DynamicField\AbstractType;

/**
 * Class DynamicQueryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DynamicQueryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var Processor&m\MockInterface
     */
    protected $processor;

    /**
     * @var Grammar&m\MockInterface
     */
    protected $grammar;

    /**
     * @var Connection&m\MockInterface
     */
    protected $connection;

    /**
     * @var VirtualConnection&m\MockInterface
     */
    protected $connector;

    /**
     * set up
     */
    public function setUp(): void
    {
    }

    public function test_select_and_cursor_use_requested_fetch_mode(): void
    {
        $db = new SQLiteConnection(new PDO('sqlite::memory:'));
        $connection = new VirtualConnection($db, m::mock(ProxyManager::class));
        $query = 'select ? as title';
        $expected = [
            [
                'title' => 'XE',
            ],
        ];

        $this->assertSame($expected, $connection->select(
            $query,
            ['XE'],
            false,
            [PDO::FETCH_ASSOC],
        ));
        $this->assertSame($expected, iterator_to_array($connection->cursor(
            $query,
            ['XE'],
            true,
            [PDO::FETCH_ASSOC],
        )));
        $this->assertSame('XE', $connection->select($query, ['XE'])[0]->title);
    }

    public function test_aliased_queries_share_transaction(): void
    {
        $db = new SQLiteConnection(new PDO('sqlite::memory:'));
        $db->statement('create table posts (id integer primary key)');
        $db->statement('insert into posts values (7)');
        $connection = new VirtualConnection($db, m::mock(ProxyManager::class));

        $result = $connection->transaction(function (VirtualConnection $transaction) {
            $post = $transaction->dynamic('posts', [], false)->first();

            return $transaction
                ->table('posts', 'p')
                ->where('p.id', $post->id)
                ->value('p.id');
        });

        $this->assertSame(7, $result);
    }

    public function test_paginate_honors_page_and_optional_total(): void
    {
        $db = new SQLiteConnection(new PDO('sqlite::memory:'));
        $db->statement('create table posts (id integer primary key, visible integer)');
        $db->statement('insert into posts values (1, 0), (2, 1), (3, 1), (4, 1)');
        $db->enableQueryLog();

        /** @var ProxyManager&m\MockInterface $proxy */
        $proxy = m::mock(ProxyManager::class);
        $proxy->shouldReceive('set');

        $proxy->shouldReceive('get')->andReturnUsing(function (DynamicQuery $query) {
            $query->join(
                'posts as visible_posts',
                'posts.id',
                '=',
                'visible_posts.id',
            )
                ->where(
                    'visible_posts.visible',
                    1,
                );
        });

        $connection = new VirtualConnection($db, $proxy);

        foreach ([
            'table' => [
                4,
                2,
            ],
            'dynamic' => [
                3,
                3,
            ],
        ] as $method => [$rowCount, $secondId]) {
            $calls = 0;

            $count = function () use (&$calls) {
                ++$calls;

                return 13;
            };

            foreach ([
                [
                    [],
                    $rowCount,
                    2,
                ],
                [
                    [
                        9,
                    ],
                    9,
                    1,
                ],
                [
                    [
                        $count,
                    ],
                    13,
                    1,
                ],
                [
                    [
                        0,
                    ],
                    0,
                    0,
                ],
            ] as [$arguments, $expectedTotal, $queryCount]) {
                $query = $connection->{$method}('posts')->orderBy('posts.id');

                $db->flushQueryLog();

                $page = $query->paginate(1, ['posts.id'], 'posts_page', 2, ...$arguments);

                $this->assertSame('posts_page', $page->getPageName());
                $this->assertSame(2, $page->currentPage());
                $this->assertSame($expectedTotal, $page->total());
                $this->assertSame(
                    $expectedTotal === 0 ? [] : [$secondId],
                    $page->pluck('id')->all(),
                );
                $this->assertCount($queryCount, $db->getQueryLog());
            }

            $this->assertSame(1, $calls);

            $db->flushQueryLog();

            $simple = $connection->{$method}('posts')
                ->orderBy('posts.id')
                ->simplePaginate(1, ['posts.id'], 'posts_page', 2);

            $this->assertSame('posts_page', $simple->getPageName());
            $this->assertSame(2, $simple->currentPage());
            $this->assertTrue($simple->hasMorePages());
            $this->assertSame([$secondId], $simple->pluck('id')->all());
            $this->assertCount(1, $db->getQueryLog());
        }
    }

    public function test_proxy_mutations_require_a_matching_base_row_even_for_field_only_updates(): void
    {
        $db = new SQLiteConnection(new PDO('sqlite::memory:'));
        $db->statement('create table posts (id integer primary key, owner integer)');
        $db->statement('insert into posts values (1, 2)');
        $proxy = m::mock(ProxyManager::class);
        $proxy->shouldReceive('set');
        $proxy->shouldReceive('update')->once()->with(['extra' => 'allowed'], m::any());
        $proxy->shouldNotReceive('delete');
        $connection = m::mock(VirtualConnection::class, [$db, $proxy])->makePartial();
        $connection->shouldReceive('getSchema')->andReturn(['id', 'owner']);

        $query = $connection->dynamic('posts')->where('id', 1);
        $excluded = (clone $query)->where('owner', 3);
        $this->assertSame(0, $excluded->update(['extra' => 'excluded']));
        $this->assertSame(0, $excluded->delete());
        $this->assertSame(0, $query->where('owner', 2)->update(['extra' => 'allowed']));
    }

    public function test_joined_delete_scopes_proxy_data_to_base_row(): void
    {
        $db = new SQLiteConnection(new PDO('sqlite::memory:'));
        $db->statement('create table posts (id integer primary key)');
        $db->statement('create table approvals (id integer primary key, post_id integer)');
        $db->statement('create table fields (target_id integer primary key)');
        $db->statement('insert into posts values (1), (2)');
        $db->statement('insert into approvals values (2, 1)');
        $db->statement('insert into fields values (1), (2)');

        /** @var AbstractType&m\MockInterface $field */
        $field = m::mock(AbstractType::class);
        $field->makePartial();

        /** @var ProxyManager&m\MockInterface $proxy */
        $proxy = m::mock(ProxyManager::class);
        $proxy->shouldReceive('set');
        $proxy->shouldReceive('delete')->andReturnUsing(function (array $wheres) use ($db, $field) {
            $db
                ->table('fields')
                ->where($field->getWhere($wheres, new ConfigEntity))
                ->delete();
        });

        $connection = new VirtualConnection($db, $proxy);
        $query = $connection->dynamic('posts')->join(
            'approvals',
            'approvals.post_id',
            '=',
            'posts.id',
        );

        $this->assertSame(0, (clone $query)->delete(2));

        $this->assertSame(
            [
                1,
                2,
            ],
            $db
                ->table('fields')
                ->orderBy('target_id')
                ->pluck('target_id')
                ->all(),
        );

        $this->assertSame(
            1,
            $query
                ->where('posts.id', 1)
                ->where('approvals.id', 2)
                ->delete(),
        );
        $this->assertSame([2], $db->table('posts')->pluck('id')->all());
        $this->assertSame([2], $db->table('fields')->pluck('target_id')->all());
    }

    public function test_joined_delete_rejects_ambiguous_base_ids(): void
    {
        $db = new SQLiteConnection(new PDO('sqlite::memory:'));
        $db->statement('create table posts (id integer primary key)');
        $db->statement('create table approvals (post_id integer)');
        $db->statement('insert into posts values (1), (2)');
        $db->statement('insert into approvals values (1)');
        $connection = new VirtualConnection($db, m::mock(ProxyManager::class));
        $query = $connection->dynamic('posts')->join(
            'approvals',
            'approvals.post_id',
            '=',
            'posts.id',
        );

        foreach ([
            (clone $query)->where('approvals.post_id', 1),
            (clone $query)->whereIn(
                'posts.id',
                [
                    1,
                    2,
                ],
            ),
            (clone $query)->where('posts.id', 1)->orWhere('posts.id', 2),
        ] as $delete) {
            try {
                $delete->delete();

                $this->fail('A joined proxy delete without a single target must be rejected.');
            } catch (LogicException) {
                $this->assertSame(
                    [
                        1,
                        2,
                    ],
                    $db->table('posts')->orderBy('id')->pluck('id')->all(),
                );
            }
        }
    }

    public function test_scalar_handles_bindings_read_modes_and_nulls(): void
    {
        $write = new PDO('sqlite::memory:');
        $read = new PDO('sqlite::memory:');

        $write->exec('create table posts (id integer); insert into posts values (5)');

        $read->exec('create table posts (id integer); insert into posts values (0)');

        $db = new SQLiteConnection($write);
        $db->setReadPdo($read);
        $connection = new VirtualConnection($db, m::mock(ProxyManager::class));

        $sql = 'select id from posts where id >= ?';

        $this->assertSame(0, $connection->scalar($sql, [0]));
        $this->assertSame(5, $connection->scalar($sql, [0], false));
        $this->assertNull($connection->scalar($sql, [1]));
        $this->assertNull($connection->scalar('select null'));

        $this->expectException(MultipleColumnsSelectedException::class);

        $connection->scalar('select 1 as first, 2 as second');
    }

    /**
     * test proxy setting
     */
    public function test_set_proxy(): void
    {
        $query = $this->getInstance();

        $query->useProxy(true);
        $reflection = new ReflectionClass(get_class($query));
        $propertyProxy = $reflection->getProperty('proxy');
        $proxy = $propertyProxy->getValue($query);
        $propertyDynamic = $reflection->getProperty('dynamic');
        $dynamic = $propertyDynamic->getValue($query);

        $this->assertTrue($proxy);
        $this->assertTrue($dynamic);

        $query->useProxy(false);
        $proxy = $propertyProxy->getValue($query);

        $this->assertFalse($proxy);

        $query->useDynamic(false);
        $dynamic = $propertyDynamic->getValue($query);

        $this->assertFalse($dynamic);

        $setOptions = [
            'option1',
            'option2',
        ];

        $query->setProxyOption($setOptions);

        $property = $reflection->getProperty('options');
        $options = $property->getValue($query);

        $this->assertEquals($setOptions, $options);

        $query->useProxy(true);

        /** @var ProxyManager&m\MockInterface $proxyManager */
        $proxyManager = m::mock('Xpressengine\Database\ProxyManager');
        $proxyManager->shouldReceive('set');
        $this->connector->shouldReceive('getProxyManager')
            ->andReturn($proxyManager);

        $this->assertNull($query->getProxyManager());

        $query->useDynamic(true);

        $this->assertInstanceOf(
            'Xpressengine\Database\ProxyManager',
            $query->getProxyManager(),
        );
    }

    /**
     * test query builder interface without proxy, dynamic
     */
    public function test_without_dynamic_and_proxy(): void
    {
        /** @var Processor&m\MockInterface $processor */
        $processor = m::mock('Illuminate\Database\Query\Processors\Processor');

        $processor->shouldReceive('processSelect')->andReturn([
            [
                'id' => 1,
            ],
        ]);

        $processor->shouldReceive('processInsertGetId')->andReturn(1);

        /** @var Grammar&m\MockInterface $grammar */
        $grammar = m::mock('Illuminate\Database\Query\Grammars\Grammar');
        $grammar->shouldReceive('getBitwiseOperators')->passthru();
        $grammar->shouldReceive('compileInsert')
            ->andReturn('insert into table');
        $grammar->shouldReceive('compileInsertGetId')
            ->andReturn('insert into table');
        $grammar->shouldReceive('compileUpdate')
            ->andReturn('update table set');
        $grammar->shouldReceive('compileDelete')
            ->andReturn('delete from table');
        $grammar->shouldReceive('compileSelect')
            ->andReturn('select * from table');
        $grammar->shouldReceive('prepareBindingsForUpdate')->andReturn([]);
        $grammar->shouldReceive('prepareBindingsForDelete')->andReturn([]);

        /** @var Connection&m\MockInterface $connection */
        $connection = m::mock('Illuminate\Database\Connection');
        $connection->shouldReceive('getPostProcessor')
            ->andReturn($processor);
        $connection->shouldReceive('getQueryGrammar')->andReturn($grammar);

        /** @var VirtualConnection&m\MockInterface $connector */
        $connector = m::mock('Xpressengine\Database\VirtualConnection');
        $connector->shouldReceive('getDefaultConnection')
            ->andReturn($connection);
        $connector->shouldReceive('insert')->andReturn(true);
        $connector->shouldReceive('insertGetId')->andReturn(1);
        $connector->shouldReceive('update')->andReturn(1);
        $connector->shouldReceive('delete')->andReturn(1);
        $connector->shouldReceive('select')->andReturn(1);

        $params = ['some' => 'some'];

        $query = new DynamicQuery($connector, $grammar, $processor);
        $query->useProxy(false);

        $this->assertEquals(true, $query->insert($params));
        $this->assertEquals(1, $query->insertGetId($params));
        $this->assertEquals(true, $query->update($params));
        $this->assertEquals(true, $query->delete($params));

        $this->assertEquals(
            [
                [
                    'id' => 1,
                ],
            ],
            $query->get()->all(),
        );

        $this->assertEquals(['id' => 1], $query->first());
        $this->assertInstanceOf('Xpressengine\Database\DynamicQuery', $query->where([]));
    }

    /**
     * test query builder interface without proxy, dynamic
     */
    public function test_with_dynamic_without_proxy(): void
    {
        $params = ['some' => 'some'];

        /** @var Processor&m\MockInterface $processor */
        $processor = m::mock('Illuminate\Database\Query\Processors\Processor');

        $processor->shouldReceive('processSelect')->andReturn([
            [
                'id' => 1,
            ],
        ]);

        $processor->shouldReceive('processInsertGetId')->andReturn(1);

        /** @var Grammar&m\MockInterface $grammar */
        $grammar = m::mock('Illuminate\Database\Query\Grammars\Grammar');
        $grammar->shouldReceive('getBitwiseOperators')->passthru();
        $grammar->shouldReceive('compileInsert')
            ->andReturn('insert into table');
        $grammar->shouldReceive('compileInsertGetId')
            ->andReturn('insert into table');
        $grammar->shouldReceive('compileUpdate')
            ->andReturn('update table set');
        $grammar->shouldReceive('compileDelete')
            ->andReturn('delete from table');
        $grammar->shouldReceive('compileSelect')
            ->andReturn('select * from table');
        $grammar->shouldReceive('prepareBindingsForUpdate')->andReturn([]);
        $grammar->shouldReceive('prepareBindingsForDelete')->andReturn([]);

        /** @var SchemaBuilder&m\MockInterface $schemaBuilder */
        $schemaBuilder = m::mock('Illuminate\Database\Schema\Builder');
        $schemaBuilder->shouldReceive('getColumnListing')
            ->andReturn(['some']);

        /** @var Connection&m\MockInterface $connection */
        $connection = m::mock('Illuminate\Database\Connection');
        $connection->shouldReceive('getPostProcessor')
            ->andReturn($processor);
        $connection->shouldReceive('getQueryGrammar')->andReturn($grammar);
        $connection->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);

        /** @var VirtualConnection&m\MockInterface $connector */
        $connector = m::mock('Xpressengine\Database\VirtualConnection');
        $connector->shouldReceive('getDefaultConnection')
            ->andReturn($connection);
        $connector->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);
        $connector->shouldReceive('insert')->andReturn(true);
        $connector->shouldReceive('insertGetId')->andReturn(1);
        $connector->shouldReceive('update')->andReturn(1);
        $connector->shouldReceive('delete')->andReturn(1);
        $connector->shouldReceive('select')->andReturn(1);
        $connector->shouldReceive('getSchema')->andReturn($params);

        $query = new DynamicQuery($connector, $grammar, $processor);
        $query->useProxy(false);

        $this->assertEquals(true, $query->insert($params));
        $this->assertEquals(1, $query->insertGetId($params));
        $this->assertEquals(true, $query->update($params));
        $this->assertEquals(true, $query->delete($params));

        $this->assertEquals(
            [
                [
                    'id' => 1,
                ],
            ],
            $query->get()->all(),
        );

        $this->assertEquals(['id' => 1], $query->first());
        $this->assertInstanceOf('Xpressengine\Database\DynamicQuery', $query->where([]));
    }

    /**
     * test query builder interface without proxy, dynamic
     */
    public function test_with_dynamic_and_proxy(): void
    {
        $params = ['some' => 'some'];

        /** @var Processor&m\MockInterface $processor */
        $processor = m::mock('Illuminate\Database\Query\Processors\Processor');

        $processor->shouldReceive('processSelect')->andReturn([
            [
                'id' => 1,
            ],
        ]);

        $processor->shouldReceive('processInsertGetId')->andReturn(1);

        /** @var Grammar&m\MockInterface $grammar */
        $grammar = m::mock('Illuminate\Database\Query\Grammars\Grammar');
        $grammar->shouldReceive('getBitwiseOperators')->passthru();
        $grammar->shouldReceive('compileInsert')
            ->andReturn('insert into table');
        $grammar->shouldReceive('compileInsertGetId')
            ->andReturn('insert into table');
        $grammar->shouldReceive('compileUpdate')
            ->andReturn('update table set');
        $grammar->shouldReceive('compileDelete')
            ->andReturn('delete from table');
        $grammar->shouldReceive('compileSelect')
            ->andReturn('select * from table');
        $grammar->shouldReceive('prepareBindingsForUpdate')->andReturn([]);
        $grammar->shouldReceive('prepareBindingsForDelete')->andReturn([]);

        /** @var SchemaBuilder&m\MockInterface $schemaBuilder */
        $schemaBuilder = m::mock('Illuminate\Database\Schema\Builder');
        $schemaBuilder->shouldReceive('getColumnListing')
            ->andReturn(['some']);

        /** @var Connection&m\MockInterface $connection */
        $connection = m::mock('Illuminate\Database\Connection');
        $connection->shouldReceive('getPostProcessor')
            ->andReturn($processor);
        $connection->shouldReceive('getQueryGrammar')->andReturn($grammar);
        $connection->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);

        /** @var ProxyManager&m\MockInterface $proxyManager */
        $proxyManager = m::mock('Xpressengine\Database\ProxyManager');
        $proxyManager->shouldReceive('set');
        $proxyManager->shouldReceive('insert');
        $proxyManager->shouldReceive('update');
        $proxyManager->shouldReceive('delete');
        $proxyManager->shouldReceive('wheres');
        $proxyManager->shouldReceive('orders');

        /** @var VirtualConnection&m\MockInterface $connector */
        $connector = m::mock('Xpressengine\Database\VirtualConnection');
        $connector->shouldReceive('getDefaultConnection')
            ->andReturn($connection);
        $connector->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);
        $connector->shouldReceive('getProxyManager')
            ->andReturn($proxyManager);
        $connector->shouldReceive('insert')->andReturn(true);
        $connector->shouldReceive('insertGetId')->andReturn(1);
        $connector->shouldReceive('update')->andReturn(1);
        $connector->shouldReceive('delete')->andReturn(1);
        $connector->shouldReceive('select')->andReturn(1);
        $connector->shouldReceive('getSchema')->andReturn($params);
        $connector->shouldReceive('transaction')->andReturnUsing(fn ($callback) => $callback());

        $query = new DynamicQuery($connector, $grammar, $processor);
        $query->useProxy(true);

        $this->assertEquals(true, $query->insert($params));
        $this->assertEquals(1, $query->insertGetId($params));
        $this->assertEquals(true, $query->update($params));
        $this->assertEquals(true, $query->delete($params));
        $this->assertInstanceOf('Xpressengine\Database\DynamicQuery', $query->where([]));

        $proxyManager->shouldReceive('get');
        $proxyManager->shouldReceive('first');

        $this->assertEquals(
            [
                [
                    'id' => 1,
                ],
            ],
            $query->get()->all(),
        );

        $this->assertEquals(['id' => 1], $query->first());
    }

    /**
     * get query builder instance
     *
     * @return DynamicQuery&m\MockInterface
     */
    private function getInstance($proxy = false)
    {
        /** @var Processor&m\MockInterface $processor */
        $processor = m::mock('Illuminate\Database\Query\Processors\Processor');

        /** @var Grammar&m\MockInterface $grammar */
        $grammar = m::mock('Illuminate\Database\Query\Grammars\Grammar');
        $grammar->shouldReceive('getBitwiseOperators')->passthru();
        $grammar->shouldReceive('compileSelect')
            ->andReturn('select * from table');

        /** @var Connection&m\MockInterface $connection */
        $connection = m::mock('Illuminate\Database\Connection');
        $connection->shouldReceive('getPostProcessor')
            ->andReturn($processor);
        $connection->shouldReceive('getQueryGrammar')->andReturn($grammar);

        /** @var VirtualConnection&m\MockInterface $connector */
        $connector = m::mock('Xpressengine\Database\VirtualConnection');
        $connector->shouldReceive('getDefaultConnection')
            ->andReturn($connection);

        $this->processor = $processor;
        $this->grammar = $grammar;
        $this->connection = $connection;
        $this->connector = $connector;

        /** @var DynamicQuery&m\MockInterface $dynamicQuery */
        $dynamicQuery = m::mock(
            'Xpressengine\Database\DynamicQuery',
            [
                $this->connector,
                $this->grammar,
                $this->processor,
            ],
        );

        $dynamicQuery->shouldAllowMockingProtectedMethods()->makePartial();

        $dynamicQuery->setProxyOption([]);
        $dynamicQuery->useDynamic(true);
        $dynamicQuery->useProxy($proxy);

        return $dynamicQuery->from('table');
    }
}
