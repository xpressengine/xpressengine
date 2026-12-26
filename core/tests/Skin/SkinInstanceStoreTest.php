<?php

/**
 * Class SkinInstanceStoreTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Skin;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Skin\Stores\SkinInstanceStore as Store;

/**
 * Class SkinInstanceStoreTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinInstanceStoreTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var Store
     */
    protected $store;

    public function test_get_selected_skin(): void
    {
        $key = 'module/board';

        $ret = $this->store->getSelectedSkin($key);

        $this->assertCount(2, $ret);
        $this->assertContains('desktopSkin', $ret);
        $this->assertContains('mobileSkin', $ret);

        $ret = $this->store->getSelectedSkin($key, Store::SKIN_MODE_MOBILE);

        $this->assertEquals('mobileSkin', $ret);

        $ret = $this->store->getSelectedSkin($key, Store::SKIN_MODE_DESKTOP);

        $this->assertEquals('desktopSkin', $ret);
    }

    public function test_set_selected_skin(): void
    {
        $key = 'module/board';

        $manager = $this->getConfigManager();
        $manager->shouldReceive('setVal')
            ->withArgs(
                [
                    'skins.selected.module/board.'.Store::SKIN_MODE_MOBILE,
                    'mobileSkin',
                ],
            )
            ->twice()
            ->andReturnNull();
        $manager->shouldReceive('setVal')
            ->withArgs(
                [
                    'skins.selected.module/board.'.Store::SKIN_MODE_DESKTOP,
                    'desktopSkin',
                ],
            )
            ->twice()
            ->andReturnNull();

        $this->store = new Store($manager);

        $value = [
            Store::SKIN_MODE_DESKTOP => 'desktopSkin',
            Store::SKIN_MODE_MOBILE => 'mobileSkin',
        ];

        $this->store->setSelectedSkin($key, $value);
        $this->store->setSelectedSkin(
            $key,
            Store::SKIN_MODE_DESKTOP,
            $value[Store::SKIN_MODE_DESKTOP],
        );

        $this->store->setSelectedSkin(
            $key,
            Store::SKIN_MODE_MOBILE,
            $value[Store::SKIN_MODE_MOBILE],
        );
    }

    public function test_get_configs(): void
    {
        $key = 'module/board';

        $ret = $this->store->getConfigs($key);

        $this->assertCount(2, $ret);
        $this->assertContains(['desktopSkinConfig'], $ret);
        $this->assertContains(['mobileSkinConfig'], $ret);

        $ret = $this->store->getConfigs($key, 'desktopSkin');

        $this->assertEquals(['desktopSkinConfig'], $ret);

        $ret = $this->store->getConfigs($key, 'mobileSkin');

        $this->assertEquals(['mobileSkinConfig'], $ret);
    }

    public function test_set_configs(): void
    {
        $key = 'module/board';

        $manager = $this->getConfigManager();
        $manager->shouldReceive('set')
            ->withArgs([
                'skins.configs.module/board',
                [],
            ])
            ->once()
            ->andReturnNull();
        $manager->shouldReceive('setVal')
            ->withArgs(
                [
                    'skins.configs.module/board.desktopSkin',
                    [],
                ],
            )
            ->once()
            ->andReturnNull();

        $this->store = new Store($manager);

        $this->store->setConfigs($key, []);
        $this->store->setConfigs($key, 'desktopSkin', []);
    }

    protected function setUp(): void
    {
        $this->store = new Store($this->getConfigManager());

        parent::setUp();
    }

    /**
     * getConfigManager
     *
     * @return ConfigManager&MockInterface
     */
    protected function getConfigManager()
    {
        /** @var ConfigManager&MockInterface $manager */
        $manager = Mockery::mock('Xpressengine\Config\ConfigManager');

        // for skin info
        /** @var ConfigEntity&MockInterface $skinConfig */
        $skinConfig = Mockery::mock('Xpressengine\Config\ConfigEntity');

        $skins = [
            Store::SKIN_MODE_DESKTOP => 'desktopSkin',
            Store::SKIN_MODE_MOBILE => 'mobileSkin',
        ];

        $skinConfig->shouldReceive('getPureAll')
            ->withNoArgs()
            ->andReturn($skins);

        $manager->shouldReceive('get')
            ->withArgs(['skins.selected.module/board'])
            ->andReturn($skinConfig);
        $manager->shouldReceive('getPureVal')
            ->withArgs(['skins.selected.module/board.'.Store::SKIN_MODE_DESKTOP])
            ->andReturn($skins[Store::SKIN_MODE_DESKTOP]);
        $manager->shouldReceive('getPureVal')
            ->withArgs(['skins.selected.module/board.'.Store::SKIN_MODE_MOBILE])
            ->andReturn($skins[Store::SKIN_MODE_MOBILE]);

        // for config
        /** @var ConfigEntity&MockInterface $cofigConfig */
        $cofigConfig = Mockery::mock('Xpressengine\Config\ConfigEntity');

        $configs = [
            'desktopSkin' => [
                'desktopSkinConfig',
            ],
            'mobileSkin' => [
                'mobileSkinConfig',
            ],
        ];

        $cofigConfig->shouldReceive('getPureAll')
            ->withNoArgs()
            ->andReturn($configs);

        $manager->shouldReceive('get')
            ->withArgs(['skins.configs.module/board'])
            ->andReturn($cofigConfig);
        $manager->shouldReceive('getPureVal')
            ->withArgs([
                'skins.configs.module/board.desktopSkin',
                [],
            ])
            ->andReturn($configs['desktopSkin']);
        $manager->shouldReceive('getPureVal')
            ->withArgs([
                'skins.configs.module/board.mobileSkin',
                [],
            ])
            ->andReturn($configs['mobileSkin']);

        return $manager;
    }
}
