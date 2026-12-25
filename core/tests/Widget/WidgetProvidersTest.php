<?php

/**
 * Class WidgetProvidersTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Widget;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use Xpressengine\Foundation\Application;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;
use Xpressengine\UIObject\UIObjectFactory;
use Xpressengine\UIObject\UIObjectHandler;
use Xpressengine\Widget\Components\UIObjects\WidgetBoxUIObject;
use Xpressengine\Widget\Components\UIObjects\WidgetGeneratorUIObject;
use Xpressengine\Widget\Components\UIObjects\WidgetRenderUIObject;
use Xpressengine\Widget\Providers\WidgetComponentServiceProvider;

/**
 * Class WidgetProvidersTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetProvidersTest extends TestCase
{
    public function test_component_provider_registers_widget_ui_objects(): void
    {
        $application = new Application(dirname(__DIR__, 3));
        $pluginRegister = new PluginRegister(new RegisterContainer());

        $application->instance(PluginRegister::class, $pluginRegister);

        $widgetComponentServiceProvider = new WidgetComponentServiceProvider($application);
        $widgetComponentServiceProvider->register();

        $this->assertContains(
            WidgetGeneratorUIObject::class,
            $this->registeredComponents($widgetComponentServiceProvider),
        );
        $this->assertContains(
            WidgetBoxUIObject::class,
            $this->registeredComponents($widgetComponentServiceProvider),
        );
        $this->assertContains(
            WidgetRenderUIObject::class,
            $this->registeredComponents($widgetComponentServiceProvider),
        );

        $reflectionMethod = new ReflectionMethod(
            WidgetComponentServiceProvider::class,
            'addComponents',
        );
        $reflectionMethod->invoke($widgetComponentServiceProvider, $pluginRegister);

        $this->assertSame(
            WidgetGeneratorUIObject::class,
            $pluginRegister->get(WidgetGeneratorUIObject::getId()),
        );
        $this->assertSame(
            WidgetBoxUIObject::class,
            $pluginRegister->get(WidgetBoxUIObject::getId()),
        );
        $this->assertSame(
            WidgetRenderUIObject::class,
            $pluginRegister->get(WidgetRenderUIObject::getId()),
        );
    }

    public function test_provider_registers_widget_aliases_via_ui_object_handler(): void
    {
        $application = new Application(dirname(__DIR__, 3));
        $pluginRegister = new PluginRegister(new RegisterContainer());
        $aliasStore = new UIObjectAliasStore();
        $componentStore = new UIObjectComponentStore($pluginRegister);
        $handler = new UIObjectHandler(
            $aliasStore,
            $componentStore,
            new UIObjectFactory($aliasStore, $componentStore, $application),
        );

        $widgetComponentServiceProvider = new WidgetComponentServiceProvider($application);

        $reflectionMethod = new ReflectionMethod(
            WidgetComponentServiceProvider::class,
            'addUIObjectAliases',
        );
        $reflectionMethod->invoke($widgetComponentServiceProvider, $handler);

        foreach ([
            'widget' => WidgetGeneratorUIObject::getId(),
            'widgetGenerator' => WidgetGeneratorUIObject::getId(),
            'widgetbox' => WidgetBoxUIObject::getId(),
            'widgetRender' => WidgetRenderUIObject::getId(),
        ] as $alias => $id) {
            self::assertSame($id, $aliasStore->resolveId($alias));
        }
    }

    protected function tearDown(): void
    {
        Container::setInstance();

        parent::tearDown();
    }

    /**
     * @return array<int, class-string>
     */
    private function registeredComponents(WidgetComponentServiceProvider $widgetComponentServiceProvider): array
    {
        $reflectionProperty = new ReflectionProperty(
            $widgetComponentServiceProvider,
            'components',
        );

        /** @var array<int, class-string> $components */
        $components = $reflectionProperty->getValue($widgetComponentServiceProvider);

        return $components;
    }
}
