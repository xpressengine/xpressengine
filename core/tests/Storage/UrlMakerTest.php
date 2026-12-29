<?php

/**
 * Class UrlMakerTest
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
use Illuminate\Contracts\Routing\UrlGenerator;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Storage\Support\UrlMaker;

/**
 * Class UrlMakerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UrlMakerTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_builds_the_file_url()
    {
        [$urlGenerator, $filesystemConfigStore] = $this->getMocks();

        $instance = new UrlMaker($urlGenerator, $filesystemConfigStore);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock('Xpressengine\Storage\Models\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->once()
            ->with('disk')
            ->andReturn('local2');
        $mockFile->shouldReceive('getKey')
            ->once()
            ->andReturn(1);

        $urlGenerator->shouldReceive('route')
            ->once()
            ->with('file.path', ['id' => 1])
            ->andReturn('/url/path');

        $closure = function ($file, &$url) {
            $url .= '/1';
        };

        $url = $instance->url($mockFile, $closure);

        $this->assertEquals('/url/path/1', $url);
    }

    public function test_private_disk_cannot_be_published_by_configuration(): void
    {
        $config = new FilesystemConfigStore(new ConfigRepository([
            'filesystems' => ['disks' => ['private' => ['visibility' => 'public', 'url' => '/media']]],
        ]));
        self::assertFalse($config->isPublicPath('private', 'public/posts/note.txt'));
    }

    public function test_private_route_overrides_disk_url(): void
    {
        [$urls, $config] = $this->getMocks();

        $file = m::mock(File::class);
        $file->shouldReceive('hasMacro')->andReturn(false);
        $file->shouldReceive('getAttribute')
            ->with('disk')
            ->andReturn('local');
        $file->shouldReceive('getPathname')
            ->andReturn('private/report.pdf');
        $file->shouldReceive('getKey')->andReturn('report');

        $urls->shouldReceive('route')
            ->with('file.path', ['id' => 'report'])
            ->andReturn('/file/report');

        self::assertSame('/file/report', (new UrlMaker($urls, $config))->url($file));
    }

    public function test_builds_route_from_file_key()
    {
        [$urlGenerator, $filesystemConfigStore] = $this->getMocks();

        $instance = new UrlMaker($urlGenerator, $filesystemConfigStore);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock('Xpressengine\Storage\Models\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getKey')
            ->once()
            ->andReturn(1);

        $urlGenerator->shouldReceive('route')
            ->once()
            ->with(m::on(function () {
                return true;
            }), ['id' => 1])
            ->andReturn('/file/1');

        $url = $instance->route($mockFile);

        $this->assertEquals('/file/1', $url);
    }

    public function test_get_url()
    {
        [$urlGenerator, $filesystemConfigStore] = $this->getMocks();

        $instance = new UrlMaker($urlGenerator, $filesystemConfigStore);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock('Xpressengine\Storage\Models\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->once()
            ->with('disk')
            ->andReturn('local');
        $mockFile->shouldReceive('getPathname')
            ->once()
            ->andReturn('/public/file/path/name');

        $urlGenerator->shouldReceive('asset')
            ->once()
            ->with('/storage/app/public/file/path/name')
            ->andReturn('http://domain.com/storage/app/public/file/path/name');

        $url = $instance->url($mockFile);

        $this->assertEquals('http://domain.com/storage/app/public/file/path/name', $url);

        /** @var File&MockInterface $mockFile */
        $mockFile = m::mock('Xpressengine\Storage\Models\File');
        $mockFile->shouldReceive('hasMacro')->andReturn(false);
        $mockFile->shouldReceive('getAttribute')
            ->once()
            ->with('disk')
            ->andReturn('local2');
        $mockFile->shouldReceive('getKey')
            ->once()
            ->andReturn(1);

        $urlGenerator->shouldReceive('route')
            ->once()
            ->with('file.path', ['id' => 1])
            ->andReturn('/file/1');

        $url = $instance->url($mockFile);

        $this->assertEquals('/file/1', $url);
    }

    /**
     * @return array{
     *     0: UrlGenerator&MockInterface,
     *     1: FilesystemConfigStore
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Illuminate\Contracts\Routing\UrlGenerator'),
            new FilesystemConfigStore(new ConfigRepository([
                'filesystems' => [
                    'disks' => [
                        'local' => [
                            'driver' => 'local',
                            'root' => '/root/path',
                            'url' => '/storage/app/',
                        ],
                        'local2' => [
                            'driver' => 'local',
                            'root' => '/root/path',
                        ],
                    ],
                ],
            ])),
        ];
    }
}
