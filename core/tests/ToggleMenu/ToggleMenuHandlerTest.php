<?php

/**
 * Class ToggleMenuHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\ToggleMenu;

use Exception;
use Illuminate\Contracts\Container\Container;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu;
use Xpressengine\ToggleMenu\Enums\ToggleMenuActionType;
use Xpressengine\ToggleMenu\Exceptions\ToggleMenuException;
use Xpressengine\ToggleMenu\Exceptions\WrongInstanceException;
use Xpressengine\ToggleMenu\Stores\ToggleMenuComponentStore;
use Xpressengine\ToggleMenu\Stores\ToggleMenuConfigStore;
use Xpressengine\ToggleMenu\ToggleMenuFactory;
use Xpressengine\ToggleMenu\ToggleMenuHandler;

/**
 * Class ToggleMenuHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ToggleMenuHandlerTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_zero_instance_clears_overrides_and_inherits(): void
    {
        [
            $config,
            $components,
            $factory,
            , $manager,
        ] = $this->getMocks();

        $handler = new ToggleMenuHandler($config, $components, $factory);

        $manager->shouldReceive('put')
            ->once()
            ->with('toggleMenu@target.0', [])
            ->andReturn(new \Xpressengine\Config\ConfigEntity());

        $config->clearInstanceScopedActivation('target', '0');

        $manager->shouldReceive('getOrNew')
            ->once()
            ->with('toggleMenu@target.0')
            ->andReturn(new \Xpressengine\Config\ConfigEntity());

        self::assertTrue($handler->inheritsActivationFromParent('target', '0'));
    }

    public function test_normalizes_and_deduplicates_item_keys(): void
    {
        [
            $config,
            $components,
            $factory,
            , $manager,
        ] = $this->getMocks();

        $handler = new ToggleMenuHandler($config, $components, $factory);
        $stored = new \Xpressengine\Config\ConfigEntity();

        $manager->shouldReceive('put')
            ->once()
            ->with(
                'toggleMenu@target',
                [
                    'activate' => [
                        '2',
                        'first',
                        '0',
                    ],
                ],
            )
            ->andReturn($stored);

        self::assertSame($stored, $handler->saveActivatedItems(
            'target',
            null,
            [
                2,
                'first',
                '2',
                false,
                [],
                0,
                null,
            ],
        ));
    }

    public function test_get_items()
    {
        [
            $configStore,
            $store,
            $factory,
            $container,
            $configManager,
            $pluginRegister,
        ] = $this->getMocks();

        $instance = new ToggleMenuHandler($configStore, $store, $factory);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('activate', [])
            ->andReturn(['someTypemenu/xe@somemenu1', 'someTypemenu/xe@somemenu2']);

        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with('toggleMenu@someType.someInstance')
            ->andReturn($mockConfig);

        $pluginRegister->shouldReceive('get')
            ->once()
            ->with('someType/toggleMenu')
            ->andReturn([
                'someTypemenu/xe@somemenu1' => ItemClass::class,
                'someTypemenu/xe@somemenu2' => ItemClass::class,
            ]);

        $container->shouldReceive('make')
            ->times(2)
            ->with(ItemClass::class)
            ->andReturn(new ItemClass());

        $items = $instance->getItems('someType', 'someInstance');

        $this->assertEquals(2, count($items));
    }

    public function test_get_items_rejects_invalid_toggle_menus()
    {
        [
            $configStore,
            $store,
            $factory,
            $container,
            $configManager,
            $pluginRegister,
        ] = $this->getMocks();

        $instance = new ToggleMenuHandler($configStore, $store, $factory);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('activate', [])
            ->andReturn(['someTypemenu/xe@somemenu1', 'someTypemenu/xe@somemenu2']);

        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with('toggleMenu@someType.someInstance')
            ->andReturn($mockConfig);

        $pluginRegister->shouldReceive('get')
            ->once()
            ->with('someType/toggleMenu')
            ->andReturn([
                'someTypemenu/xe@somemenu1' => ItemClass::class,
                'someTypemenu/xe@somemenu2' => NonItemClass::class,
            ]);

        $container->shouldReceive('make')
            ->once()
            ->with(ItemClass::class)
            ->andReturn(new ItemClass());

        try {
            $instance->getItems('someType', 'someInstance');

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(WrongInstanceException::class, $e);
            $this->assertInstanceOf(ToggleMenuException::class, $e);
        }
    }

    public function test_get_deactivated()
    {
        [
            $configStore,
            $store,
            $factory,
            , $configManager,
            $pluginRegister,
        ] = $this->getMocks();

        $instance = new ToggleMenuHandler($configStore, $store, $factory);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('activate', [])
            ->andReturn(['someTypemenu/xe@somemenu1', 'someTypemenu/xe@somemenu2']);

        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with('toggleMenu@someType.someInstance')
            ->andReturn($mockConfig);

        $pluginRegister->shouldReceive('get')
            ->twice()
            ->with('someType/toggleMenu')
            ->andReturn([
                'someTypemenu/xe@somemenu1' => ItemClass::class,
                'someTypemenu/xe@somemenu2' => ItemClass::class,
                'someTypemenu/xe@somemenu3' => ItemClass::class,
            ]);

        $deactivated = $instance->getDeactivated('someType', 'someInstance');
        $keys = array_keys($deactivated);

        $this->assertEquals('someTypemenu/xe@somemenu3', current($keys));
    }

    public function test_ignores_invalid_activation_config()
    {
        [
            $configStore,
            $store,
            $factory,
            , $configManager,
            $pluginRegister,
        ] = $this->getMocks();

        $instance = new ToggleMenuHandler($configStore, $store, $factory);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('activate', [])
            ->andReturn(['someTypemenu/xe@somemenu1']);

        $configManager->shouldReceive('getOrNew')
            ->once()
            ->with('toggleMenu@someType.someInstance')
            ->andReturn($mockConfig);

        $pluginRegister->shouldReceive('get')
            ->once()
            ->with('someType/toggleMenu')
            ->andReturn([
                'someTypemenu/xe@somemenu1' => ItemClass::class,
            ]);

        $activated = $instance->getActivated('someType', 'someInstance');

        $this->assertSame(['someTypemenu/xe@somemenu1'], array_keys($activated));
    }

    /**
     * @return array{
     *     0: ToggleMenuConfigStore,
     *     1: ToggleMenuComponentStore,
     *     2: ToggleMenuFactory,
     *     3: Container&MockInterface,
     *     4: ConfigManager&MockInterface,
     *     5: PluginRegister&MockInterface
     * }
     */
    public function getMocks()
    {
        /** @var ConfigManager&MockInterface $configManager */
        $configManager = m::mock(ConfigManager::class);
        /** @var Container&MockInterface $container */
        $container = m::mock(Container::class);
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = m::mock(PluginRegister::class);
        $configStore = new ToggleMenuConfigStore($configManager);
        $componentStore = new ToggleMenuComponentStore($configStore, $pluginRegister);
        $factory = new ToggleMenuFactory($container);

        return [
            $configStore,
            $componentStore,
            $factory,
            $container,
            $configManager,
            $pluginRegister,
        ];
    }
}

/**
 * Class ItemClass
 *
 * @category    Tests
 * @package     Xpressengine\Tests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ItemClass extends AbstractToggleMenu
{
    protected static $id = 'someType/toggleMenu/xpressengine@test';

    public static function getName(): string
    {
        return 'item';
    }

    public static function getDescription(): string
    {
        return 'item description';
    }

    public function getText(): string
    {
        return 'item text';
    }

    public function getType(): string
    {
        return ToggleMenuActionType::Link->value;
    }

    public function getAction(): string
    {
        return '/item';
    }

    public function getScript(): ?string
    {
        return null;
    }
}

/**
 * Class NonItemClass
 *
 * @category    Tests
 * @package     Xpressengine\Tests\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class NonItemClass
{
}
