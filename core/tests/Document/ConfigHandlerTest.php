<?php

/**
 * Class ConfigHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Document;

use App\Facades\XeSite;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as M;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Document\ConfigHandler;
use Xpressengine\Document\Exceptions\ConfigNotFoundException;

/**
 * Class ConfigHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ConfigHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * test get config
     */
    public function test_get_config(): void
    {
        $parentConfig = M::mock('Xpressengine\Config\ConfigEntity');

        /** @var ConfigEntity&MockInterface $instanceConfig1 */
        $instanceConfig1 = M::mock('Xpressengine\Config\ConfigEntity');

        $instanceConfig2 = M::mock('Xpressengine\Config\ConfigEntity');

        /** @var ConfigManager&MockInterface $configManager */
        $configManager = M::mock('Xpressengine\Config\ConfigManager');
        $configManager->shouldReceive('get')
            ->with(
                ConfigHandler::CONFIG_NAME,
                false,
                'site-a',
            )
            ->andReturn(
                $parentConfig,
            );
        $configManager->shouldReceive('get')
            ->with(
                sprintf('%s.instance1', ConfigHandler::CONFIG_NAME),
                false,
                'site-a',
            )
            ->andReturn($instanceConfig1);

        $configManager->shouldReceive('children')
            ->once()
            ->with($parentConfig)
            ->andReturn([
                $instanceConfig1,
                $instanceConfig2,
            ]);

        $configHandler = new ConfigHandler($configManager);

        $this->assertSame($configManager, $configHandler->getConfigManager());

        $config = $configHandler->getDefault();

        $this->assertSame('', $config->instanceId);
        $this->assertSame('', $config->group);
        $this->assertFalse($config->division);
        $this->assertFalse($config->revision);

        $this->assertSame([$instanceConfig1, $instanceConfig2], $configHandler->gets());
        $this->assertSame($parentConfig, $configHandler->get());
        $this->assertSame($instanceConfig1, $configHandler->get('instance1'));
    }

    /**
     * test add config
     */
    public function test_add_config(): void
    {
        $values = [
            'instanceId' => 'instance1',
            'instanceName' => 'instance1Name',
            'param1' => 'param1',
            'revision' => false,
            'limit' => 0,
        ];

        $config = new ConfigEntity(['vars' => json_encode($values, JSON_THROW_ON_ERROR)]);

        $saved = new ConfigEntity([
            'name' => 'document.instance1',
            'site_key' => 'site-a',
        ]);

        /** @var ConfigManager&MockInterface $configManager */
        $configManager = M::mock(ConfigManager::class);
        $configManager->shouldReceive('add')
            ->once()
            ->with(
                ConfigHandler::CONFIG_NAME.'.instance1',
                M::on(static fn ($actual) => $actual === $values),
            )
            ->andReturn($saved);
        $configManager->shouldReceive('put')
            ->once()
            ->with(
                ConfigHandler::CONFIG_NAME.'.instance1',
                M::on(static fn ($actual) => $actual === $values),
            );
        $configManager->shouldReceive('remove')
            ->once()
            ->with($config);
        $configManager->shouldReceive('get')
            ->once()
            ->with(ConfigHandler::CONFIG_NAME.'.instance1', false, 'site-a')
            ->andReturn($config);

        $configHandler = new ConfigHandler($configManager);

        $made = $configHandler->make('instance1', ['param1' => 'param1']);

        $this->assertSame('instance1', $made->get('instanceId'));
        $this->assertSame('documents_instance1', $made->get('group'));
        $this->assertSame('param1', $made->get('param1'));

        $this->assertSame($config, $configHandler->add($config));
        $this->assertSame('document.instance1', $config->name);
        $this->assertSame('site-a', $config->site_key);
        $this->assertSame($config, $configHandler->put($config));

        $configHandler->remove($config);
    }

    /**
     * test put exception
     */
    public function test_put_rejects_missing_config(): void
    {
        $this->expectException(ConfigNotFoundException::class);

        /** @var ConfigEntity&MockInterface $instanceConfig1 */
        $instanceConfig1 = M::mock('Xpressengine\Config\ConfigEntity');
        $instanceConfig1->shouldReceive('get')
            ->with('instanceId')
            ->andReturn('instance1');

        /** @var ConfigManager&MockInterface $configManager */
        $configManager = M::mock('Xpressengine\Config\ConfigManager');
        $configManager->shouldReceive('get')
            ->once()
            ->with(ConfigHandler::CONFIG_NAME.'.instance1', false, 'site-a')
            ->andReturn(null);

        $configHandler = new ConfigHandler($configManager);

        $configHandler->put($instanceConfig1);
    }

    /**
     * test put exception
     */
    public function test_put_rejects_new_id_without_config(): void
    {
        $this->expectException(ConfigNotFoundException::class);

        /** @var ConfigEntity&MockInterface $instanceConfig1 */
        $instanceConfig1 = M::mock('Xpressengine\Config\ConfigEntity');
        $instanceConfig1->shouldReceive('get')
            ->with('instanceId')
            ->andReturn('instance1');
        $instanceConfig1->shouldReceive('diff')
            ->andReturn(['instance1' => 'changed']);

        /** @var ConfigManager&MockInterface $configManager */
        $configManager = M::mock('Xpressengine\Config\ConfigManager');
        $configManager->shouldReceive('get')
            ->once()
            ->with(ConfigHandler::CONFIG_NAME.'.instance1', false, 'site-a')
            ->andReturn(null);

        $configHandler = new ConfigHandler($configManager);

        $configHandler->put($instanceConfig1);
    }

    protected function setUp(): void
    {
        M::mock('alias:'.XeSite::class)
            ->shouldReceive('getCurrentSiteKey')
            ->andReturn('site-a');
    }
}
