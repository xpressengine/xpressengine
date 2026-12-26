<?php

namespace Xpressengine\Tests\Plugin;

use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\AbstractComponent;
use Xpressengine\Plugin\ComponentTrait;

final class ComponentTraitTest extends TestCase
{
    public function testSiblingComponentsKeepIndependentRegistrationData(): void
    {
        $first = new class extends AbstractComponent
        {
        };
        $second = new class extends AbstractComponent
        {
        };

        $first::setId('module/demo@first');
        $first::setComponentInfo(['title' => 'First', 'options' => ['visible' => true]]);
        $second::setId('module/demo@second');
        $second::setComponentInfo('title', 'Second');
        $first::setComponentInfo('title', 'Updated');

        self::assertSame('module/demo@first', $first::getId());
        self::assertSame('module/demo@second', $second::getId());
        self::assertSame('Updated', $first::getComponentInfo('title'));
        self::assertTrue($first::getComponentInfo('options.visible'));
        self::assertSame(['title' => 'Second'], $second::getComponentInfo());
    }

    public function testDeclaredPluginPropertiesRemainTheSourceOfRegistrationData(): void
    {
        $component = new class extends AbstractComponent
        {
            /** @var string */
            protected static $id = 'module/demo@default';

            /** @var array<string, mixed> */
            public static $componentInfo = ['title' => 'Default'];
        };

        self::assertSame('module/demo@default', $component::getId());
        $component::setId('module/demo@registered');
        $component::setComponentInfo('description', null);
        self::assertSame('module/demo@registered', $component::getId());
        self::assertSame(['title' => 'Default', 'description' => null], $component::$componentInfo);
    }

    public function testDirectTraitConsumerHasNoIdBeforeRegistration(): void
    {
        $component = new class
        {
            use ComponentTrait;
        };

        self::assertNull($component::getId());
        $component::setId('module/demo@direct');
        self::assertSame('module/demo@direct', $component::getId());
    }
}
