<?php

/**
 * Class DatabaseProxyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\DynamicField;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\ConfigHandler;
use Xpressengine\DynamicField\DatabaseProxy;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\Exceptions\InvalidOptionException;
use Xpressengine\DynamicField\RegisterHandler;

/**
 * Class DatabaseProxyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DatabaseProxyTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var DynamicFieldHandler&MockInterface
     */
    protected $handler;

    /**
     * @var ConfigHandler&MockInterface
     */
    protected $configHandler;

    /**
     * @var RegisterHandler&MockInterface
     */
    protected $registerHandler;

    /**
     * set up
     *
     * @return void
     */
    public function setUp(): void
    {
        /** @var DynamicFieldHandler&MockInterface $handler */
        $handler = m::mock('Xpressengine\DynamicField\DynamicFieldHandler');
        /** @var ConfigHandler&MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        /** @var RegisterHandler&MockInterface $registerHandler */
        $registerHandler = m::mock('Xpressengine\DynamicField\RegisterHandler');

        $handler->shouldReceive('setConnection');
        $handler->shouldReceive('getConfigHandler')
            ->andReturn($configHandler);
        $handler->shouldReceive('getRegisterHandler')
            ->andReturn($registerHandler);

        $this->handler = $handler;
        $this->configHandler = $configHandler;
        $this->registerHandler = $registerHandler;
    }

    /**
     * test private method
     *
     * @return void
     */
    public function test_resolve_configs_table_method_and_type(): void
    {
        $handler = $this->handler;

        $proxy = new DatabaseProxy($handler);

        $this->configHandler->shouldReceive('gets')->andReturn([]);

        $result = $this->invokeMethod($proxy, 'getConfigs');

        $this->assertEquals([], $result);

        $config = $this->getConfigEntity();

        $this->configHandler->shouldReceive('isTableMethodCreate')
            ->andReturn(true);

        $result = $this->invokeMethod($proxy, 'isTableMethodCreate', [$config]);

        $this->assertTrue($result);

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $this->registerHandler->shouldReceive('getType')->andReturn($type);

        $result = $this->invokeMethod($proxy, 'getType', ['id']);

        $this->assertInstanceOf('Xpressengine\DynamicField\AbstractType', $result);
    }

    /**
     * test set without table option
     *
     * @return void
     */
    public function test_set_without_table_option(): void
    {
        $this->expectException(InvalidOptionException::class);

        $handler = $this->handler;

        /** @var DatabaseProxy&MockInterface $proxy */
        $proxy = m::mock('Xpressengine\DynamicField\DatabaseProxy', [$handler]);
        $proxy->shouldAllowMockingProtectedMethods()->makePartial();

        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');

        $proxy->set($conn, [
            'id' => 'id',
            'group' => 'group',
        ]);
    }

    /**
     * test get
     *
     * @return void
     */
    public function test_returns_the_query_from_the_database_proxy(): void
    {
        $handler = $this->handler;

        /** @var DatabaseProxy&MockInterface $proxy */
        $proxy = m::mock('Xpressengine\DynamicField\DatabaseProxy', [$handler]);
        $proxy->shouldAllowMockingProtectedMethods()->makePartial();

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('typeId')->andReturn('id');
        $config->shouldReceive('get')->with('use')->andReturn(true);

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $type->shouldReceive('setConfig')
            ->once()
            ->with($config)
            ->ordered();

        $this->configHandler->shouldReceive('isTableMethodCreate')
            ->andReturn(true);
        $this->configHandler->shouldReceive('gets')->andReturn([$config]);

        $this->registerHandler->shouldReceive('getType')->andReturn($type);

        /** @var DynamicQuery&MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');

        $type->shouldReceive('get')
            ->once()
            ->with($query)
            ->ordered();

        $result = $proxy->get($query);

        $this->assertSame($query, $result);
    }

    /**
     * test first
     *
     * @return void
     */
    public function test_returns_the_first_query_result(): void
    {
        $handler = $this->handler;

        /** @var DatabaseProxy&MockInterface $proxy */
        $proxy = m::mock('Xpressengine\DynamicField\DatabaseProxy', [$handler]);
        $proxy->shouldAllowMockingProtectedMethods()->makePartial();

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('typeId')->andReturn('id');
        $config->shouldReceive('get')->with('use')->andReturn(true);

        /** @var DynamicQuery&MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $type->shouldReceive('setConfig')
            ->once()
            ->with($config)
            ->ordered();

        $returned = m::mock(DynamicQuery::class);

        $type->shouldReceive('first')
            ->once()
            ->with($query)
            ->ordered()
            ->andReturn($returned);

        $this->configHandler->shouldReceive('isTableMethodCreate')
            ->andReturn(true);
        $this->configHandler->shouldReceive('gets')->andReturn([$config]);

        $this->registerHandler->shouldReceive('getType')->andReturn($type);

        $result = $proxy->first($query);

        $this->assertSame($returned, $result);
    }

    /**
     * test wheres
     *
     * @return void
     */
    public function test_wheres(): void
    {
        $handler = $this->handler;

        /** @var DatabaseProxy&MockInterface $proxy */
        $proxy = m::mock('Xpressengine\DynamicField\DatabaseProxy', [$handler]);
        $proxy->shouldAllowMockingProtectedMethods()->makePartial();

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('typeId')->andReturn('id');
        $config->shouldReceive('get')->with('use')->andReturn(true);

        /** @var DynamicQuery&MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $type->shouldReceive('setConfig')
            ->once()
            ->with($config)
            ->ordered();

        $params = ['field_id' => 'value'];
        $returned = m::mock(DynamicQuery::class);

        $type->shouldReceive('wheres')
            ->once()
            ->with($query, $params)
            ->ordered()
            ->andReturn($returned);

        $this->configHandler->shouldReceive('gets')->andReturn([$config]);

        $this->registerHandler->shouldReceive('getType')->andReturn($type);

        $result = $proxy->wheres($query, $params);

        $this->assertSame($returned, $result);
    }

    /**
     * test orders
     *
     * @return void
     */
    public function test_orders(): void
    {
        $handler = $this->handler;

        /** @var DatabaseProxy&MockInterface $proxy */
        $proxy = m::mock('Xpressengine\DynamicField\DatabaseProxy', [$handler]);
        $proxy->shouldAllowMockingProtectedMethods()->makePartial();

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')->with('typeId')->andReturn('id');
        $config->shouldReceive('get')->with('use')->andReturn(true);

        /** @var DynamicQuery&MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $type->shouldReceive('setConfig')
            ->once()
            ->with($config)
            ->ordered();

        $params = ['field_id' => 'desc'];
        $returned = m::mock(DynamicQuery::class);

        $type->shouldReceive('orders')
            ->once()
            ->with($query, $params)
            ->ordered()
            ->andReturn($returned);

        $this->configHandler->shouldReceive('gets')->andReturn([$config]);

        $this->registerHandler->shouldReceive('getType')->andReturn($type);

        $result = $proxy->orders($query, $params);

        $this->assertSame($returned, $result);
    }

    /**
     * invoked method
     *
     * @param mixed $object object
     * @param string $methodName method name
     * @param array $parameters parameters
     * @return mixed
     */
    private function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);

        return $method->invokeArgs($object, $parameters);
    }

    /**
     * get config entity
     *
     * @return ConfigEntity&MockInterface
     */
    private function getConfigEntity()
    {
        return m::mock('Xpressengine\Config\ConfigEntity');
    }
}
