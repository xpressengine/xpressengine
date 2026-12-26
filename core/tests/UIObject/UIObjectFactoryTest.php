<?php

/**
 * Class UIObjectFactoryTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\UIObject;

use Illuminate\Container\Container;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use stdClass;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\UIObject\Constructs\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\InvalidUIObjectClassException;
use Xpressengine\UIObject\Exceptions\UIObjectNotFoundException;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;
use Xpressengine\UIObject\UIObjectFactory;

/**
 * Class UIObjectFactoryTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectFactoryTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_creates_object_from_component_class(): void
    {
        $factory = $this->factory();

        $instance = $factory->makeFromComponentClass(FactoryUIObjectStub::class, []);

        $this->assertInstanceOf(FactoryUIObjectStub::class, $instance);
    }

    public function test_passes_component_args_to_constructor(): void
    {
        $factory = $this->factory();

        /** @var FactoryUIObjectStub $instance */
        $instance = $factory->makeFromComponentClass(
            FactoryUIObjectStub::class,
            [
                'name' => 'xpressengine',
            ],
        );

        $this->assertSame(['name' => 'xpressengine'], $instance->getArguments());
    }

    public function test_rejects_non_ui_component_classes(): void
    {
        $this->expectException(InvalidUIObjectClassException::class);

        $factory = $this->factory();

        $factory->makeFromComponentClass(stdClass::class);
    }

    public function test_creates_object_from_alias(): void
    {
        $pluginRegister = $this->pluginRegister();
        /** @var Mockery\Expectation $registerExpectation */
        $registerExpectation = $pluginRegister->shouldReceive('get');
        $registerExpectation
            ->once()
            ->with('uiobject|xpressengine@phone')
            ->andReturn(FactoryUIObjectStub::class);

        $factory = $this->factory(
            $pluginRegister,
            [
                'phone' => 'uiobject|xpressengine@phone',
            ],
        );

        /** @var FactoryUIObjectStub $instance */
        $instance = $factory->make(
            'phone',
            [
                'name' => 'xpressengine',
            ],
        );

        $this->assertInstanceOf(FactoryUIObjectStub::class, $instance);
        $this->assertSame(['name' => 'xpressengine'], $instance->getArguments());
    }

    public function test_make_throws_when_ui_object_is_missing(): void
    {
        $this->expectException(UIObjectNotFoundException::class);

        $pluginRegister = $this->pluginRegister();
        /** @var Mockery\Expectation $registerExpectation */
        $registerExpectation = $pluginRegister->shouldReceive('get');
        $registerExpectation
            ->once()
            ->with('uiobject/unknown')
            ->andReturnNull();

        $this->factory($pluginRegister)->make('unknown');
    }

    /**
     * @param array<string, string> $aliases
     */
    private function factory(
        ?PluginRegister $pluginRegister = null,
        array $aliases = [],
    ): UIObjectFactory {
        return new UIObjectFactory(
            new UIObjectAliasStore($aliases),
            new UIObjectComponentStore($pluginRegister ?? $this->pluginRegister()),
            new Container(),
        );
    }

    private function pluginRegister(): PluginRegister&MockInterface
    {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);

        return $pluginRegister;
    }
}

/**
 * Class FactoryUIObjectStub
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FactoryUIObjectStub extends AbstractUIObject
{
    public function getArguments(): mixed
    {
        return $this->arguments;
    }
}
