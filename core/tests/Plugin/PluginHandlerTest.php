<?php

/**
 * Class PluginHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use Illuminate\View\Factory as ViewFactory;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Foundation\Application;
use Xpressengine\Plugin\AbstractPlugin;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Plugin\PluginRepository;

class PluginHandlerTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_is_activated()
    {
        $pluginId = 'plugin_sample';

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn([]);

        $handler = $this->getHandler($repo);

        $this->assertFalse($handler->isActivated($pluginId));

        $entity = $this->makeEntity(PluginHandler::STATUS_ACTIVATED);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);

        $this->assertTrue($handler->isActivated($pluginId));
    }

    /**
     * @return void
     */
    public function test_activate_plugin_fail_if_no_entity_found()
    {
        $pluginId = 'plugin_sample';

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn([]);

        $handler = $this->getHandler($repo);
        $this->expectException(\Xpressengine\Plugin\Exceptions\PluginNotFoundException::class);

        $handler->activatePlugin($pluginId);
    }

    /**
     * @return void
     */
    public function test_activate_plugin_fail_if_entity_was_activated()
    {
        $pluginId = 'plugin_sample';

        $entity = $this->makeEntity(PluginHandler::STATUS_ACTIVATED);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);
        $this->expectException(\Xpressengine\Plugin\Exceptions\PluginAlreadyActivatedException::class);

        $handler->activatePlugin($pluginId);
    }

    /**
     * @return void
     */
    public function test_activate_plugin_success()
    {
        $pluginId = 'plugin_sample';
        $entity = $this->makeEntity(
            PluginHandler::STATUS_DEACTIVATED,
            new PluginHandlerTestPlugin,
            ['version' => '1.0'],
            '0.9',
        );

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn([$pluginId => $entity]);

        $app = $this->makeApp();
        $handler = $this->getHandler(
            repo: $repo,
            app: $app,
        );
        $config = $this->setConfig($handler);
        $config->shouldReceive('getVal')->with('plugin.list', [])->once()->andReturn([
            $pluginId => [],
        ]);
        $config->shouldReceive('setVal')->withAnyArgs()->once()->andReturnNull();

        $handler->activatePlugin($pluginId);

        self::assertSame(PluginHandler::STATUS_ACTIVATED, $entity->getStatus());
        self::assertSame('1.0', $entity->getInstalledVersion());
    }

    /**
     * @return void
     */
    public function test_deactivate_plugin_fail_if_entity_was_not_activated()
    {
        $pluginId = 'plugin_sample';

        $entity = $this->makeEntity(PluginHandler::STATUS_DEACTIVATED);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);
        $this->expectException(\Xpressengine\Plugin\Exceptions\PluginAlreadyDeactivatedException::class);

        $handler->deactivatePlugin($pluginId);
    }

    /**
     * @return void
     */
    public function test_deactivate_plugin_success()
    {
        $pluginId = 'plugin_sample';

        $entity = $this->makeEntity(
            PluginHandler::STATUS_ACTIVATED,
            new PluginHandlerTestPlugin,
            ['version' => '1.0'],
            '0.9',
        );

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')->once()->andReturn([$pluginId => $entity]);

        $handler = $this->getHandler($repo);
        $config = $this->setConfig($handler);
        $config->shouldReceive('getVal')->with('plugin.list', [])->once()->andReturn([
            $pluginId => [],
        ]);
        $config->shouldReceive('setVal')->withAnyArgs()->once()->andReturnNull();

        $handler->deactivatePlugin($pluginId);

        self::assertSame(PluginHandler::STATUS_DEACTIVATED, $entity->getStatus());
    }

    /**
     * makeCollection
     *
     * @return PluginRepository&MockInterface
     */
    private function makeRepository()
    {
        return Mockery::mock('\Xpressengine\Plugin\PluginRepository');
    }

    /**
     * @return ViewFactory&MockInterface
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
     * @return PluginRegister&MockInterface
     */
    private function makeRegister()
    {
        return Mockery::mock('\Xpressengine\Plugin\PluginRegister', [
            'addByEntity' => null,
        ]);
    }

    private function makeApp(): Application
    {
        $app = new Application(__DIR__);
        $app->instance('path.plugins', __DIR__.'/plugins');

        return $app;
    }

    private function makeEntity(
        string $status = PluginHandler::STATUS_DEACTIVATED,
        ?AbstractPlugin $object = null,
        array $metaData = [],
        ?string $installedVersion = null,
    ): PluginEntity {
        $entity = new PluginEntity(
            'plugin_sample',
            __DIR__.'/plugins/plugin_sample/plugin.php',
            PluginHandlerTestPlugin::class,
            $metaData,
            $object,
        );
        $entity->setStatus($status);
        $entity->setInstalledVersion($installedVersion);

        return $entity;
    }

    /**
     * @return PluginProvider&MockInterface
     */
    private function makeProvider()
    {
        return Mockery::mock(\Xpressengine\Plugin\PluginProvider::class);
    }

    /**
     * @return ConfigManager&MockInterface
     */
    private function setConfig($handler)
    {
        /** @var ConfigManager&MockInterface $config */
        $config = Mockery::mock('\Xpressengine\Config\ConfigManager');
        $handler->setConfig($config);

        return $config;
    }

    private function getHandler($repo = null, $provider = null, $factory = null, $register = null, $app = null)
    {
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

        /** @var ConfigManager&MockInterface $collectionConfig */
        $collectionConfig = Mockery::mock('\Xpressengine\Config\ConfigManager');
        $collectionConfig->shouldReceive('getVal')->andReturn([]);
        PluginCollection::setConfig($collectionConfig);

        return new PluginHandler($repo, $provider, $factory, $register, $app);
    }
}

final class PluginHandlerTestPlugin extends AbstractPlugin
{
    public function boot()
    {
    }
}
