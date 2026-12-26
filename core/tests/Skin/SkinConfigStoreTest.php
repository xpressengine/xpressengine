<?php

/**
 * Class SkinConfigStoreTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Xpressengine\Skin\Stores\SkinConfigStore;

/**
 * Class SkinConfigStoreTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinConfigStoreTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_all_returns_skin_config_block(): void
    {
        $configRepository = $this->configRepository();

        $configRepository->shouldReceive('get')
            ->with('skin', [])
            ->once()
            ->andReturn([
                'defaultSkins' => [
                    'user/auth' => 'user/auth/skin/xpressengine@default',
                ],
                'defaultSettingsSkins' => [],
                'storage' => [
                    'disk' => 'local',
                    'path' => 'public/skin/',
                ],
            ]);

        $store = new SkinConfigStore($configRepository);

        $this->assertSame(
            [
                'defaultSkins' => [
                    'user/auth' => 'user/auth/skin/xpressengine@default',
                ],
                'defaultSettingsSkins' => [],
                'storage' => [
                    'disk' => 'local',
                    'path' => 'public/skin/',
                ],
            ],
            $store->all(),
        );
    }

    public function test_default_skins_are_read_from_skin_config(): void
    {
        $configRepository = $this->configRepository();

        $configRepository->shouldReceive('get')
            ->with('skin', [])
            ->twice()
            ->andReturn([
                'defaultSkins' => [
                    'user/auth' => 'user/auth/skin/xpressengine@default',
                    'user/profile' => 'user/profile/skin/xpressengine@default',
                ],
                'defaultSettingsSkins' => [
                    'user/settings' => 'user/settings/skin/xpressengine@default',
                ],
                'storage' => [
                    'disk' => 'local',
                    'path' => 'public/skin/',
                ],
            ]);

        $store = new SkinConfigStore($configRepository);

        $this->assertSame(
            [
                'user/auth' => 'user/auth/skin/xpressengine@default',
                'user/profile' => 'user/profile/skin/xpressengine@default',
            ],
            $store->defaultSkins(),
        );

        $this->assertSame(
            [
                'user/settings' => 'user/settings/skin/xpressengine@default',
            ],
            $store->defaultSettingsSkins(),
        );
    }

    public function test_storage_settings_are_read_from_skin_config(): void
    {
        $configRepository = $this->configRepository();

        $configRepository->shouldReceive('get')
            ->with('skin', [])
            ->twice()
            ->andReturn([
                'defaultSkins' => [],
                'defaultSettingsSkins' => [],
                'storage' => [
                    'disk' => 'local',
                    'path' => 'public/skin/',
                ],
            ]);

        $store = new SkinConfigStore($configRepository);

        $this->assertSame('public/skin/', $store->storagePath());
        $this->assertSame('local', $store->storageDisk());
    }

    private function configRepository(): ConfigRepository&Mockery\MockInterface
    {
        return Mockery::mock(ConfigRepository::class);
    }
}
