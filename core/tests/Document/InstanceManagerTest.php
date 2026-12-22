<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Document;

use Mockery as M;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Document\InstanceManager;
use Xpressengine\Document\Models\Document;

/**
 * InstanceManagerTest
 * @package Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class InstanceManagerTest extends TestCase
{
    /**
     * @var M\MockInterface|\Xpressengine\Document\ConfigHandler
     */
    protected $configHandler;

    private $conn;

    /**
     * tear down
     *
     * @return void
     */
    public function tearDown(): void
    {
        m::close();
    }

    /**
     * set up
     *
     * @return void
     */
    public function setUp(): void
    {
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $conn->shouldReceive('transactionLevel')->andReturn(0);
        $conn->shouldReceive('transaction')->andReturnUsing(fn ($callback) => $callback());
        $conn->shouldReceive('getTablePrefix')->andReturn('table-prefix');

        $this->conn = $conn;

        $configHandler = m::mock('Xpressengine\Document\ConfigHandler');
        $this->configHandler = $configHandler;

    }

    /**
     * test add instance
     *
     * @return void
     */
    public function testAdd()
    {
        $instanceId = 'instance-id';

        $configHandler = $this->configHandler;

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('division')->andReturn(true);
        $config->shouldReceive('get')->with('instanceId')->andReturn($instanceId);

        $configHandler->shouldReceive('add');

        $schemaBuilder = $this->getSchemaBuilder();
        $schemaBuilder->shouldReceive('hasTable')->andReturn(false);
        $schemaBuilder->shouldReceive('setConnection');

        $this->conn->shouldReceive('getSchemaBuilder')->andReturn($schemaBuilder);
        $this->conn->shouldReceive('master')->andReturn($this->getConnection());

        $manager = new InstanceManager($this->conn, $configHandler);

        $manager->add($config);
    }

    /**
     * test add instance
     */
    public function testAddFailDivisionTableExist()
    {
        $this->expectException(\Xpressengine\Document\Exceptions\DivisionTableAlreadyExistsException::class);
        $instanceId = 'instance-id';

        $configHandler = $this->configHandler;

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('division')->andReturn(true);
        $config->shouldReceive('get')->with('instanceId')->andReturn($instanceId);

        $configHandler->shouldReceive('add');

        $schemaBuilder = $this->getSchemaBuilder();
        $schemaBuilder->shouldReceive('hasTable')->andReturn(true);

        $this->conn->shouldReceive('getSchemaBuilder')->andReturn($schemaBuilder);

        $manager = new InstanceManager($this->conn, $configHandler);

        $manager->add($config);
    }

    public function testFailedConfigWriteDropsNewDivisionAndAllowsRetry()
    {
        $config = new \Xpressengine\Config\ConfigEntity;
        $config->set('instanceId', 'retry');
        $config->set('division', true);
        $schema = $this->getSchemaBuilder();
        $schema->shouldReceive('hasTable')->with('documents_retry')->andReturn(false);
        $schema->shouldReceive('dropIfExists')->once()->with('documents_retry');
        $this->conn->shouldReceive('getSchemaBuilder')->andReturn($schema);
        $error = new RuntimeException('write failed');
        $this->configHandler->shouldReceive('add')->once()->andThrow($error);
        $this->configHandler->shouldReceive('add')->once()->with($config);
        $manager = new InstanceManager($this->conn, $this->configHandler);

        try {
            $manager->add($config);
            $this->fail('Expected config failure');
        } catch (RuntimeException $e) {
            $this->assertSame($error, $e);
        }

        $manager->add($config);
    }

    public function testFailedDivisionPublishCleansOnlyTheNewTable()
    {
        $config = new \Xpressengine\Config\ConfigEntity;
        $config->set('instanceId', 'race');
        $config->set('division', true);
        $schema = m::mock(\Illuminate\Database\Schema\Builder::class);
        $schema->shouldReceive('hasTable')->with('documents_race')->andReturn(false);
        $pending = null;

        $schema->shouldReceive('create')->once()->andReturnUsing(function ($table) use (&$pending) {
            $pending = $table;
        });

        $schema->shouldReceive('rename')->once()->with(m::any(), 'documents_race')
            ->andThrow(new RuntimeException('concurrent creation'));

        $schema->shouldReceive('dropIfExists')->once()->with(m::on(function ($table) use (&$pending) {
            return $table === $pending && $table !== 'documents_race';
        }));

        $this->conn->shouldReceive('getSchemaBuilder')->andReturn($schema);
        $this->configHandler->shouldNotReceive('add');

        $this->expectExceptionMessage('concurrent creation');
        (new InstanceManager($this->conn, $this->configHandler))->add($config);
    }

    public function testRemovalNeverDropsGlobalDocumentsForMissingInstance()
    {
        $config = new \Xpressengine\Config\ConfigEntity;
        $config->set('division', true);
        $this->configHandler->shouldReceive('remove')->once();
        $this->conn->shouldNotReceive('getSchemaBuilder');

        (new InstanceManager($this->conn, $this->configHandler))->remove($config);
    }

    /**
     * test put instance config
     *
     * @return void
     */
    public function testPut()
    {
        $configHandler = $this->configHandler;
        $configHandler->shouldReceive('put');

        $manager = new InstanceManager($this->conn, $configHandler);

        $config = $this->getConfigEntity();
        $configHandler->shouldReceive('put');

        $manager->put($config);
    }

    /**
     * test remove instance
     *
     * @return void
     */
    public function testRemove()
    {
        $instanceId = 'instance-id';

        $configHandler = $this->configHandler;

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('division')->andReturn(true);
        $config->shouldReceive('get')->with('instanceId')->andReturn($instanceId);

        $configHandler->shouldReceive('remove')->once()->with($config);

        $schemaBuilder = $this->getSchemaBuilder();
        $schemaBuilder->shouldReceive('dropIfExists')->once()->with('documents_instance-id');

        $this->conn->shouldReceive('getSchemaBuilder')->andReturn($schemaBuilder);

        $manager = new InstanceManager($this->conn, $configHandler);

        $manager->remove($config);
    }

    /**
     * test remove instance
     *
     * @return void
     */
    public function testGetDivisionTableName()
    {
        $instanceId = 'instance-id';

        $configHandler = $this->configHandler;

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('division')->andReturn(false);
        $config->shouldReceive('get')->with('instanceId')->andReturn(null);

        $manager = new InstanceManager($this->conn, $configHandler);

        $this->assertEquals(Document::TABLE_NAME, $manager->getDivisionTableName($config));

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('division')->andReturn(true);
        $config->shouldReceive('get')->with('instanceId')->andReturn(null);

        $manager = new InstanceManager($this->conn, $configHandler);

        $this->assertEquals(Document::TABLE_NAME, $manager->getDivisionTableName($config));

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('division')->andReturn(true);
        $config->shouldReceive('get')->with('instanceId')->andReturn($instanceId);

        $manager = new InstanceManager($this->conn, $configHandler);

        $this->assertEquals(
            sprintf('%s_%s', Document::TABLE_NAME, $instanceId),
            $manager->getDivisionTableName($config),
        );
    }

    /**
     * get config entity
     *
     * @return M\MockInterface|\Xpressengine\Config\ConfigEntity
     */
    private function getConfigEntity()
    {
        return m::mock('Xpressengine\Config\ConfigEntity');
    }

    /**
     * get schema builder
     *
     * @return \Illuminate\Database\Schema\Builder
     */
    private function getSchemaBuilder()
    {
        $schemaBuilder = m::mock('Illuminate\Database\Schema\Builder');
        $schemaBuilder->shouldReceive('getColumnListing')->andReturn(['some']);
        $schemaBuilder->shouldReceive('create');
        $schemaBuilder->shouldReceive('rename');

        return $schemaBuilder;
    }

    /**
     * get connnection
     *
     * @return \Illuminate\Database\Connection
     */
    private function getConnection()
    {
        $connection = m::mock('Illuminate\Database\Connection');

        return $connection;
    }
}
