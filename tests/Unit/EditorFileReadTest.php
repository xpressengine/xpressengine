<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\EditorController;
use App\Http\Requests\Editor\EditorFileRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Gate;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Foundation\Providers\FormRequestServiceProvider;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Validator;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use SplTempFileObject;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Http\Request;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Permission\Instance;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Policies\AttachmentAccess;
use Xpressengine\Storage\Providers\StoragePolicyServiceProvider;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class EditorFileReadTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private Storage&MockInterface $storage;

    private MediaManager&MockInterface $media;

    private EditorController $controller;

    public function test_post_access_overrides_disk_visibility_for_original_and_thumbnail(): void
    {
        $this->prepareReader('other');
        $gate = app(GateContract::class);
        $restricted = $this->image('public');
        $shared = $this->image('private');
        $thumbnail = $this->image('private', 'site', 'original')->setRelation('origin', $shared);

        /** @var AttachmentAccess&MockInterface $access */
        $access = Mockery::mock(AttachmentAccess::class);
        $access->shouldReceive('allows')->andReturnUsing(
            static fn (File $file, $user, ?string $instanceId) => $file === $shared
                && ($instanceId === null || $instanceId === 'forum'),
        );
        app()->instance(AttachmentAccess::class, $access);

        self::assertSame(404, $gate->inspect('view', $restricted)->status());
        self::assertSame(404, $gate->inspect('download', [$restricted, 'forum'])->status());
        self::assertTrue($gate->allows('download', [$shared, 'forum']));
        self::assertTrue($gate->allows('view', $thumbnail));
        self::assertSame(404, $gate->inspect('view', [$thumbnail, 'unrelated'])->status());
        self::assertSame(404, $gate->inspect('download', [$shared, 'unrelated'])->status());
    }

    public static function attachmentRequests(): iterable
    {
        foreach (['source', 'download'] as $endpoint) {
            yield "{$endpoint} private attachment" => [$endpoint, '/selected?fileId=ignored', 'other', 'private', 404];
            yield "{$endpoint} public derivative of private attachment" => [$endpoint, '?fileId=selected', 'other', 'public', 404];
            yield "{$endpoint} owner" => [$endpoint, '/selected', 'owner', 'private', 200];
            yield "{$endpoint} public attachment" => [$endpoint, '?fileId=selected', null, 'public', 200];
        }
    }

    #[DataProvider('attachmentRequests')]
    public function test_attachment_http_response(
        string $endpoint,
        string $selector,
        ?string $reader,
        string $disk,
        int $status,
    ): void {
        $this->prepareReader($reader);
        $app = app();
        $app->instance('config', new Repository);
        $app->instance('validator', new \Illuminate\Validation\Factory(new Translator(new ArrayLoader, 'en'), $app));
        $app->instance(EditorController::class, $this->controller);
        (new FormRequestServiceProvider($app))->boot();

        $request = Request::create('/editor/file/forum/'.$endpoint.$selector);
        $request->headers->set('Accept', 'application/json');
        $app->instance('request', $request);
        $app->instance(Request::class, $request);
        $router = $app['router'];
        $router->get('editor/file/{instanceId}/'.$endpoint.'/{id?}', [
            EditorController::class, $endpoint === 'source' ? 'fileSource' : 'fileDownload',
        ]);

        $file = $this->image($disk, 'site', 'original');
        $file->setRelation('origin', $this->image($reader === null ? 'public' : 'private'));
        $this->storage->shouldReceive('find')->with('selected')->andReturn($file);

        if ($status === 404) {
            $this->storage->shouldNotReceive('download');
            $this->media->shouldNotReceive('make', 'images');
            File::setContentReader(static fn () => self::fail('Unauthorized content read'));
        } elseif ($endpoint === 'source') {
            $this->media->shouldReceive('is')->with($file)->andReturn(true);
            $this->media->shouldReceive('make')->with($file)->andReturn($file);
            $this->media->shouldReceive('images')->andReturn(Mockery::mock(['getThumbnail' => $file]));
            File::setContentReader(static fn () => 'image bytes');
        } else {
            $this->storage->shouldReceive('download')->once()->with($file)
                ->andReturn(new BinaryFileResponse(new SplTempFileObject));
        }

        try {
            $response = $router->dispatch($request);
        } catch (AuthorizationException $exception) {
            $response = (new Handler($app))->render($request, $exception);
        }

        self::assertSame($status, $response->getStatusCode());

        if ($status === 200) {
            self::assertTrue($response->headers->hasCacheControlDirective('no-store'));

            if ($endpoint === 'source') {
                self::assertSame('image bytes', $response->getContent());
            }
        } else {
            self::assertTrue($response->headers->contains('Content-Type', 'application/json'));
        }
    }

    public static function deniedReads(): iterable
    {
        foreach (['fileSource', 'fileDownload'] as $action) {
            yield "{$action} unrelated editor permission" => [$action, 'other', true];
            yield "{$action} private guest" => [$action, null, false];
            yield "{$action} cross-site public" => [$action, 'super', false, 'public', 'other'];
            yield "{$action} cross-site owner" => [$action, 'owner', true, 'private', 'other'];
            yield "{$action} editor denied" => [$action, 'owner', true, 'private', 'site', false];
            yield "{$action} public derivative of private file" => [$action, 'other', false, 'public', 'site', true, 'original'];
        }
    }

    #[DataProvider('deniedReads')]
    public function test_denial_precedes_media_processing_and_download(
        string $action,
        ?string $reader,
        bool $routeId,
        string $disk = 'private',
        string $site = 'site',
        bool $editorAllowed = true,
        ?string $origin = null,
    ): void {
        $this->prepareReader($reader, $editorAllowed);
        $file = $this->image($disk, $site, $origin);

        if ($origin !== null) {
            $file->setRelation('origin', $this->image());
        }
        $this->storage->shouldReceive('find')->with('selected')->andReturn($file);
        $this->storage->shouldNotReceive('download');
        $this->media->shouldNotReceive('is', 'make', 'images');
        File::setContentReader(static fn () => self::fail('Denied file content was read'));

        if (! $editorAllowed) {
            $this->expectException(AccessDeniedHttpException::class);
        }

        try {
            $this->controller->{$action}($this->request($routeId), 'forum');
            self::fail('Unauthorized read succeeded');
        } catch (AuthorizationException $exception) {
            self::assertSame(404, $exception->status());
        }
    }

    public function test_delete_requires_same_site_and_owner_or_admin(): void
    {
        $this->prepareReader('owner');
        $gate = app(GateContract::class);
        self::assertTrue($gate->allows('delete', $this->image()));
        self::assertSame(404, $gate->inspect('delete', $this->image('private', 'other'))->status());
        self::assertFalse($gate->forUser(null)->allows('delete', $this->image('public')));
        $other = Mockery::mock(UserInterface::class, ['getId' => 'other', 'isAdmin' => false]);
        self::assertFalse($gate->forUser($other)->allows('delete', $this->image()));
        $admin = Mockery::mock(UserInterface::class, ['getId' => 'admin', 'isAdmin' => true]);
        self::assertTrue($gate->forUser($admin)->allows('delete', $this->image()));
    }

    public static function allowedReaders(): iterable
    {
        yield 'owner' => ['owner', 'private', true];
        yield 'super' => ['super', 'private', false];
        yield 'public guest' => [null, 'public', true];
    }

    #[DataProvider('allowedReaders')]
    public function test_download_returns_authorized_file(?string $reader, string $disk, bool $routeId): void
    {
        $this->prepareReader($reader);
        $file = $this->image($disk);
        $this->storage->shouldReceive('find')->with('selected')->andReturn($file);
        $binary = new BinaryFileResponse(new SplTempFileObject);
        $this->storage->shouldReceive('download')->once()->with($file)->andReturn($binary);

        $response = $this->controller->fileDownload($this->request($routeId), 'forum');

        self::assertSame($binary, $response);
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
    }

    public static function imageResponses(): iterable
    {
        yield 'owner thumbnail' => ['owner', 'private', true, 'site'];
        yield 'super original fallback' => ['super', 'private', false, null];
        yield 'public original fallback' => [null, 'public', true, null];
        yield 'cross-site thumbnail' => ['owner', 'private', false, 'other'];
    }

    #[DataProvider('imageResponses')]
    public function test_source_reads_only_authorized_image(
        ?string $reader,
        string $disk,
        bool $routeId,
        ?string $thumbnailSite,
    ): void {
        $this->prepareReader($reader);
        $file = $this->image($disk);
        $this->storage->shouldReceive('find')->with('selected')->andReturn($file);
        $this->media->shouldReceive('is')->with($file)->andReturn(true);
        $this->media->shouldReceive('make')->with($file)->andReturn($file);
        $images = Mockery::mock();
        $images->shouldReceive('getThumbnail')->with($file, EditorHandler::THUMBNAIL_TYPE, 'L')
            ->andReturn($thumbnailSite === null ? $file : $this->image($disk, $thumbnailSite, 'selected'));
        $this->media->shouldReceive('images')->andReturn($images);

        if ($thumbnailSite === 'other') {
            File::setContentReader(static fn () => self::fail('Cross-site thumbnail was read'));
            $this->expectException(NotFoundHttpException::class);
        } else {
            File::setContentReader(static fn (File $image) => $image === $file ? 'original' : 'thumbnail');
        }

        $response = $this->controller->fileSource($this->request($routeId), 'forum');

        self::assertSame($thumbnailSite === null ? 'original' : 'thumbnail', $response->getContent());
        self::assertSame('image/png', $response->headers->get('Content-Type'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    private function prepareReader(?string $reader, bool $editorAllowed = true): void
    {
        $app = new Application;
        Facade::setFacadeApplication($app);
        $app->instance(SiteHandler::class, Mockery::mock(['getCurrentSiteKey' => 'site']));
        $app->instance(ResponseFactory::class, new \Illuminate\Routing\ResponseFactory(
            $this->createStub(\Illuminate\Contracts\View\Factory::class),
            $this->createStub(Redirector::class),
        ));

        /** @var EditorHandler&MockInterface $editor */
        $editor = Mockery::mock(EditorHandler::class);
        $editor->shouldReceive('getPermKey')->with('forum')->andReturn('editor.forum');
        $user = $reader === null ? null : Mockery::mock(UserInterface::class, [
            'getId' => $reader,
            'getRating' => $reader === 'super' ? Rating::SUPER : Rating::USER,
            'isAdmin' => $reader === 'super',
        ]);
        $gate = new Gate($app, fn () => $user);
        $gate->before(static function (?UserInterface $user, string $ability, array $arguments) use ($editorAllowed): ?bool {
            if ($arguments[0] instanceof Instance) {
                return $editorAllowed && $ability === 'download' && $arguments[0]->getName() === 'editor.forum';
            }

            return null;
        });
        $app->instance(GateContract::class, $gate);
        (new StoragePolicyServiceProvider($app))->boot($gate);
        $config = new FilesystemConfigStore(new Repository([
            'filesystems' => ['disks' => ['public' => ['visibility' => 'public']]],
        ]));
        $app->instance(FilesystemConfigStore::class, $config);
        $this->storage = Mockery::mock(Storage::class);
        $this->media = Mockery::mock(MediaManager::class);
        $this->controller = new EditorController(
            $this->storage,
            $editor,
            $this->media,
        );
    }

    private function request(bool $routeId): EditorFileRequest
    {
        $request = new EditorFileRequest(new Request);
        $route = new Route('GET', 'file/{id?}', fn () => null);
        $route->bind(Request::create($routeId ? '/file/selected' : '/file'));
        $request->setRouteResolver(fn () => $route);
        $request->query->set('fileId', $routeId ? 'ignored' : 'selected');
        $request->setValidator(new Validator(
            new Translator(new ArrayLoader, 'en'),
            $request->validationData(),
            $request->rules(),
        ));

        return $request;
    }

    private function image(string $disk = 'private', string $site = 'site', ?string $origin = null): Image
    {
        return (new Image)->setRawAttributes([
            'disk' => $disk,
            'site_key' => $site,
            'user_id' => 'owner',
            'origin_id' => $origin,
            'mime' => 'image/png',
            'path' => 'editor',
            'filename' => 'photo.png',
        ]);
    }
}
