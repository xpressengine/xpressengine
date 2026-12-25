<?php

/**
 * Class UIObjectHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\UIObject;

use Illuminate\Contracts\Events\Dispatcher;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionObject;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Events\UIObjectAliasRegistered;
use Xpressengine\UIObject\Exceptions\UIObjectNotFoundException;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;
use Xpressengine\UIObject\UIObjectFactory;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class UIObjectHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_set_alias_updates_alias_store(): void
    {
        $handler = $this->handler();

        $handler->setAlias('phone', 'uiobject|xpressengine@phone');

        $this->assertSame(
            'uiobject|xpressengine@phone',
            $this->getAliasStore($handler)->resolveId('phone'),
        );
    }

    public function test_set_alias_fires_registration_event(): void
    {
        /** @var Dispatcher&MockInterface $dispatcher */
        $dispatcher = m::mock(Dispatcher::class);
        $dispatcher->shouldReceive('dispatch')
            ->once()
            ->withArgs(
                static function (UIObjectAliasRegistered $event): bool {
                    return $event->alias === 'phone' && $event->id === 'uiobject|xpressengine@phone';
                },
            )
            ->andReturnNull();

        $handler = $this->handler(dispatcher: $dispatcher);

        $handler->setAlias('phone', 'uiobject|xpressengine@phone');

        self::addToAssertionCount(1);
    }

    public function test_get_resolves_registered_ui_object_class(): void
    {
        $handler = $this->handler();

        $this->assertSame(UIObjectStub::class, $handler->get('uiobject|xpressengine@phone'));
        $this->assertSame(UIObjectStub::class, $handler->get('xpressengine@select'));
    }

    public function test_get_all_returns_registered_ui_object_map(): void
    {
        $handler = $this->handler();

        $uiObjects = $handler->getAll();

        $this->assertCount(2, $uiObjects);
        $this->assertArrayHasKey('uiobject|xpressengine@phone', $uiObjects);
        $this->assertArrayHasKey('uiobject|xpressengine@select', $uiObjects);
    }

    public function test_create_rejects_missing_ui_object(): void
    {
        $this->expectException(UIObjectNotFoundException::class);

        $handler = $this->handler();

        $handler->create('unknown');
    }

    public function test_call_creates_ui_object_from_alias(): void
    {
        $handler = $this->handler([
            'phone' => 'uiobject|xpressengine@phone',
        ]);

        $instance = $handler->phone([]);

        $this->assertInstanceOf(UIObjectStub::class, $instance);
    }

    /**
     * @param array<string, string> $aliases
     */
    private function handler(
        array $aliases = [],
        ?Dispatcher $dispatcher = null,
    ): UIObjectHandler {
        $uiObjectAliasStore = new UIObjectAliasStore($aliases);
        $uiObjectComponentStore = new UIObjectComponentStore($this->pluginRegister());

        return new UIObjectHandler(
            $uiObjectAliasStore,
            $uiObjectComponentStore,
            new UIObjectFactory(
                $uiObjectAliasStore,
                $uiObjectComponentStore,
            ),
            $dispatcher,
        );
    }

    /**
     * @return PluginRegister&MockInterface
     */
    private function pluginRegister(): PluginRegister
    {
        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = m::mock(PluginRegister::class);

        $pluginRegister->shouldReceive('get')
            ->with('uiobject|xpressengine@phone')
            ->andReturn(UIObjectStub::class);
        $pluginRegister->shouldReceive('get')
            ->with('uiobject/xpressengine@select')
            ->andReturn(UIObjectStub::class);
        $pluginRegister->shouldReceive('get')
            ->with('uiobject')
            ->andReturn([
                'uiobject|xpressengine@phone' => UIObjectStub::class,
                'uiobject|xpressengine@select' => UIObjectStub::class,
            ]);
        $pluginRegister->shouldReceive('get')
            ->with('uiobject/unknown')
            ->andReturnNull();

        return $pluginRegister;
    }

    private function getAliasStore(UIObjectHandler $handler): UIObjectAliasStore
    {
        $reflection = new ReflectionObject($handler);
        $property = $reflection->getProperty('uiObjectAliasStore');

        /** @var UIObjectAliasStore $aliasStore */
        $aliasStore = $property->getValue($handler);

        return $aliasStore;
    }
}

/**
 * Class UIObjectStub
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UIObjectStub extends AbstractUIObject
{
}
