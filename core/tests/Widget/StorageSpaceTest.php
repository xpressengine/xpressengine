<?php

/**
 * Class StorageSpaceTest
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
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Widget\Components\Widgets\StorageSpace;

/**
 * Class StorageSpaceTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageSpaceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_render_data_matches_view_contract(): void
    {
        /** @var ConfigRepository&MockInterface $configRepository */
        $configRepository = Mockery::mock(ConfigRepository::class);

        $configRepository->shouldReceive('get')
            ->with('filesystems.disks', [])
            ->andReturn([
                'local' => [],
            ]);

        /** @var FileRepository&MockInterface $fileRepository */
        $fileRepository = Mockery::mock(FileRepository::class);

        $fileRepository->shouldReceive('bytesByMime')
            ->andReturn([
                'image/png' => 100,
                'text/plain' => 50,
            ]);

        $fileRepository->shouldReceive('countByMime')
            ->andReturn([
                'image/png' => 2,
                'text/plain' => 1,
            ]);

        $widget = new StorageSpace(
            $configRepository,
            $fileRepository,
            [
                'limit' => 5,
            ],
        );

        $method = new ReflectionMethod($widget, 'buildViewData');

        /** @var array{
         *     list: array<string, array{
         *         bytes: array<string, int|float>,
         *         count: array<string, int|float>,
         *         total: array{bytes: int|float, count: int|float}
         *     }>,
         *     total: array{bytes: int|float, count: int|float},
         *     siteTotalBytes: int|float,
         *     systemDisk: array{
         *         total: int|float,
         *         free: int|float,
         *         used: int|float,
         *         percentage: int|float
         *     }
         * } $payload
         */
        $payload = $method->invoke($widget);

        self::assertSame(150, $payload['siteTotalBytes']);
        self::assertArrayHasKey('systemDisk', $payload);
        self::assertArrayHasKey('total', $payload['systemDisk']);
        self::assertArrayHasKey('free', $payload['systemDisk']);
        self::assertArrayHasKey('used', $payload['systemDisk']);
        self::assertArrayHasKey('percentage', $payload['systemDisk']);
        self::assertSame(150, $payload['list']['local']['total']['bytes']);
        self::assertSame(3, $payload['list']['local']['total']['count']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $app = new Application(dirname(__DIR__, 3));
        Container::setInstance($app);

        $site = Mockery::mock();
        $site->shouldReceive('getCurrentSiteKey')->andReturn('default');
        $app->instance(\Xpressengine\Site\SiteHandler::class, $site);
        \Illuminate\Support\Facades\Facade::setFacadeApplication($app);
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\Facade::clearResolvedInstances();
        \Illuminate\Support\Facades\Facade::setFacadeApplication(null);

        Container::setInstance(null);

        parent::tearDown();
    }
}
