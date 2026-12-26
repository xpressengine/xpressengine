<?php

/**
 * Class StorageControllerTest
 *
 * @category    Unit
 * @package     Tests\Unit
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\StorageController;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Foundation\Application;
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

/**
 * Class StorageControllerTest
 *
 * @category    Unit
 * @package     Tests\Unit
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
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

        foreach ([
            'image/svg+xml',
            'image/svg',
            'IMAGE/SVG+XML; charset=UTF-8',
            'text/html',
            'application/xhtml+xml',
            'text/xml',
            'application/xml',
            'application/javascript',
            'application/unknown+xml',
        ] as $mime) {
            yield $mime => ['public', null, 'site', true, $mime, true];
        }

        yield 'public image' => ['public', null, 'site', true, 'image/png'];
        yield 'public video' => ['public', null, 'site', true, 'video/mp4'];
    }

    #[DataProvider('readers')]
    public function test_access_before_reading_content(
        string $disk,
        ?string $id,
        string $site,
        bool $allowed,
        string $mime = 'text/plain',
        bool $download = false,
    ): void {
        $app = new Application();
        Facade::setFacadeApplication($app);

        $app->instance(
            SiteHandler::class,
            Mockery::mock()
                ->shouldReceive('getCurrentSiteKey')
                ->andReturn('site')
                ->getMock(),
        );

        $filesystemConfig = new FilesystemConfigStore(new Repository([
            'filesystems' => [
                'disks' => [
                    $disk => [
                        'visibility' => $disk,
                    ],
                ],
            ],
        ]));

        /** @var Factory&\Mockery\MockInterface $auth */
        $auth = Mockery::mock(Factory::class);
        /** @var Guard&\Mockery\MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        $auth->shouldReceive('guard')->andReturn($guard);
        $guard->shouldReceive('user')->andReturn($id === null ? null : Mockery::mock([
            'getId' => $id,
            'getRating' => $id === 'super' ? Rating::SUPER : Rating::USER,
        ]));

        /** @var File&MockInterface $file */
        $file = Mockery::mock(File::class);
        $file->shouldReceive('hasMacro')->andReturn(false);
        $file->shouldReceive('getAttribute')->andReturnUsing(fn ($key) => [
            'disk' => $disk,
            'site_key' => $site,
            'user_id' => 'owner',
            'mime' => $mime,
        ][$key]);
        $file->shouldReceive('getPathname')->andReturn('report.txt');

        $storage = Mockery::mock(Storage::class);
        $storage->shouldReceive('find')
            ->with('file')
            ->andReturn($file);

        $controller = new StorageController($storage, $filesystemConfig, $auth);

        if (! $allowed) {
            $file->shouldNotReceive('getContent');

            $this->expectException(NotFoundHttpException::class);

            $controller->file('file');

            return;
        }

        $file->shouldReceive('getContent')
            ->once()
            ->andReturn('data');

        $responses = $this->createStub(ResponseFactory::class);
        $responses->method('make')
            ->willReturnCallback(fn (...$args) => new Response(...$args));

        $app->instance(ResponseFactory::class, $responses);

        $response = $controller->file('file');

        self::assertSame('data', $response->getContent());
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        if ($download || $disk === 'private') {
            self::assertSame(
                'application/octet-stream',
                $response->headers->get('Content-Type'),
            );
            self::assertSame('attachment', $response->headers->get('Content-Disposition'));
            self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
            self::assertStringContainsString(
                'sandbox',
                $response->headers->get('Content-Security-Policy'),
            );
        } else {
            self::assertSame($mime, $response->headers->get('Content-Type'));
            self::assertFalse($response->headers->has('Content-Disposition'));
        }

        self::assertSame(
            $disk === 'private',
            $response->headers->hasCacheControlDirective('no-store'),
        );
    }
}
