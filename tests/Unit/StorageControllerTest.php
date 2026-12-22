<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\StorageController;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\User\Rating;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class StorageControllerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public static function readers(): iterable
    {
        yield 'public' => ['public', null, 'site', true];
        yield 'guest' => ['private', null, 'site', false];
        yield 'other user' => ['private', 'other', 'site', false];
        yield 'owner' => ['private', 'owner', 'site', true];
        yield 'site mismatch' => ['private', 'owner', 'other', false];
        yield 'super' => ['private', 'super', 'site', true];
    }

    #[DataProvider('readers')]
    public function test_access_before_reading_content(
        string $disk,
        ?string $id,
        string $site,
        bool $allowed
    ): void {
        $app = new Container;
        Container::setInstance($app);
        Facade::setFacadeApplication($app);

        $app->instance(
            SiteHandler::class,
            Mockery::mock()
                ->shouldReceive('getCurrentSiteKey')
                ->andReturn('site')
                ->getMock()
        );
        $app->instance(FilesystemConfigStore::class, new FilesystemConfigStore(new Repository([
            'filesystems' => ['disks' => [$disk => ['visibility' => $disk]]],
        ])));

        /** @var Factory&\Mockery\MockInterface $auth */
        $auth = Mockery::mock(Factory::class);
        $auth->shouldReceive('check')->andReturn($id !== null);
        $auth->shouldReceive('user')->andReturn($id === null ? null : Mockery::mock([
            'getId' => $id, 'getRating' => $id === 'super' ? Rating::SUPER : Rating::USER,
        ]));
        $app->instance(Factory::class, $auth);

        $file = Mockery::mock(File::class);
        $file->shouldReceive('hasMacro')->andReturn(false);
        $file->shouldReceive('getAttribute')->andReturnUsing(fn ($key) => [
            'disk' => $disk, 'site_key' => $site, 'user_id' => 'owner', 'mime' => 'text/plain',
        ][$key]);
        $file->shouldReceive('getPathname')->andReturn('report.txt');

        $storage = Mockery::mock(Storage::class);
        $storage->shouldReceive('find')->with('file')->andReturn($file);
        $controller = new StorageController($storage);

        if (! $allowed) {
            $file->shouldNotReceive('getContent');

            $this->expectException(NotFoundHttpException::class);

            $controller->file('file');

            return;
        }

        $file->shouldReceive('getContent')->once()->andReturn('data');

        $responses = $this->createStub(ResponseFactory::class);
        $responses->method('make')
            ->willReturnCallback(fn (...$args) => new Response(...$args));
        $app->instance(ResponseFactory::class, $responses);

        $response = $controller->file('file');

        self::assertSame('data', $response->getContent());
        self::assertSame(
            $disk === 'private',
            $response->headers->hasCacheControlDirective('no-store')
        );
    }
}
