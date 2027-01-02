<?php

/**
 * Class SwapImageAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Actions;

use App\Facades\XeStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage as StorageFacade;
use RuntimeException;
use Throwable;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Meta\ImageMeta;
use Xpressengine\Media\Repositories\ImageRepository;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\Storage\Exceptions\FileDoesNotExistException;
use Xpressengine\Storage\Exceptions\WritingFailException;
use Xpressengine\Storage\Models\File;

/**
 * Class SwapImageAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SwapImageAction
{
    public function __construct(
        private Keygen $keygen,
        private MediaManager $mediaManager,
        private ImageRepository $imageRepository,
    ) {
    }

    public function execute(MediaLibraryFile $mediaLibraryFile, File $newFile): void
    {
        $item = app(FetchFilesAction::class)->getFileForAuthenticatedUpdate((string) $mediaLibraryFile->getKey());

        $item->getConnection()->transaction(function () use ($item, $newFile): void {
            // Serialize edits and recheck the owner and current file before retaining the first original.
            $entry = $item->newQuery()->whereKey($item->id)
                ->where('site_key', $item->site_key)
                ->where('user_id', $item->user_id)
                ->where('file_id', $item->file_id)
                ->lockForUpdate()->first();

            if (! $entry instanceof MediaLibraryFile || $newFile->id === $entry->file_id
                || $newFile->id === $entry->origin_file_id) {
                throw new NotFoundFileException(statusCode: 404);
            }

            $files = File::on($entry->getConnectionName())
                ->whereKey([$entry->file_id, $newFile->id])
                ->whereNull('origin_id')->where('site_key', $entry->site_key)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = $files->get($entry->file_id);
            $replacement = $files->get($newFile->id);

            if (! $current instanceof File || ! $replacement instanceof File) {
                throw new NotFoundFileException(statusCode: 404);
            }

            $currentMeta = $this->imageMeta($current);
            $replacementMeta = $this->imageMeta($replacement);
            $this->swapThumbnailFiles($current, $replacement, $entry->origin_file_id === null);
            $this->swapFile($current, $replacement);
            $this->swapAttributes($currentMeta, $replacementMeta);

            if ($entry->origin_file_id === null) {
                if (! $entry->update(['origin_file_id' => $replacement->id])) {
                    throw new RuntimeException('Original image tracking was cancelled.');
                }
            } else {
                XeStorage::unBind($entry->id, $replacement, remove: true);
            }
        });
    }

    private function imageMeta(File $file): ImageMeta
    {
        $image = $this->mediaManager->make($file);

        if (! $image instanceof Image || ! $image->meta?->exists) {
            throw new NotFoundFileException(statusCode: 404);
        }

        $meta = $image->meta()->lockForUpdate()->first();

        if (! $meta instanceof ImageMeta || $meta->site_key !== $file->site_key) {
            throw new NotFoundFileException(statusCode: 404);
        }

        return $meta;
    }

    private function swapThumbnailFiles(File $current, File $replacement, bool $keepOriginal): void
    {
        $thumbnails = $this->imageRepository->query()
            ->whereIn('origin_id', [$current->id, $replacement->id])
            ->with(['meta' => static fn ($query) => $query->lockForUpdate()])
            ->orderBy('id')->lockForUpdate()->get();

        $old = $new = [];

        foreach ($thumbnails as $thumbnail) {
            $meta = $thumbnail->meta;

            if ($thumbnail->site_key !== $current->site_key || ! $meta instanceof ImageMeta
                || $meta->site_key !== $current->site_key) {
                throw new NotFoundFileException(statusCode: 404);
            }

            $spec = $meta->type."\0".$meta->code;

            if ($thumbnail->origin_id === $current->id) {
                $old[] = [$spec, $thumbnail];
            } else {
                $new[$spec][] = $thumbnail;
            }
        }

        foreach ($old as [$spec, $thumbnail]) {
            if (! empty($new[$spec])) {
                $other = array_pop($new[$spec]);
                $this->swapFile($thumbnail, $other);
                $this->swapAttributes($thumbnail->meta, $other->meta);
            } elseif ($keepOriginal) {
                $this->moveThumbnail($thumbnail, $replacement);
            } elseif (! XeStorage::delete($thumbnail)) {
                throw new RuntimeException('Obsolete thumbnail deletion was cancelled.');
            }
        }

        foreach ($new as $remaining) {
            foreach ($remaining as $thumbnail) {
                $this->moveThumbnail($thumbnail, $current);
            }
        }
    }

    private function moveThumbnail(Image $thumbnail, File $parent): void
    {
        if (! $thumbnail->update(['origin_id' => $parent->id])) {
            throw new RuntimeException('Thumbnail reassignment was cancelled.');
        }
    }

    private function swapFile(File $originFile, File $newFile): void
    {
        if ($originFile->getConnection()->transactionLevel() > 1) {
            // An enclosing upload may discard either path before the swap's rollback callback.
            $this->preserveForRollback($originFile);
            $this->preserveForRollback($newFile);
            $this->exchangeFileContents($originFile, $newFile);
        } else {
            $this->exchangeFileContents($originFile, $newFile);
            ImageSwapRollback::record($originFile, function () use ($originFile, $newFile): void {
                $this->exchangeFileContents($originFile, $newFile);
            });
        }

        $original = $originFile->only(['size', 'mime']);

        if (! $originFile->update($newFile->only(['size', 'mime'])) || ! $newFile->update($original)) {
            throw new RuntimeException('Stored image update was cancelled.');
        }
    }

    private function preserveForRollback(File $file): void
    {
        $disk = StorageFacade::disk($file->disk);
        $path = $file->getPathname();
        $backup = $this->resolveTemporaryPath($file, bin2hex(random_bytes(16)));

        if (! $disk->copy($path, $backup)) {
            throw new WritingFailException;
        }

        $discard = static function () use ($disk, $backup): void {
            try {
                if (! $disk->delete($backup)) {
                    throw new WritingFailException;
                }
            } catch (Throwable $error) {
                report($error);
            }
        };

        $file->getConnection()->afterCommit($discard);
        ImageSwapRollback::record($file, function () use ($disk, $path, $backup, $discard): void {
            if ($disk->exists($path)) {
                $this->moveStoredFile($disk, $backup, $path);
            } else {
                $discard();
            }
        });
    }

    private function exchangeFileContents(File $originFile, File $newFile): void
    {
        $originDisk = StorageFacade::disk($originFile->disk);
        $newDisk = StorageFacade::disk($newFile->disk);
        $originPath = $originFile->getPathname();
        $newPath = $newFile->getPathname();

        if ($originFile->disk === $newFile->disk) {
            $temporaryPath = $this->resolveTemporaryPath($newFile, $this->keygen->generate());
            $step = 0;

            try {
                $this->moveStoredFile($originDisk, $originPath, $temporaryPath);
                $step = 1;
                $this->moveStoredFile($originDisk, $newPath, $originPath);
                $step = 2;
                $this->moveStoredFile($originDisk, $temporaryPath, $newPath);
            } catch (Throwable $error) {
                try {
                    if ($step === 2) {
                        $this->moveStoredFile($originDisk, $originPath, $newPath);
                    }

                    if ($step > 0) {
                        $this->moveStoredFile($originDisk, $temporaryPath, $originPath);
                    }
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }

                throw $error;
            }

            return;
        }
        $originContent = $originDisk->get($originPath);
        $newContent = $newDisk->get($newPath);

        if (! is_string($originContent) || ! is_string($newContent)) {
            throw new FileDoesNotExistException;
        }

        try {
            if (! $originDisk->put(
                $originPath,
                $newContent,
            ) || ! $newDisk->put(
                $newPath,
                $originContent,
            )) {
                throw new WritingFailException;
            }
        } catch (Throwable $error) {
            try {
                $originRestored = $originDisk->put($originPath, $originContent);
                $newRestored = $newDisk->put($newPath, $newContent);

                if (! $originRestored || ! $newRestored) {
                    throw new WritingFailException;
                }
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }

            throw $error;
        }
    }

    private function moveStoredFile(Filesystem $disk, string $from, string $to): void
    {
        if (! $disk->move($from, $to)) {
            throw new WritingFailException;
        }
    }

    private function resolveTemporaryPath(File $file, string $temporaryFilename): string
    {
        $directory = trim((string) $file->path, '/');

        return ($directory === '' ? '' : $directory.'/').$temporaryFilename;
    }

    private function swapAttributes(ImageMeta $originModel, ImageMeta $newModel): void
    {
        $original = Arr::except($originModel->getAttributes(), ['id', 'file_id', 'site_key']);
        $replacement = Arr::except($newModel->getAttributes(), ['id', 'file_id', 'site_key']);

        if (! $originModel->update($replacement) || ! $newModel->update($original)) {
            throw new RuntimeException('Image metadata update was cancelled.');
        }
    }
}
