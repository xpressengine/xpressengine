<?php

/**
 * Class MediaLibraryFileRepository
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Repositories;

use App\Facades\XeMedia;
use App\Facades\XeStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage as StorageFacade;
use RuntimeException;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Repositories\ImageRepository;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFileBuilder;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\Storage\Models\File;
use Xpressengine\User\Models\User;

/**
 * Class MediaLibraryFileRepository
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryFileRepository
{
    private const array THUMBNAIL_EXCLUDED_MIME_TYPES = [
        'image/gif',
    ];

    private const int DEFAULT_PER_PAGE = 50;

    private const int MAX_PER_PAGE = 100;

    private const string PAGE_NAME = 'file_page';

    public function getItems(array $attributes): LengthAwarePaginator
    {
        $currentUserId = $this->currentUser()->getId();

        $query = $this->newScopedQuery()
            ->with([
                'file',
                'user',
            ])
            ->applyFilterConditions(
                $attributes,
                $currentUserId,
            );

        $orderType = isset($attributes['orderType'])
            ? (string) $attributes['orderType']
            : null;

        $query = $query->applyOrderConditions(
            $orderType,
        );

        return $this->getPaginate($query, $attributes);
    }

    public function applyVisibleAttributes(MediaLibraryFile $fileItem): void
    {
        if ($fileItem->user !== null) {
            $fileItem->user->setAttribute('profile_image_url', $fileItem->user->getProfileImage());
            $fileItem->user->makeVisible(['profile_image_url']);
        }
        $file = $fileItem->file;

        if ($file === null) {
            return;
        }

        $isSvg = in_array($file->mime, [
            'image/svg',
            'image/svg+xml',
        ], true);

        if ($isSvg) {
            $this->setVisibleUrl($file, null);
            $file->setAttribute('thumbnail_url', null);
            $file->makeVisible([
                'url',
                'thumbnail_url',
            ]);
        }

        if (! StorageFacade::disk($file->disk)->exists($file->getPathname())) {
            return;
        }

        if ($isSvg) {
            $this->applySvgVisibleAttributes($file);
        } elseif (XeMedia::is($file)) {
            $this->applyMediaVisibleAttributes($file);
        }
        $file->setAttribute(
            'download_url',
            route(
                'media_library.download_file',
                ['mediaLibraryFileId' => $fileItem->getKey()],
            ),
        );
        $file->makeVisible([
            'path',
            'filename',
            'url',
            'download_url',
            'thumbnail_url',
            'width',
            'height',
        ]);
    }

    public function findById($mediaLibraryFileId): ?MediaLibraryFile
    {
        $mediaLibraryFileItem = $this->newScopedQuery()->find($mediaLibraryFileId);

        return $mediaLibraryFileItem instanceof MediaLibraryFile
            ? $mediaLibraryFileItem
            : null;
    }

    public function storeItem(array $attributes): MediaLibraryFile
    {
        $fileItem = $this->createModel();

        $fileItem->fill($attributes);
        $fileItem->save();

        $generatedTitle = $this->getGenerateTitle($fileItem);

        if ($fileItem->title !== $generatedTitle) {
            $fileItem->title = $generatedTitle;
            $fileItem->save();
        }

        return $fileItem;
    }

    public function update(MediaLibraryFile $fileItem, array $data = []): MediaLibraryFile
    {
        $fileItem->update($data);

        $data['title'] = $this->getGenerateTitle($fileItem);

        if ($fileItem->title !== $data['title']) {
            $fileItem->title = $data['title'];
            $fileItem->update($data);
        }

        return $fileItem;
    }

    public function delete(MediaLibraryFile $mediaLibraryFileItem): void
    {
        $mediaLibraryFileItem->getConnection()->transaction(
            function () use ($mediaLibraryFileItem): void {
                $file = $mediaLibraryFileItem->file;

                if ($file !== null) {
                    XeStorage::unBind($mediaLibraryFileItem->getKey(), $file, remove: true);
                }

                if ($originFile = $mediaLibraryFileItem->originFile) {
                    XeStorage::unBind($mediaLibraryFileItem->getKey(), $originFile, remove: true);
                }

                $mediaLibraryFileItem->delete();
            },
        );
    }

    public function getGenerateTitle(MediaLibraryFile $fileItem): string
    {
        $hasDuplicateTitle = $this->newQuery()->existsSiblingTitled(
            (string) $fileItem->folder_id,
            (string) $fileItem->title,
            $fileItem->getKey(),
        );

        if (! $hasDuplicateTitle) {
            return (string) $fileItem->title;
        }

        $increment = 0;

        while ($this->checkExistTitle($fileItem, $increment)) {
            $increment++;
        }

        return $this->attachTitleIncrement(
            (string) $fileItem->title,
            $increment,
        );
    }

    protected function getPaginate(Builder $query, array $attributes): LengthAwarePaginator
    {
        $requestedPerPageCount = isset($attributes['per_page'])
            ? (int) $attributes['per_page']
            : self::DEFAULT_PER_PAGE;

        $perPageCount = max(
            1,
            min(self::MAX_PER_PAGE, $requestedPerPageCount),
        );

        return $query
            ->paginate($perPageCount, ['*'], self::PAGE_NAME)
            ->appends(Arr::except($attributes, self::PAGE_NAME));
    }

    private function setVisibleUrl(File $file, ?string $url): void
    {
        $file->setAttribute('url', $url);

        if ($file instanceof Media) {
            $file->setPresentationUrl($url);
        }
    }

    private function applyMediaVisibleAttributes(File $storedFile): void
    {
        $media = XeMedia::getHandlerByFile($storedFile)->make($storedFile);
        $storedFile->setAttribute('width', $media->meta?->width);
        $storedFile->setAttribute('height', $media->meta?->height);
        [$url, $thumbnailUrl] = $this->resolveVisibleUrls($storedFile, $media);
        $this->setVisibleUrl($storedFile, $url);
        $storedFile->setAttribute('thumbnail_url', $thumbnailUrl);
    }

    private function applySvgVisibleAttributes(File $storedFile): void
    {
        [$url, $thumbnailUrl] = $this->resolveVisibleUrls($storedFile);
        $this->setVisibleUrl($storedFile, $url);
        $storedFile->setAttribute('thumbnail_url', $thumbnailUrl);
    }

    private function resolveVisibleUrls(File $storedFile, ?Media $media = null): array
    {
        if ($media !== null) {
            $url = $storedFile->url();
            $thumbnailUrl = $url;

            if (! in_array($storedFile->mime, self::THUMBNAIL_EXCLUDED_MIME_TYPES, true)) {
                $thumbnail = app(ImageRepository::class)->getThumbnail($media, 'spill', 'M');
                $thumbnailUrl = $thumbnail instanceof Image ? $thumbnail->url() : null;
            }

            return [
                $url,
                $thumbnailUrl,
            ];
        }
        $svg = StorageFacade::disk($storedFile->disk)->get($storedFile->getPathname());

        if ($svg === null || $svg === false) {
            return [
                null,
                null,
            ];
        }

        $url = 'data:image/svg+xml;base64,'.base64_encode($svg);

        return [
            $url,
            $url,
        ];
    }

    private function checkExistTitle(MediaLibraryFile $fileItem, int $increment): bool
    {
        $candidateTitle = $this->attachTitleIncrement(
            (string) $fileItem->title,
            $increment,
        );

        return $this->newScopedQuery()->existsSiblingTitled(
            (string) $fileItem->folder_id,
            $candidateTitle,
            $fileItem->getKey(),
        );
    }

    private function attachTitleIncrement(string $title, int $increment): string
    {
        if ($increment > 0) {
            $title .= ' ('.$increment.')';
        }

        return $title;
    }

    private function currentUser(): User
    {
        $currentUser = auth()->guard()->user();

        if ($currentUser instanceof User) {
            return $currentUser;
        }

        throw new RuntimeException(
            'Authenticated media library user could not be resolved.',
        );
    }

    private function createModel(): MediaLibraryFile
    {
        return new MediaLibraryFile();
    }

    private function newQuery(): MediaLibraryFileBuilder
    {
        return $this->createModel()->newQuery();
    }

    private function newScopedQuery(): MediaLibraryFileBuilder
    {
        return $this->newQuery()->whereCurrentSite();
    }
}
