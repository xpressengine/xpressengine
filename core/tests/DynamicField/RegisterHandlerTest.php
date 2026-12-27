<?php

/**
 * Class RegisterHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\DynamicField;

use Illuminate\Events\Dispatcher;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\DynamicField\AbstractSkin;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\DynamicField\RegisterHandler;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class RegisterHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegisterHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var PluginRegister&MockInterface
     */
    protected $pluginRegister;

    /**
     * @var Dispatcher&MockInterface
     */
    protected $dispatcher;

    /**
     * set up
     */
    public function setUp(): void
    {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = m::mock('Xpressengine\Plugin\PluginRegister');
        $this->pluginRegister = $pluginRegister;

        /** @var Dispatcher&MockInterface $dispatcher */
        $dispatcher = m::mock('Illuminate\Events\Dispatcher');
        $this->dispatcher = $dispatcher;
    }

    /**
     * test get type
     */
    public function test_get_type(): void
    {
        $pluginRegister = $this->pluginRegister;
        $dispatcher = $this->dispatcher;

        /** @var RegisterHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\RegisterHandler',
            [
                $pluginRegister,
                $dispatcher,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        $id = 'id';
        /** @var DynamicFieldHandler&MockInterface $dfHandler */
        $dfHandler = m::mock('Xpressengine\DynamicField\DynamicFieldHandler');

        /** @var AbstractType&MockInterface $class */
        $class = m::mock('Xpressengine\DynamicField\AbstractType');
        $class->shouldReceive('__construct');
        $class->shouldReceive('setColumns');
        $class->shouldReceive('setRules');
        $class->shouldReceive('setSettingsRules');

        $handler->shouldReceive('get')->andReturn($class);

        $result = $handler->getType($dfHandler, $id);

        $this->assertInstanceOf('Xpressengine\DynamicField\AbstractType', $result);
    }

    /**
     * test get skin
     */
    public function test_get_skin(): void
    {
        $pluginRegister = $this->pluginRegister;
        $dispatcher = $this->dispatcher;

        /** @var RegisterHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\RegisterHandler',
            [
                $pluginRegister,
                $dispatcher,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        $id = 'id';
        /** @var DynamicFieldHandler&MockInterface $dfHandler */
        $dfHandler = m::mock('Xpressengine\DynamicField\DynamicFieldHandler');

        /** @var AbstractSkin&MockInterface $class */
        $class = m::mock('Xpressengine\DynamicField\AbstractSkin');
        $class->shouldReceive('__construct');
        $class->shouldReceive('setSettingsRules');

        $handler->shouldReceive('get')->andReturn($class);

        $result = $handler->getSkin($dfHandler, $id);

        $this->assertInstanceOf('Xpressengine\DynamicField\AbstractSkin', $result);
    }

    /**
     * test get types
     */
    public function test_get_types(): void
    {
        $pluginRegister = $this->pluginRegister;
        $dispatcher = $this->dispatcher;

        /** @var RegisterHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\RegisterHandler',
            [
                $pluginRegister,
                $dispatcher,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        /** @var DynamicFieldHandler&MockInterface $dfHandler */
        $dfHandler = m::mock('Xpressengine\DynamicField\DynamicFieldHandler');

        /** @var AbstractType&MockInterface $type */
        $type = m::mock(AbstractType::class);
        $type->shouldReceive('__construct');

        $types = [
            $type,
        ];

        $pluginRegister->shouldReceive('get')->andReturn($types);

        $type->shouldReceive('getId')->andReturn('id');

        $handler->shouldReceive('getType')
            ->with($dfHandler, 'id')
            ->andReturn($type);

        $result = $handler->getTypes($dfHandler);

        $this->assertInstanceOf(AbstractType::class, $result[0]);
    }

    /**
     * test get skins
     */
    public function test_get_skins(): void
    {
        $pluginRegister = $this->pluginRegister;
        $dispatcher = $this->dispatcher;

        /** @var RegisterHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\RegisterHandler',
            [
                $pluginRegister,
                $dispatcher,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        /** @var DynamicFieldHandler&MockInterface $dfHandler */
        $dfHandler = m::mock('Xpressengine\DynamicField\DynamicFieldHandler');

        /** @var AbstractSkin&MockInterface $skin */
        $skin = m::mock(AbstractSkin::class);
        $skin->shouldReceive('__construct');

        $types = [
            'type' => 'notuse',
        ];

        $skins = [
            $skin,
        ];

        $pluginRegister->shouldReceive('get')
            ->with(RegisterHandler::FIELD_TYPE)
            ->andReturn($types);

        $pluginRegister->shouldReceive('get')
            ->with(
                'type'.PluginRegister::KEY_DELIMITER.RegisterHandler::FIELD_SKIN,
            )
            ->andReturn($skins);

        $skin->shouldReceive('getId')->andReturn('id');

        $handler->shouldReceive('getType')
            ->with($dfHandler, 'id')
            ->andReturn($skin);

        $result = $handler->getSkins($dfHandler);

        $this->assertInstanceOf(AbstractSkin::class, $result[0]);
    }

    /**
     * test get skins by type
     */
    public function test_get_skins_by_type(): void
    {
        $pluginRegister = $this->pluginRegister;
        $dispatcher = $this->dispatcher;

        /** @var RegisterHandler&MockInterface $handler */
        $handler = m::mock(
            'Xpressengine\DynamicField\RegisterHandler',
            [
                $pluginRegister,
                $dispatcher,
            ],
        );

        $handler->shouldAllowMockingProtectedMethods()->makePartial();

        /** @var DynamicFieldHandler&MockInterface $dfHandler */
        $dfHandler = m::mock('Xpressengine\DynamicField\DynamicFieldHandler');

        $id = 'id';
        $skinId = 'skin_id';

        /** @var AbstractSkin&MockInterface $skin */
        $skin = m::mock(AbstractSkin::class);
        $skin->shouldReceive('__construct');
        $skin->shouldReceive('getId')->andReturn($skinId);

        $skins = [
            $skin,
        ];

        $pluginRegister->shouldReceive('get')
            ->with(
                $id.PluginRegister::KEY_DELIMITER.RegisterHandler::FIELD_SKIN,
            )
            ->andReturn($skins);

        $handler->shouldReceive('getSkin')
            ->with($dfHandler, $skinId)
            ->andReturn($skin);

        $result = $handler->getSkinsByType($dfHandler, $id);

        $this->assertInstanceOf(AbstractSkin::class, $result[0]);
    }
}
