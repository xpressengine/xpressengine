<?php

/**
 * Class SettingTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Seo;

use Illuminate\Database\Eloquent\Collection;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Seo\SeoSetting;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;

/**
 * Class SettingTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_exists_caches_resolved_configuration(): void
    {
        [
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
        ] = $this->getMocks();

        $instance = new SeoSetting(
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
            new Keygen(),
        );

        $configManager->shouldReceive('get')
            ->once()
            ->with('seo')
            ->andReturnNull();

        self::assertFalse($instance->exists());

        /** @var ConfigEntity&MockInterface $configEntity */
        $configEntity = m::mock('Xpressengine\Config\ConfigEntity');

        $configManager->shouldReceive('get')
            ->once()
            ->with('seo')
            ->andReturn($configEntity);

        self::assertTrue($instance->exists());
        self::assertTrue($instance->exists());
    }

    public function test_missing_setting_returns_default(): void
    {
        [
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
        ] = $this->getMocks();

        $instance = new SeoSetting(
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
            new Keygen(),
        );

        $configManager->shouldReceive('get')
            ->once()
            ->with('seo')
            ->andReturnNull();

        self::assertSame('fallback', $instance->get('title', 'fallback'));
    }

    public function test_set_adds_uuid_when_missing(): void
    {
        [
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
        ] = $this->getMocks();

        $instance = new SeoSetting(
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
            new Keygen(),
        );

        /** @var ConfigEntity&MockInterface $configEntity */
        $configEntity = m::mock('Xpressengine\Config\ConfigEntity');
        $configEntity->shouldReceive('get')
            ->once()
            ->with('uuid')
            ->andReturnNull();
        $configEntity->shouldReceive('set')
            ->once()
            ->with('uuid', m::pattern('/^[a-f0-9-]{36}$/'));

        $configManager->shouldReceive('set')
            ->once()
            ->with(
                'seo',
                [
                    'foo' => 'bar',
                ],
            )
            ->andReturn($configEntity);
        $configManager->shouldReceive('modify')
            ->once()
            ->with($configEntity);

        $instance->set([
            'foo' => 'bar',
        ]);

        $this->addToAssertionCount(1);
    }

    public function test_get_all_returns_stored_configuration(): void
    {
        [
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
        ] = $this->getMocks();

        $instance = new SeoSetting(
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
            new Keygen(),
        );

        /** @var ConfigEntity&MockInterface $configEntity */
        $configEntity = m::mock('Xpressengine\Config\ConfigEntity');

        $configManager->shouldReceive('get')
            ->once()
            ->with('seo')
            ->andReturn($configEntity);

        $configEntity->shouldReceive('all')
            ->once()
            ->andReturn([
                'mainTitle' => 'title',
            ]);

        self::assertSame(
            [
                'mainTitle' => 'title',
            ],
            $instance->getAll(),
        );
    }

    public function test_site_image_uses_first_stored_file(): void
    {
        [
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
        ] = $this->getMocks();

        $instance = new SeoSetting(
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
            new Keygen(),
        );

        /** @var File&MockInterface $file */
        $file = m::mock('Xpressengine\Storage\Models\File');
        /** @var Image&MockInterface $image */
        $image = m::mock('Xpressengine\Media\Models\Image');

        /** @var ConfigEntity&MockInterface $configEntity */
        $configEntity = m::mock('Xpressengine\Config\ConfigEntity');

        $configManager->shouldReceive('get')
            ->once()
            ->with('seo')
            ->andReturn($configEntity);

        $configEntity->shouldReceive('get')
            ->once()
            ->with('uuid')
            ->andReturn('seo-uuid');

        $fileRepository->shouldReceive('fetchByFileable')
            ->once()
            ->with('seo-uuid')
            ->andReturn(new Collection([$file]));

        $mediaManager->shouldReceive('make')
            ->once()
            ->with($file)
            ->andReturn($image);

        self::assertSame($image, $instance->getSiteImage());
    }

    public function test_set_site_image_rebinds_stored_image(): void
    {
        [
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
        ] = $this->getMocks();

        $instance = new SeoSetting(
            $configManager,
            $storage,
            $fileRepository,
            $mediaManager,
            new Keygen(),
        );

        /** @var Image&MockInterface $image */
        $image = m::mock('Xpressengine\Media\Models\Image');

        /** @var ConfigEntity&MockInterface $configEntity */
        $configEntity = m::mock('Xpressengine\Config\ConfigEntity');

        $configManager->shouldReceive('get')
            ->once()
            ->with('seo')
            ->andReturn($configEntity);

        $configEntity->shouldReceive('get')
            ->once()
            ->with('uuid')
            ->andReturn('seo-uuid');

        $storage->shouldReceive('unBindAll')
            ->once()
            ->with('seo-uuid', true);
        $storage->shouldReceive('bind')
            ->once()
            ->with('seo-uuid', $image);

        $instance->setSiteImage($image);

        $this->addToAssertionCount(1);
    }

    /**
     * @return array{
     *     0: m\MockInterface,
     *     1: m\MockInterface,
     *     2: m\MockInterface,
     *     3: m\MockInterface
     * }
     */
    /**
     * @return array{
     *     0: ConfigManager&MockInterface,
     *     1: Storage&MockInterface,
     *     2: FileRepository&MockInterface,
     *     3: MediaManager&MockInterface
     * }
     */
    private function getMocks(): array
    {
        return [
            m::mock('Xpressengine\Config\ConfigManager'),
            m::mock('Xpressengine\Storage\Storage'),
            m::mock('Xpressengine\Storage\Repositories\FileRepository'),
            m::mock('Xpressengine\Media\MediaManager'),
        ];
    }
}
