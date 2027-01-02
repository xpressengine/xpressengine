<?php

declare(strict_types=1);

namespace Xpressengine\Tests\Widget;

use App\Facades\XeSite;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use ReflectionMethod;
use Xpressengine\Migrations\StorageMigration;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Policies\AttachmentAccess;
use Xpressengine\Storage\Policies\FilePolicy;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Tests\Database\ModelTestCase;
use Xpressengine\Widget\Components\Widgets\DownloadRank;

require_once __DIR__.'/../Database/ModelTestCase.php';

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class DownloadRankTest extends ModelTestCase
{
    use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;

    public function test_only_public_readable_files_count_towards_the_limit(): void
    {
        $app = Facade::getFacadeApplication();
        Container::setInstance($app);
        XeSite::swap(Mockery::mock(SiteHandler::class, ['getCurrentSiteKey' => 'default']));
        (new StorageMigration)->install();
        $config = new FilesystemConfigStore(new Repository(['filesystems' => [
            'disks' => ['local' => ['driver' => 'local']],
        ]]));
        /** @var AttachmentAccess&Mockery\MockInterface $attachments */
        $attachments = Mockery::mock(AttachmentAccess::class);
        $attachments->shouldReceive('allows')->andReturnUsing(fn ($file) => $file->id === 'restricted' ? false : null);
        $app->instance(FilesystemConfigStore::class, $config);
        $app->instance(FilePolicy::class, new FilePolicy($config, $attachments));

        foreach (['private', 'restricted', 'public'] as $index => $id) {
            DB::table('files')->insert([
                'id' => $id,
                'site_key' => 'default',
                'disk' => 'local',
                'path' => $id === 'private' ? 'internal' : 'public/posts',
                'filename' => $id,
                'clientname' => $id,
                'mime' => 'text/plain',
                'size' => 1,
                'download_count' => 3 - $index,
            ]);
        }

        $widget = new DownloadRank(['limit' => 1]);
        $files = (new ReflectionMethod($widget, 'fetchDownloadRankFiles'))->invoke($widget);
        self::assertSame(['public'], $files->modelKeys());
    }
}
