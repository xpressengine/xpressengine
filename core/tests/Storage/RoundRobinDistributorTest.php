<?php

/**
 * Class RoundRobinDistributorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Storage;

use Illuminate\Config\Repository as ConfigRepository;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Xpressengine\Storage\Distributors\RoundRobinDistributor;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Stores\FilesystemConfigStore;

/**
 * Class RoundRobinDistributorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RoundRobinDistributorTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_uses_default_disk_without_division()
    {
        [$filesystemConfigStore, $fileRepository] = $this->getMocks();

        $filesystemConfigStore = new FilesystemConfigStore(new ConfigRepository([
            'filesystems' => [
                'default' => 'local',
                'division' => [
                    'enable' => false,
                    'disks' => [
                        'local',
                        's3',
                        'rackspace',
                        'ftp',
                        'sftp',
                    ],
                ],
            ],
        ]));

        $file = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');

        $instance = new RoundRobinDistributor($filesystemConfigStore, $fileRepository);
        $disk = $instance->allot($file);

        $this->assertEquals('local', $disk);
    }

    public function test_rotates_disks_with_division()
    {
        [$filesystemConfigStore, $fileRepository] = $this->getMocks();

        $file = m::mock('Symfony\Component\HttpFoundation\File\UploadedFile');

        $lastStoredFile = new File();
        $lastStoredFile->disk = 's3';

        $fileRepository->shouldReceive('latestStoredFile')
            ->once()
            ->andReturn($lastStoredFile);

        $instance = new RoundRobinDistributor($filesystemConfigStore, $fileRepository);
        $disk = $instance->allot($file);

        $this->assertEquals('rackspace', $disk);
    }

    private function getMocks()
    {
        return [
            new FilesystemConfigStore(new ConfigRepository([
                'filesystems' => [
                    'default' => 'local',
                    'division' => [
                        'enable' => true,
                        'disks' => [
                            'local',
                            's3',
                            'rackspace',
                            'ftp',
                            'sftp',
                        ],
                    ],
                ],
            ])),
            m::mock('Xpressengine\Storage\Repositories\FileRepository'),
        ];
    }
}
