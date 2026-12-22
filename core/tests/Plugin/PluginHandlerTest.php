<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Plugin;

use Error;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Mockery;
use RuntimeException;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginRegister;

class PluginHandlerTest extends \PHPUnit\Framework\TestCase
{
    public function testConstruct()
    {
        $handler = $this->getHandler();
        $this->assertInstanceOf('\Xpressengine\Plugin\PluginHandler', $handler);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testBothNamedConstructorContractsUseTheApplicationPluginDirectory(): void
    {
        $repo = $this->makeRepository();
        $provider = $this->makeProvider();
        $factory = $this->makeViewFactory();
        $register = $this->makeRegister();
        $app = $this->makeApp();
        $app->shouldReceive('offsetGet')->with('path.plugins')->andReturn('/installed/plugins');

        $legacy = new PluginHandler(
            repo: $repo,
            provider: $provider,
            viewFactory: $factory,
            register: $register,
            app: $app,
        );

        $current = new PluginHandler(
            pluginRepository: $repo,
            pluginProvider: $provider,
            viewFactory: $factory,
            pluginRegister: $register,
            application: $app,
        );

        $this->assertSame('xpressengine-plugin/news', PluginHandler::PLUGIN_VENDOR_NAME.'/news');
        $legacy->setPluginsDir('/other');
        $this->assertSame('/installed/plugins', $legacy->getPluginsDir());
        $this->assertSame('/installed/plugins', $current->getPluginsDir());
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testLegacyExceptionHookAndNativeBootErrorsKeepTheirCauses(): void
    {
        $app = $this->makeApp();
        $app->shouldReceive('offsetGet')->with('config')->andReturn(
            [
                'app.debug' => false,
                'xe.plugin.sensitive' => false,
            ],
        );

        $handler = new class($this->makeRepository(), $this->makeProvider(), $this->makeViewFactory(), $this->makeRegister(), $app) extends PluginHandler
        {
            public $caught;

            public function bootPlugin(\Xpressengine\Plugin\PluginEntity $entity)
            {
                parent::bootPlugin($entity);
            }

            protected function handleError(\Xpressengine\Plugin\PluginEntity $entity, Exception $e)
            {
                $this->caught = $e;
                parent::handleError($entity, $e);
            }
        };

        $exception = new RuntimeException('unavailable');
        $error = new Error('plugin error');

        foreach ([
            'first' => $exception,
            'second' => $error,
        ] as $id => $cause) {
            $entity = $this->makeEntity();
            $entity->shouldReceive('getId')->andReturn($id);
            $entity->shouldReceive('getObject')->andThrow($cause);
            $entity->shouldReceive('isActivated')->andReturn(true);
            $handler->bootPlugin($entity);
            $this->assertSame($cause, $handler->getErrors()[$id]['exception']);
        }

        $this->assertSame($exception, $handler->caught);
    }

    public function testRefreshRemovesStalePluginsFromTheCurrentCollection()
    {
        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->withNoArgs()->andReturn(['removed' => $this->makeEntity()]);
        $repo->shouldReceive('load')->once()->with(true)->andReturn([]);
        $handler = $this->getHandler($repo);

        $this->assertNotNull($handler->getPlugin('removed'));
        $handler->refreshPlugins();
        $this->assertNull($handler->getPlugin('removed'));
    }

    public function testIsActivated()
    {
        $pluginId = 'plugin_sample';

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn([]);

        $handler = $this->getHandler($repo);
        $this->assertFalse($handler->isActivated($pluginId));

        $entity = $this->makeEntity();
        $entity->shouldReceive('isActivated')->once()->withNoArgs()->andReturn(true);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);
        $this->assertTrue($handler->isActivated($pluginId));
    }

    /**
     * @return void
     */
    public function testActivatePluginFailIfNoEntityFound()
    {
        $this->expectException(\Xpressengine\Plugin\Exceptions\PluginNotFoundException::class);
        $pluginId = 'plugin_sample';

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn([]);

        $handler = $this->getHandler($repo);

        $handler->activatePlugin($pluginId);
    }

    /**
     * @return void
     */
    public function testActivatePluginFailIfEntityWasActivated()
    {
        $this->expectException(\Xpressengine\Plugin\Exceptions\PluginAlreadyActivatedException::class);
        $pluginId = 'plugin_sample';

        $entity = $this->makeEntity();
        $entity->shouldReceive('getStatus')->once()->withNoArgs()->andReturn(PluginHandler::STATUS_ACTIVATED);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);

        $handler->activatePlugin($pluginId);
    }

    /**
     * @return void
     */
    public function testActivatePluginSuccess()
    {
        $pluginId = 'plugin_sample';

        $plugin = Mockery::mock('\Xpressengine\Plugin\AbstractPlugin');
        $plugin->shouldReceive('register')->withNoArgs()->andReturnNull();

        $entity = $this->makeEntity();
        $entity->shouldReceive('getStatus')->once()->withNoArgs()->andReturn(PluginHandler::STATUS_DEACTIVATED);
        $entity->shouldReceive('setStatus')->once()->withArgs(['activated'])->andReturnNull();
        $entity->shouldReceive('setInstalledVersion')->once()->with('1.0')->andReturnNull();
        $entity->shouldReceive('getObject')->withNoArgs()->andReturn($plugin);
        $entity->shouldReceive('getVersion')->withNoArgs()->andReturn('1.0');
        $entity->shouldReceive('getInstalledVersion')->withNoArgs()->andReturn('0.9');
        $entity->shouldReceive('checkInstalled')->withNoArgs()->andReturn(true);
        $entity->shouldReceive('checkUpdated')->with('0.9')->andReturn(true);
        $entity->shouldReceive('activate')->with('0.9')->andReturn(true);
        $entity->shouldReceive('getId')->withNoArgs()->andReturn($pluginId);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn([$pluginId => $entity]);

        $app = Mockery::mock('\Xpressengine\Foundation\Application');
        $app->shouldReceive('offsetGet')->with('path.plugins')->andReturn(__DIR__.'/plugins');
        $app->shouldReceive('instance')->andReturnNull();
        $handler = $this->getHandler($repo, null, null, null, $app);
        $config = $this->setConfig($handler);
        $config->shouldReceive('getVal')->with('plugin.list', [])->once()->andReturn([
            $pluginId => [],
        ]);
        $config->shouldReceive('setVal')->withAnyArgs()->once()->andReturnNull();

        $handler->activatePlugin($pluginId);
    }

    /**
     * @return void
     */
    public function testDeactivatePluginFailIfEntityWasNotActivated()
    {
        $this->expectException(\Xpressengine\Plugin\Exceptions\PluginAlreadyDeactivatedException::class);
        $pluginId = 'plugin_sample';

        $entity = $this->makeEntity();
        $entity->shouldReceive('getStatus')->once()->withNoArgs()->andReturn(PluginHandler::STATUS_DEACTIVATED);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);

        $handler->deactivatePlugin($pluginId);
    }

    /**
     * @return void
     */
    public function testDeactivatePluginSuccess()
    {
        $pluginId = 'plugin_sample';

        $plugin = Mockery::mock('\Xpressengine\Plugin\AbstractPlugin');
        $plugin->shouldReceive('deactivate')->once()->andReturnNull();

        $entity = $this->makeEntity();
        $entity->shouldReceive('getStatus')->withNoArgs()->andReturn(PluginHandler::STATUS_ACTIVATED);
        $entity->shouldReceive('setStatus')->once()->withArgs(['deactivated'])->andReturn();
        $entity->shouldReceive('getMetaData')->once()->with('require')->andReturn([]);
        $entity->shouldReceive('getObject')->once()->withNoArgs()->andReturn($plugin);
        $entity->shouldReceive('getInstalledVersion')->withNoArgs()->andReturn('0.9');

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn([$pluginId => $entity]);

        $handler = $this->getHandler($repo);
        $config = $this->setConfig($handler);
        $config->shouldReceive('getVal')->with('plugin.list', [])->once()->andReturn(
            [
                $pluginId => [],
            ],
        );
        $config->shouldReceive('setVal')->withAnyArgs()->once()->andReturnNull();

        $handler->deactivatePlugin($pluginId);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $config = Mockery::mock(\Xpressengine\Config\ConfigManager::class);
        $config->shouldReceive('getVal')->with('plugin.list', [])->andReturn([]);
        PluginCollection::setConfig($config);
    }

    protected function tearDown(): void
    {
        PluginCollection::setConfig(null);
        Mockery::close();
        parent::tearDown();
    }

    /**
     * makeCollection
     *
     * @return PluginCollection
     */
    private function makeRepository()
    {
        return Mockery::mock('\Xpressengine\Plugin\PluginRepository');
    }

    /**
     * @return Factory
     */
    private function makeViewFactory()
    {
        return Mockery::mock('\Illuminate\View\Factory', [
            'addNamespace' => null,
        ]);

    }

    /**
     * makeRegister
     *
     * @return PluginRegister
     */
    private function makeRegister()
    {
        return Mockery::mock('\Xpressengine\Plugin\PluginRegister', [
            'addByEntity' => null,
        ]);
    }

    /**
     * @return Application
     */
    private function makeApp()
    {
        return Mockery::mock('\Xpressengine\Foundation\Application', [
            'singleton' => null,
            'instance' => null,
        ]);
    }

    private function makeEntity()
    {
        return Mockery::mock('\Xpressengine\Plugin\PluginEntity');
    }

    private function makeProvider()
    {
        return Mockery::mock(\Xpressengine\Plugin\PluginProvider::class);
    }

    private function setConfig($handler)
    {
        $config = Mockery::mock('\Xpressengine\Config\ConfigManager');
        $handler->setConfig($config);

        return $config;
    }

    private function getHandler(
        $repo = null,
        $provider = null,
        $factory = null,
        $register = null,
        $app = null,
    ) {
        if ($repo === null) {
            $repo = $this->makeRepository();
        }

        if ($provider === null) {
            $provider = $this->makeProvider();
        }

        if ($factory === null) {
            $factory = $this->makeViewFactory();
        }

        if ($register === null) {
            $register = $this->makeRegister();
        }

        if ($app === null) {
            $app = $this->makeApp();
        }

        return new PluginHandler($repo, $provider, $factory, $register, $app);
    }
}
