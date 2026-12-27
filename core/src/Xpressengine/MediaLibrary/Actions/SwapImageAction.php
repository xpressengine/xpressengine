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

use App\Facades\XeSite;
use App\Facades\XeStorage;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Support\Facades\Storage as StorageFacade;
use Throwable;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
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
        $this->assertSite($newFile);
        $originFile = $this->resolveMediaLibraryStorageFile($item);
        $this->assertSite($originFile);
        $item->getConnection()->transaction(function () use ($item, $originFile, $newFile): void {
            $originImage = $this->mediaManager->make($originFile);
            $newImage = $this->mediaManager->make($newFile);

            if (! $originImage instanceof Image || ! $newImage instanceof Image) {
                throw new NotFoundFileException(statusCode: 404);
            }

            $originThumbnails = $this->imageRepository->getThumbnails($originImage);
            $newThumbnails = $this->imageRepository->getThumbnails($newImage);

            foreach ($originThumbnails->merge($newThumbnails) as $thumbnail) {
                $this->assertSite($thumbnail);
            }
            $this->clearDirtyAttributes($originFile);
            $this->swapThumbnailFiles($originThumbnails, $newThumbnails);
            $this->swapOriginAndReplacementFile($originFile, $newFile);
            $this->swapImageMetaAttributes($originImage, $newImage);
            $this->syncOriginFileTracking($item, $newImage, $newFile);
        });
    }

    private function assertSite(File $file): void
    {
        if ($file->site_key !== XeSite::getCurrentSiteKey()) {
            throw new NotFoundFileException(statusCode: 404);
        }
    }

    private function clearDirtyAttributes(File $originFile): void
    {
        $dirtyAttributes = $originFile->getDirty();

        foreach ($dirtyAttributes as $key => $dirtyAttribute) {
            if (isset($originFile->{$key}) === true) {
                unset($originFile[$key]);
            }
        }
    }

    /**
     * @param EloquentCollection<int, Image> $originThumbnails
     * @param EloquentCollection<int, Image> $newThumbnails
     */
    private function swapThumbnailFiles(EloquentCollection $originThumbnails, EloquentCollection $newThumbnails): void
    {
        foreach ($originThumbnails as $originThumbnail) {
            $originMeta = $originThumbnail->meta()->first();

            if ($originMeta === null) {
                continue;
            }

            $newThumbnail = $this->findThumbnailByCode($newThumbnails, (string) $originMeta->code);

            if ($newThumbnail === null || ($newMeta = $newThumbnail->meta()->first()) === null) {
                continue;
            }

            $this->swapFile($originThumbnail, $newThumbnail);
            $this->swapAttributes($originMeta, $newMeta);
        }
    }

    private function swapOriginAndReplacementFile(File $originFile, File $newFile): void
    {
        $this->swapFile($originFile, $newFile);
    }

    private function swapImageMetaAttributes(Image $originImage, Image $newImage): void
    {
        $originImageMeta = $originImage->meta()->first();
        $newImageMeta = $newImage->meta()->first();

        if ($originImageMeta === null || $newImageMeta === null) {
            throw new NotFoundFileException(statusCode: 404);
        }

        $this->swapAttributes($originImageMeta, $newImageMeta);
    }

    private function syncOriginFileTracking(MediaLibraryFile $mediaLibraryFile, Image $newImage, File $newFile): void
    {
        if ($mediaLibraryFile->origin_file_id === null) {
            $mediaLibraryFile->update(['origin_file_id' => $newImage->getKey()]);

            return;
        }
        XeStorage::unBind($mediaLibraryFile->getKey(), $newFile, remove: true);
    }

    private function resolveMediaLibraryStorageFile(MediaLibraryFile $mediaLibraryFile): File
    {
        $storedFile = $mediaLibraryFile->file()->first();

        if (! $storedFile instanceof File) {
            throw new NotFoundFileException(statusCode: 404);
        }

        return $storedFile;
    }

    /**
     * @param EloquentCollection<int, Image> $thumbnails
     */
    private function findThumbnailByCode(EloquentCollection $thumbnails, string $thumbnailCode): ?Image
    {
        foreach ($thumbnails as $thumbnail) {
            $thumbnailMeta = $thumbnail->meta()->first();

            if ($thumbnailMeta !== null && $thumbnailMeta->getAttribute('code') === $thumbnailCode) {
                return $thumbnail;
            }
        }

        return null;
    }

    private function swapFile(File $originFile, File $newFile): void
    {
        $this->exchangeFileContents($originFile, $newFile);
        $originFile->getConnection()->afterRollBack(function () use ($originFile, $newFile): void {
            $this->exchangeFileContents($originFile, $newFile);
        });
        $originAttributes = $originFile->only([
            'size',
            'mime',
        ]);
        $newAttributes = $newFile->only([
            'size',
            'mime',
        ]);
        $originFile->update($newAttributes);
        $newFile->update($originAttributes);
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

    private function moveStoredFile($disk, string $from, string $to): void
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

    private function swapAttributes(Model $originModel, Model $newModel): void
    {
        $originAttributes = $this->updatableAttributes($originModel);
        $newAttributes = $this->updatableAttributes($newModel);
        $originModel->update($newAttributes);
        $newModel->update($originAttributes);
    }

    private function updatableAttributes(Model $model): array
    {
        return array_diff_key($model->getAttributes(), array_flip([
            'id',
            'file_id',
        ]));
    }
}
