<?php

/**
 * Class DynamicFieldHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\DynamicField;

use Illuminate\View\Factory;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\DynamicField\AbstractSkin;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\ColumnEntity;
use Xpressengine\DynamicField\ConfigHandler;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\Exceptions\AlreadyExistException;
use Xpressengine\DynamicField\Exceptions\InvalidConfigException;
use Xpressengine\DynamicField\RegisterHandler;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class DynamicFieldHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DynamicFieldHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var VirtualConnectionInterface&MockInterface
     */
    protected $conn;

    /**
     * @var ConfigHandler&MockInterface
     */
    protected $configHandler;

    /**
     * @var RegisterHandler&MockInterface
     */
    protected $registerHandler;

    /**
     * @var Factory&MockInterface
     */
    protected $view;

    /**
     * @var PluginRegister
     */
    protected $register;

    /**
     * set up
     */
    public function setUp(): void
    {
        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        /** @var ConfigHandler&MockInterface $configHandler */
        $configHandler = m::mock('Xpressengine\DynamicField\ConfigHandler');
        /** @var RegisterHandler&MockInterface $registerHandler */
        $registerHandler = m::mock('Xpressengine\DynamicField\RegisterHandler');
        /** @var Factory&MockInterface $view */
        $view = m::mock('Illuminate\View\Factory');
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = m::mock('Xpressengine\Plugin\PluginRegister');

        $this->conn = $conn;
        $this->configHandler = $configHandler;
        $this->registerHandler = $registerHandler;
        $this->view = $view;
        $this->register = $pluginRegister;
    }

    /**
     * test get property
     */
    public function test_get_property(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        $handler = new DynamicFieldHandler(
            $conn,
            $configHandler,
            $registerHandler,
            $view,
            $register,
        );

        $this->assertSame($configHandler, $handler->getConfigHandler());
        $this->assertSame($registerHandler, $handler->getRegisterHandler());
        $this->assertSame($conn, $handler->connection());
        $this->assertSame($view, $handler->getViewFactory());
    }

    /**
     * test set connection
     */
    public function test_set_connection(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        $handler = new DynamicFieldHandler(
            $conn,
            $configHandler,
            $registerHandler,
            $view,
            $register,
        );

        /** @var VirtualConnectionInterface&MockInterface $newConn */
        $newConn = m::mock(
            'NewConnector',
            'Xpressengine\Database\VirtualConnectionInterface',
        );

        $handler->setConnection($newConn);

        $this->assertSame($newConn, $handler->connection());
    }

    /**
     * test create
     */
    public function test_create_dynamic_field(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        $handler = new DynamicFieldHandler(
            $conn,
            $configHandler,
            $registerHandler,
            $view,
            $register,
        );

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('fieldId');
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn('type');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group-name');
        $config->shouldReceive('set');

        $configHandler->shouldReceive('get')->andReturn(null);

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $type->shouldReceive('setConfig');
        $type->shouldReceive('checkExistTypeTables')->andReturn(false);
        $type->shouldReceive('createTypeTable')
            ->once()
            ->globally()
            ->ordered();

        $configHandler->shouldReceive('add')
            ->once()
            ->with($config)
            ->globally()
            ->ordered();

        $registerHandler->shouldReceive('getType')->andReturn($type);

        $handler->create($config);
    }

    /**
     * test create invalid config
     */
    public function test_create_rejects_invalid_config(): void
    {
        $this->expectException(InvalidConfigException::class);

        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        $handler = new DynamicFieldHandler(
            $conn,
            $configHandler,
            $registerHandler,
            $view,
            $register,
        );

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn(null);
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn('type');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group-name');

        $handler->create($config);
    }

    /**
     * test create invalid config
     */
    public function test_create_rejects_existing_field(): void
    {
        $this->expectException(AlreadyExistException::class);

        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        $handler = new DynamicFieldHandler(
            $conn,
            $configHandler,
            $registerHandler,
            $view,
            $register,
        );

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn('type');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group-name');

        $configHandler->shouldReceive('get')->andReturn(1);

        $handler->create($config);
    }

    /**
     * test gets
     */
    public function test_get_dynamic_fields(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        /** @var DynamicFieldHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\DynamicFieldHandler',
            [
                $conn,
                $configHandler,
                $registerHandler,
                $view,
                $register,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        $group = 'group';

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $handler->shouldReceive('getByConfig')->andReturn($type);

        $config1 = $this->getConfigEntity();
        $config1->shouldReceive('get')
            ->with('id')
            ->andReturn('id');

        $configs = [
            $config1,
        ];

        $configHandler->shouldReceive('gets')->andReturn($configs);

        $result = $handler->gets($group);

        $this->assertEquals([$config1->get('id') => $type], $result);

        foreach ($result as $instance) {
            $this->assertInstanceOf('Xpressengine\DynamicField\AbstractType', $instance);
        }
    }

    /**
     * test get
     */
    public function test_get_dynamic_field(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        /** @var DynamicFieldHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\DynamicFieldHandler',
            [
                $conn,
                $configHandler,
                $registerHandler,
                $view,
                $register,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        $group = 'group';
        $id = 'id';

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $handler->shouldReceive('getByConfig')->andReturn($type);

        $configHandler->shouldReceive('get')
            ->once()
            ->andReturn(null);

        $result = $handler->get($group, $id);

        $this->assertNull($result);

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('id');

        $configHandler->shouldReceive('get')
            ->once()
            ->andReturn($config);

        $result = $handler->get($group, $id);

        $this->assertInstanceOf('Xpressengine\DynamicField\AbstractType', $result);
    }

    /**
     * test has
     */
    public function test_has_dynamic_field(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        /** @var DynamicFieldHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\DynamicFieldHandler',
            [
                $conn,
                $configHandler,
                $registerHandler,
                $view,
                $register,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        $group = 'group';
        $id = 'id';

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $handler->shouldReceive('getByConfig')->andReturn($type);

        $configHandler->shouldReceive('get')
            ->once()
            ->andReturn(null);

        $result = $handler->has($group, $id);

        $this->assertFalse($result);

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('id');

        $configHandler->shouldReceive('get')
            ->once()
            ->andReturn($config);

        $result = $handler->has($group, $id);

        $this->assertTrue($result);
    }

    /**
     * test get by config
     */
    public function test_get_by_config(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        $handler = new DynamicFieldHandler(
            $conn,
            $configHandler,
            $registerHandler,
            $view,
            $register,
        );

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn('type');
        $config->shouldReceive('get')
            ->with('skinId')
            ->andReturn('skin');

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $type->shouldReceive('setConfig');
        $type->shouldReceive('setSkin');

        /** @var AbstractSkin&MockInterface $skin */
        $skin = m::mock('Skin', 'Xpressengine\DynamicField\AbstractSkin');
        $skin->shouldReceive('setConfig');

        $registerHandler->shouldReceive('getType')->andReturn($type);
        $registerHandler->shouldReceive('getSkin')->andReturn($skin);

        $result = $handler->getByConfig($config);

        $this->assertInstanceOf('Xpressengine\DynamicField\AbstractType', $result);
    }

    /**
     * test get type
     */
    public function test_get_type(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        $handler = new DynamicFieldHandler(
            $conn,
            $configHandler,
            $registerHandler,
            $view,
            $register,
        );

        $group = 'group';
        $id = 'id';

        $configHandler->shouldReceive('get')
            ->once()
            ->andReturn(null);

        $result = $handler->getType($group, $id);

        $this->assertNull($result);

        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn('type');

        $configHandler->shouldReceive('get')
            ->once()
            ->andReturn($config);

        /** @var AbstractType&MockInterface $type */
        $type = m::mock('Type', 'Xpressengine\DynamicField\AbstractType');
        $type->shouldReceive('setConfig');

        $registerHandler->shouldReceive('getType')->andReturn($type);

        $result = $handler->getType($group, $id);

        $this->assertInstanceOf('Xpressengine\DynamicField\AbstractType', $result);
    }

    /**
     * test get rules
     */
    public function test_get_rules(): void
    {
        $conn = $this->conn;
        $configHandler = $this->configHandler;
        $registerHandler = $this->registerHandler;
        $view = $this->view;
        $register = $this->register;

        /** @var DynamicFieldHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\DynamicFieldHandler',
            [
                $conn,
                $configHandler,
                $registerHandler,
                $view,
                $register,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        $id = 'id';
        $config = $this->getConfigEntity();
        $config->shouldReceive('get')
            ->with('required')
            ->andReturn(false);
        $config->shouldReceive('get')
            ->with('typeId')
            ->andReturn(TestType2::getId());
        $config->shouldReceive('get')
            ->with('skinId')
            ->andReturn(TestSkin2::getId());
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn($id);

        $type2 = new TestType2($handler);
        $skin2 = new TestSkin2($handler);

        $registerHandler->shouldReceive('getType')->andReturn($type2);
        $registerHandler->shouldReceive('getSkin')->andReturn($skin2);

        $result = $handler->getRules($config);

        $this->assertEquals('required', $result[$id.'_f1']);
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

/**
 * Class TestType2
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TestType2 extends AbstractType
{
    protected static $id = 'typeId';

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
     * @return ColumnEntity[]
     */
    public function getColumns()
    {
        /** @var ColumnEntity&MockInterface $column */
        $column = m::mock('Xpressengine\DynamicField\ColumnEntity');
        $column->shouldReceive('add');
        $column->shouldReceive('get')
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
        return [
            'f1' => 'required',
        ];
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
 * Class TestSkin2
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TestSkin2 extends AbstractSkin
{
    protected static $id = 'skinId';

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
