<?php

/**
 * Class MenuImageIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Facades\XeStorage;
use App\Http\Requests\Menu\SaveMenuItemRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Http\Request;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\Storage\Storage as StorageStorage;
use Xpressengine\User\Rating;

/**
 * Class MenuImageIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuImageIntegrationTest extends ApplicationUserTestCase
{
    public function test_only_valid_menu_images_are_saved(): void
    {
        $this->actingAs($this->user(Rating::SUPER));

        $disk = Storage::fake('local');
        $session = app('session')->driver();

        $request = Request::create(
            '/',
            'POST',
            [
                'itemUrl' => '',
                'itemTitle' => '',
            ],
        );

        $this->app->instance('request', $request);
        $request->setLaravelSession($session);
        $request->files->set('menuImage', UploadedFile::fake()->create(
            'payload.php',
            1,
            'text/plain',
        ));

        try {
            $this->app->make(SaveMenuItemRequest::class);

            $this->fail('Non-image uploads must fail validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('menuImage', $exception->errors());
        }

        $this->assertSame([], $disk->allFiles());

        $request = Request::create(
            '/',
            'POST',
            [
                'itemUrl' => '',
                'itemTitle' => '',
            ],
        );

        $this->app->instance('request', $request);
        $request->setLaravelSession($session);
        $request->files->set('menuImage', UploadedFile::fake()->image('menu.png', 8, 8));

        try {
            $this->app->make(SaveMenuItemRequest::class);

            $this->fail('The missing URL must still be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('itemUrl', $exception->errors());
        }

        $fileId = $request->input('menuImage');

        $this->assertIsString($fileId);
        $this->assertContains($fileId, $session->get('settings.menu.pendingItemImages'));

        $file = app(StorageStorage::class)->find($fileId);

        $this->assertNotNull($file);
        $this->assertTrue($disk->exists($file->getPathname()));
    }

    public function test_rejected_image_never_becomes_pending_input(): void
    {
        $this->actingAs($this->user(Rating::SUPER));

        $disk = Storage::fake('local');
        $session = app('session')->driver();
        $session->forget('settings.menu.pendingItemImages');

        $request = Request::create(
            '/',
            'POST',
            [
                'itemUrl' => '',
                'itemTitle' => '',
            ],
        );

        $this->app->instance('request', $request);
        $request->setLaravelSession($session);

        $upload = UploadedFile::fake()->image('menu.png', 8, 8);
        $request->files->set('menuImage', $upload);

        $storage = app(StorageStorage::class);

        $error = new InvalidFileException([
            'name' => 'menu.png',
            'detail' => 'storage policy denied',
        ]);

        $mock = Mockery::mock($storage);
        $mock->shouldReceive('upload')
            ->once()
            ->with($upload, 'public/menu')
            ->andThrow($error);
        XeStorage::swap($mock);

        try {
            try {
                $this->app->make(SaveMenuItemRequest::class);

                $this->fail('Storage rejection must become an image validation error.');
            } catch (ValidationException $exception) {
                $this->assertSame(
                    [
                        'menuImage' => [
                            $error->getMessage(),
                        ],
                    ],
                    $exception->errors(),
                );
            }
        } finally {
            XeStorage::swap($storage);
        }

        $this->assertNull($request->input('menuImage'));

        $this->assertSame([], $session->get('settings.menu.pendingItemImages'));
        $this->assertSame([], $disk->allFiles());
    }
}
