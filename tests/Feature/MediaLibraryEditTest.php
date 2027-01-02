<?php

/**
 * Class MediaLibraryEditTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\MediaLibrary\Settings\MediaLibrarySettingsController;
use App\Http\Requests\MediaLibrary\UpdateMediaSettingsRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\MediaLibrary\MediaLibraryConfigHandler;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Providers\MediaLibraryProvider;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

final class MediaLibraryEditTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    public function test_ajax_edit_preserves_png_alpha_name_and_original_and_refreshes_thumbnails(): void
    {
        $entry = $this->upload('desktop.png');
        $path = $entry->file->getPathname();
        $before = Storage::disk('media')->get($path);
        $thumbnail = Image::where('origin_id', $entry->file_id)->firstOrFail();
        $image = imagecreatetruecolor(30, 20);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 23, 45, 67, 127));
        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();

        $this->post(route('media_library.modify_file', [$entry->id]), [
            'file' => UploadedFile::fake()->createWithContent('edited.png', $bytes),
        ], ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'])
            ->assertOk()->assertHeaderMissing('Location')
            ->assertJsonPath('message', xe_trans('xe::saved'))
            ->assertJsonPath('media.id', $entry->id)
            ->assertJsonPath('media.file.id', $entry->file_id)
            ->assertJsonPath('media.file.clientname', 'desktop.png')
            ->assertJsonPath('media.file.mime', 'image/png')
            ->assertJsonPath('media.file.size', strlen($bytes))
            ->assertJsonPath('media.file.width', 30)
            ->assertJsonPath('media.file.height', 20)
            ->assertJsonStructure(['media' => ['file' => ['url', 'thumbnail_url']]]);

        $entry->refresh();
        self::assertSame($path, $entry->file->getPathname());
        self::assertSame($bytes, Storage::disk('media')->get($path));
        self::assertSame($before, $entry->originFile->getContent());
        self::assertSame(120, Image::findOrFail($entry->origin_file_id)->meta->width);
        $thumbnail->refresh();
        self::assertSame([30, 20, IMAGETYPE_PNG], array_slice(getimagesizefromstring($thumbnail->getContent()), 0, 3));
        self::assertSame([30, 20], [$thumbnail->meta->width, $thumbnail->meta->height]);
    }

    public function test_jpe_image_can_be_edited_without_changing_its_download_name(): void
    {
        $bytes = UploadedFile::fake()->image('photo.jpg', 120, 80)->getContent();
        $this->postJson(route('media_library.upload'), [
            'file' => UploadedFile::fake()->createWithContent('photo.jpe', $bytes),
        ])->assertOk();
        $entry = MediaLibraryFile::where('user_id', $this->owner->id)->where('title', 'photo.jpe')->sole();
        $this->postJson(route('media_library.modify_file', [$entry->id]), [
            'file' => UploadedFile::fake()->image('edit.jpg', 60, 40),
        ])->assertOk()->assertJsonPath('media.file.clientname', 'photo.jpe')
            ->assertJsonPath('media.file.mime', 'image/jpeg')->assertJsonPath('media.file.width', 60);
        self::assertSame($bytes, $entry->fresh()->originFile->getContent());
    }

    public function test_json_jpeg_edit_and_plain_form_both_keep_the_first_original(): void
    {
        $entry = $this->upload('before.jpg');
        $before = $entry->file->getContent();
        $url = route('media_library.modify_file', [$entry->id]);
        $this->post($url, [
            'file' => UploadedFile::fake()->image('after.jpeg', 75, 50),
        ], ['Accept' => 'application/json, text/plain, */*'])->assertOk()
            ->assertJsonPath('media.file.clientname', 'before.jpg')
            ->assertJsonPath('media.file.mime', 'image/jpeg')
            ->assertJsonPath('media.file.width', 75)
            ->assertJsonPath('media.file.height', 50);
        $originalId = $entry->fresh()->origin_file_id;

        $this->from('/settings/mediaLibrary/contents')->post($url, [
            'file' => UploadedFile::fake()->image('next.jpg', 45, 30),
        ])->assertRedirect('/settings/mediaLibrary/contents');
        $entry->refresh();
        self::assertSame($originalId, $entry->origin_file_id);
        self::assertSame($before, $entry->originFile->getContent());
        self::assertSame([45, 30, IMAGETYPE_JPEG], array_slice(getimagesizefromstring($entry->file->getContent()), 0, 3));
        $this->getJson(route('media_library.get_file', [$entry->id]))->assertOk()
            ->assertJsonPath('0.file.width', 45)->assertJsonPath('0.file.height', 30);
    }

    public function test_information_save_returns_the_persisted_unique_title(): void
    {
        $entry = $this->upload('first.png');
        $other = $this->upload('second.png');
        $this->putJson(route('media_library.update_file', [$other->id]), [
            'title' => $entry->title,
            'alt_text' => 'new alt',
        ])->assertOk()->assertJsonPath('message', xe_trans('xe::saved'))
            ->assertJsonPath('media.title', $entry->title.' (1)')
            ->assertJsonPath('media.alt_text', 'new alt')
            ->assertJsonPath('media.file.id', $other->file_id);
        self::assertSame($entry->title.' (1)', $other->fresh()->title);
    }

    public static function mismatchedEdits(): array
    {
        return [
            ['before.png', 'after.jpg', 'image/jpeg'],
            ['before.jpg', 'after.png', 'image/png'],
            ['before.png', 'after.png', 'image/jpeg'],
            ['before.jpg', 'after.jpg', 'image/png'],
            ['before.gif', 'after.gif', 'image/gif'],
        ];
    }

    #[DataProvider('mismatchedEdits')]
    public function test_invalid_editor_format_preserves_original_and_preview(string $name, string $uploadName, string $mime): void
    {
        $entry = $this->upload($name);
        $before = $this->storedBytes();
        $source = UploadedFile::fake()->image('image.'.explode('/', $mime)[1], 30, 20);
        $replacement = UploadedFile::fake()->createWithContent($uploadName, $source->getContent());
        $this->postJson(route('media_library.modify_file', [$entry->id]), ['file' => $replacement])->assertUnprocessable();
        self::assertNull($entry->fresh()->origin_file_id);
        self::assertSame($before, $this->storedBytes());
        self::assertSame(120, Image::findOrFail($entry->file_id)->meta->width);
    }

    public function test_rolling_back_two_edits_restores_bytes_metadata_and_preview_paths(): void
    {
        $entry = $this->upload('before.png');
        $before = $this->storedBytes();
        DB::beginTransaction();

        try {
            foreach ([75, 45] as $width) {
                $this->postJson(route('media_library.modify_file', [$entry->id]), [
                    'file' => UploadedFile::fake()->image('edit.png', $width, 30),
                ])->assertOk()->assertJsonPath('media.file.width', $width);
            }
        } finally {
            DB::rollBack();
        }

        self::assertSame($before, $this->storedBytes());
        self::assertNull($entry->fresh()->origin_file_id);
        self::assertSame(120, Image::findOrFail($entry->file_id)->meta->width);
    }

    public function test_resolved_manager_uses_reloaded_partial_settings_and_preserves_explicit_dimensions(): void
    {
        $manager = app(MediaManager::class);
        $defaults = (require config_path('xe.php'))['media']['thumbnail']['dimensions'];
        app(SiteHandler::class)->setCurrentSite(new Site(['site_key' => 'media-sizes']));
        $this->saveSizes(['dimensions_s_width' => '100', 'dimensions_s_height' => '100', 'dimensions_m_width' => '180']);
        $this->saveSizes(['dimensions_s_width' => '120', 'dimensions_s_height' => '0', 'dimensions_max_width' => '400']);
        config(['xe.media.thumbnail.dimensions' => $defaults]);
        (new MediaLibraryProvider($this->app))->boot(app(MediaLibraryConfigHandler::class));
        self::assertSame(['width' => 120, 'height' => 100], config('xe.media.thumbnail.dimensions.S'));
        self::assertSame(['width' => 180, 'height' => 400], config('xe.media.thumbnail.dimensions.M'));
        self::assertArrayNotHasKey('MAX', config('xe.media.thumbnail.dimensions'));

        $upload = UploadedFile::fake()->image('source.png', 500, 550);
        $file = app('xe.storage')->upload($upload, 'public/uploads', 'source.png', 'media');
        $media = $manager->make($file);
        $sizes = [];

        foreach ($manager->createThumbnails($media) as $image) {
            $actual = array_slice(getimagesizefromstring($image->getContent()), 0, 2);
            $meta = $image->meta()->firstOrFail();
            self::assertSame($actual, [$meta->width, $meta->height]);
            $sizes[$meta->code] = $actual;
        }

        self::assertSame(['S' => [120, 132], 'M' => [363, 400], 'L' => [500, 550]], $sizes);
        $custom = $manager->createThumbnails($media, dimensions: ['custom' => ['width' => 50, 'height' => 50]])->sole();
        self::assertSame([50, 55], array_slice(getimagesizefromstring($custom->getContent()), 0, 2));
        self::assertSame($upload->getContent(), $file->getContent());
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        Storage::fake('local');
        $this->owner = new User;
        $this->owner->id = (string) Str::uuid();
        $this->owner->status = User::STATUS_ACTIVATED;
        $this->owner->rating = Rating::USER;
        $this->actingAs($this->owner);
    }

    private function upload(string $name): MediaLibraryFile
    {
        $this->postJson(route('media_library.upload'), [
            'file' => UploadedFile::fake()->image($name, 120, 80),
        ])->assertOk();

        return MediaLibraryFile::where('user_id', $this->owner->id)->where('title', $name)->sole();
    }

    private function storedBytes(): array
    {
        $stored = [];

        foreach (['media', 'local'] as $disk) {
            foreach (Storage::disk($disk)->allFiles() as $path) {
                $stored[$disk][$path] = Storage::disk($disk)->get($path);
            }
        }

        return $stored;
    }

    private function saveSizes(array $values): void
    {
        $request = UpdateMediaSettingsRequest::createFrom(Request::create('/settings/mediaLibrary/fileSetting', 'POST', $values));
        $request->setContainer($this->app)->setRedirector(app('redirect'));
        $request->validateResolved();
        app(MediaLibrarySettingsController::class)->storeFileSetting($request, app(MediaLibraryConfigHandler::class));
    }
}
