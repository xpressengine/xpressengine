<?php

/**
 * Class InstanceManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Document;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Builder;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as M;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Document\ConfigHandler;
use Xpressengine\Document\Exceptions\DivisionTableAlreadyExistsException;
use Xpressengine\Document\InstanceManager;
use Xpressengine\Document\Models\Document;

/**
 * Class InstanceManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstanceManagerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var ConfigHandler&MockInterface
     */
    protected $configHandler;

    /** @var VirtualConnectionInterface&MockInterface */
    private $conn;

    /**
     * set up
     */
    public function setUp(): void
    {
        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = M::mock('Xpressengine\Database\VirtualConnectionInterface');
        $conn->shouldReceive('transactionLevel')->andReturn(0);
        $conn->shouldReceive('transaction')
            ->andReturnUsing(fn ($callback) => $callback());
        $conn->shouldReceive('getTablePrefix')->andReturn('table-prefix');

        $this->conn = $conn;

        /** @var ConfigHandler&MockInterface $configHandler */
        $configHandler = M::mock('Xpressengine\Document\ConfigHandler');
        $this->configHandler = $configHandler;
    }

    /**
     * test add instance
     */
    public function test_add_rejects_existing_division_table(): void
    {
        $this->expectException(DivisionTableAlreadyExistsException::class);

        $instanceId = 'instance-id';

        $configHandler = $this->configHandler;

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('division')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('instanceId')
            ->andReturn($instanceId);

        $configHandler->shouldReceive('add');

        $schemaBuilder = $this->getSchemaBuilder();
        $schemaBuilder->shouldReceive('hasTable')->andReturn(true);

        $this->conn->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);

        $manager = new InstanceManager($this->conn, $configHandler);

        $manager->add($config);
    }

    public function test_config_error_drops_division_for_retry(): void
    {
        $config = new ConfigEntity();
        $config->set('instanceId', 'retry');
        $config->set('division', true);

        $schema = $this->getSchemaBuilder();
        $schema->shouldReceive('hasTable')
            ->with('documents_retry')
            ->andReturn(false);
        $schema->shouldReceive('hasTable')
            ->with(M::on(static fn ($table) => str_starts_with(
                $table,
                'pending_',
            )))
            ->andReturn(false);
        $schema->shouldReceive('dropIfExists')
            ->once()
            ->with('documents_retry');
        $this->conn->shouldReceive('getSchemaBuilder')->andReturn($schema);

        $error = new RuntimeException('write failed');
        $this->configHandler->shouldReceive('add')
            ->once()
            ->andThrow($error);
        $this->configHandler->shouldReceive('add')
            ->once()
            ->with($config);

        $manager = new InstanceManager($this->conn, $this->configHandler);

        try {
            $manager->add($config);

            $this->fail('Expected config failure');
        } catch (RuntimeException $e) {
            $this->assertSame($error, $e);
        }

        $manager->add($config);
    }

    public function test_publish_failure_drops_only_new_division()
    {
        $config = new ConfigEntity();
        $config->set('instanceId', 'race');
        $config->set('division', true);

        /** @var Builder&MockInterface $schema */
        $schema = M::mock(Builder::class);
        $schema->shouldReceive('hasTable')
            ->with('documents_race')
            ->andReturn(false);
        $schema->shouldReceive('hasTable')
            ->with(M::on(static fn ($table) => str_starts_with(
                $table,
                'pending_',
            )))
            ->andReturn(false);

        $pending = null;

        $schema->shouldReceive('create')
            ->once()
            ->andReturnUsing(function ($table) use (&$pending) {
                $pending = $table;
            });

        $schema->shouldReceive('rename')
            ->once()
            ->with(M::any(), 'documents_race')
            ->andThrow(new RuntimeException('concurrent creation'));

        $schema->shouldReceive('dropIfExists')
            ->once()
            ->with(M::on(function ($table) use (&$pending) {
                return $table === $pending && $table !== 'documents_race';
            }));

        $this->conn->shouldReceive('getSchemaBuilder')->andReturn($schema);

        $this->configHandler->shouldNotReceive('add');

        $this->expectExceptionMessage('concurrent creation');

        (new InstanceManager($this->conn, $this->configHandler))->add($config);
    }

    public function test_missing_instance_keeps_global_documents(): void
    {
        $config = new ConfigEntity();
        $config->set('division', true);

        $this->configHandler->shouldReceive('remove')->once();

        $this->conn->shouldNotReceive('getSchemaBuilder');

        (new InstanceManager($this->conn, $this->configHandler))->remove($config);
    }

    /**
     * test remove instance
     */
    public function test_remove_document_instance(): void
    {
        $instanceId = 'instance-id';

        $configHandler = $this->configHandler;

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('division')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('instanceId')
            ->andReturn($instanceId);

        $configHandler->shouldReceive('remove')
            ->once()
            ->with($config);

        $schemaBuilder = $this->getSchemaBuilder();
        $schemaBuilder->shouldReceive('dropIfExists')
            ->once()
            ->with('documents_instance-id');

        $this->conn->shouldReceive('getSchemaBuilder')
            ->andReturn($schemaBuilder);

        $manager = new InstanceManager($this->conn, $configHandler);

        $manager->remove($config);
    }

    /**
     * test remove instance
     */
    public function test_get_division_table_name(): void
    {
        $instanceId = 'instance-id';

        $configHandler = $this->configHandler;

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('division')
            ->andReturn(false);
        $config->shouldReceive('get')
            ->with('instanceId')
            ->andReturn(null);

        $manager = new InstanceManager($this->conn, $configHandler);

        $this->assertEquals(Document::TABLE_NAME, $manager->getDivisionTableName($config));

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('division')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('instanceId')
            ->andReturn(null);

        $manager = new InstanceManager($this->conn, $configHandler);

        $this->assertEquals(Document::TABLE_NAME, $manager->getDivisionTableName($config));

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('division')
            ->andReturn(true);
        $config->shouldReceive('get')
            ->with('instanceId')
            ->andReturn($instanceId);

        $manager = new InstanceManager($this->conn, $configHandler);

        $this->assertEquals(
            sprintf('%s_%s', Document::TABLE_NAME, $instanceId),
            $manager->getDivisionTableName($config),
        );
    }

    /**
     * get config entity
     *
     * @return ConfigEntity&MockInterface
     */
    private function getConfigEntity()
    {
        return M::mock('Xpressengine\Config\ConfigEntity');
    }

    /**
     * get schema builder
     *
     * @return Builder&MockInterface
     */
    private function getSchemaBuilder()
    {
        /** @var Builder&MockInterface $schemaBuilder */
        $schemaBuilder = M::mock('Illuminate\Database\Schema\Builder');
        $schemaBuilder->shouldReceive('getColumnListing')
            ->andReturn(['some']);
        $schemaBuilder->shouldReceive('create');
        $schemaBuilder->shouldReceive('rename');

        return $schemaBuilder;
    }

    /**
     * Get the connection.
     *
     * @return Connection&MockInterface
     */
    private function getConnection()
    {
        /** @var Connection&MockInterface $connection */
        $connection = M::mock('Illuminate\Database\Connection');

        return $connection;
    }
}
