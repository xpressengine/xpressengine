<?php

/**
 * Class ConfigHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\DynamicField;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\DynamicField\ConfigHandler;

/**
 * Class ConfigHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfigHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * test config handler
     */
    public function test_defaults_with_and_without_config(): void
    {
        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        /** @var ConfigManager&MockInterface $configManager */
        $configManager = m::mock('Xpressengine\Config\ConfigManager');
        $configManager->shouldReceive('get')
            ->once()
            ->andReturn(null);

        $handler = new ConfigHandler($conn, $configManager);

        $handler->getDefault();

        $configManager->shouldReceive('get')
            ->once()
            ->andReturn(
                m::mock('Xpressengine\Config\ConfigEntity'),
            );

        $handler->getDefault();
    }

    /**
     * test config add
     */
    public function test_add_field_config(): void
    {
        $values = [
            'group' => 'group',
            'id' => 'id',
            'label' => 'Custom field',
            'required' => false,
            'limit' => 0,
            'options' => [
                'first',
                'second',
            ],
        ];

        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        /** @var ConfigManager&MockInterface $configManager */
        $configManager = m::mock('Xpressengine\Config\ConfigManager');

        $conn->shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn ($callback) => $callback());

        $configManager->shouldReceive('get')
            ->with('dynamicField.group', false, 'site-a')
            ->andReturn(null);
        $configManager->shouldReceive('add')
            ->once()
            ->with('dynamicField.group', [], 'site-a');
        $configManager->shouldReceive('add')
            ->once()
            ->with(
                ConfigHandler::CONFIG_NAME.'.group.id',
                m::on(static fn ($actual) => $actual === $values),
                'site-a',
            );

        $handler = new ConfigHandler($conn, $configManager);

        $config = new ConfigEntity(['vars' => json_encode($values, JSON_THROW_ON_ERROR)]);
        $handler->add($config, 'site-a');
    }

    /**
     * test config put
     */
    public function test_put_field_config(): void
    {
        $values = [
            'group' => 'group',
            'id' => 'id',
            'label' => 'Updated field',
            'required' => false,
            'limit' => 0,
            'options' => [
                'second',
                'third',
            ],
        ];

        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        /** @var ConfigManager&MockInterface $configManager */
        $configManager = m::mock('Xpressengine\Config\ConfigManager');
        $configManager->shouldReceive('put')
            ->once()
            ->with(
                ConfigHandler::CONFIG_NAME.'.group.id',
                m::on(static fn ($actual) => $actual === $values),
                false,
                null,
                'site-a',
            );

        $handler = new ConfigHandler($conn, $configManager);

        $config = new ConfigEntity(['vars' => json_encode($values, JSON_THROW_ON_ERROR)]);
        $handler->put($config, 'site-a');
    }

    /**
     * test get config
     */
    public function test_get_field_config(): void
    {
        /** @var ConfigEntity&MockInterface $parent */
        $parent = m::mock('Xpressengine\Config\ConfigEntity');
        /** @var ConfigEntity&MockInterface $config1 */
        $config1 = m::mock('Xpressengine\Config\ConfigEntity');

        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        /** @var ConfigManager&MockInterface $configManager */
        $configManager = m::mock('Xpressengine\Config\ConfigManager');
        $configManager->shouldReceive('get')
            ->with(
                sprintf('%s.%s.%s', ConfigHandler::CONFIG_NAME, 'group', 'id'),
                false,
                'site-a',
            )
            ->andReturn($config1);
        $configManager->shouldReceive('get')
            ->with(
                sprintf('%s.%s', ConfigHandler::CONFIG_NAME, 'group'),
                false,
                'site-a',
            )
            ->andReturn($parent);
        $configManager->shouldReceive('get')
            ->with(
                sprintf('%s.%s', ConfigHandler::CONFIG_NAME, 'group_null'),
                false,
                'site-a',
            )
            ->andReturn(null);
        $configManager->shouldReceive('children')
            ->once()
            ->with($parent)
            ->andReturn([$config1]);

        $handler = new ConfigHandler($conn, $configManager);

        $this->assertSame($config1, $handler->get('group', 'id', 'site-a'));
        $this->assertSame([$config1], $handler->gets('group', 'site-a'));
        $this->assertSame([], $handler->gets('group_null', 'site-a'));
    }

    /**
     * test set parent config
     */
    public function test_set_parent(): void
    {
        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        /** @var ConfigManager&MockInterface $configManager */
        $configManager = m::mock('Xpressengine\Config\ConfigManager');
        $configManager->shouldReceive('add')
            ->once()
            ->with(ConfigHandler::CONFIG_NAME.'.group', [], 'site-a');

        $handler = new ConfigHandler($conn, $configManager);

        $handler->setParent('group', 'site-a');
    }

    /**
     * test get values
     */
    public function test_get_values(): void
    {
        /** @var VirtualConnectionInterface&MockInterface $conn */
        $conn = m::mock('Xpressengine\Database\VirtualConnectionInterface');
        $conn->shouldReceive('getTablePrefix')->andReturn('prefix');

        /** @var ConfigManager&MockInterface $configManager */
        $configManager = m::mock('Xpressengine\Config\ConfigManager');
        $configManager->shouldReceive('add');

        $handler = new ConfigHandler($conn, $configManager);

        $handler->setTablePrefix('prefix');

        /** @var ConfigEntity&MockInterface $config */
        $config = m::mock('Xpressengine\Config\ConfigEntity');
        $config->shouldReceive('get')
            ->with('group')
            ->andReturn('group');
        $config->shouldReceive('get')
            ->with('id')
            ->andReturn('id');
        $config->shouldReceive('get')
            ->with('tableMethod')
            ->andReturn(ConfigHandler::CREATE_TABLE_METHOD);

        $this->assertEquals('prefix_group_id', $handler->getTableName($config));
        $this->assertEquals(
            'prefix_revision_group_id',
            $handler->getRevisionTableName($config),
        );
        $this->assertTrue($handler->isTableMethodCreate($config));
    }
}
