<?php

/**
 * Class FetchFilesAction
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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage as StorageFacade;
use Xpressengine\MediaLibrary\Consts\MediaLibraryIndexMode;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFolderException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFileRepository;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFolderRepository;
use Xpressengine\Permission\Instance;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Models\User;

/**
 * Class FetchFilesAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class FetchFilesAction
{
    public function __construct(
        private MediaLibraryFileRepository $fileRepository,
        private MediaLibraryFolderRepository $folderRepository,
    ) {
    }

    public function getMediaLibraryFileList(
        MediaLibraryFolder $folderItem,
        array $requestAttributes,
        User $currentUser,
    ): LengthAwarePaginator {
        if ($folderItem->site_key !== XeSite::getCurrentSiteKey()) {
            throw new NotFoundFolderException(statusCode: 404);
        }

        $hasSearchCriteria = false;

        foreach ([
            'keyword',
            'startDate',
            'endDate',
            'mime',
        ] as $key) {
            if (array_key_exists($key, $requestAttributes)) {
                $hasSearchCriteria = true;

                break;
            }
        }

        if (! $currentUser->isAdmin()) {
            $requestAttributes['index_mode'] = MediaLibraryIndexMode::USER;
        }

        if (! $hasSearchCriteria) {
            $folderId = $this->resolveScopedFolderId(
                $folderItem,
                (int) ($requestAttributes['index_mode'] ?? MediaLibraryIndexMode::USER),
            );

            if ($folderId !== null) {
                $requestAttributes['folder_id'] = $folderId;
            }
        }
        $paginator = $this->fileRepository->getItems($requestAttributes);
        $collection = $paginator->getCollection();
        $collection->each(function (MediaLibraryFile $file): void {
            $this->fileRepository->applyVisibleAttributes($file);
        });
        $paginator->setCollection($collection->filter(function (MediaLibraryFile $item): bool {
            $file = $item->file;

            if (
                $file === null
                || $item->site_key !== XeSite::getCurrentSiteKey()
                || $file->site_key !== XeSite::getCurrentSiteKey()
            ) {
                return false;
            }

            return StorageFacade::disk($file->disk)->exists($file->getPathname());
        })->values());

        return $paginator;
    }

    public function getMediaLibraryFileItem($mediaLibraryFileId, User $currentUser): MediaLibraryFile
    {
        $file = $this->fetch($mediaLibraryFileId, $currentUser, true);
        $this->fileRepository->applyVisibleAttributes($file);

        return $file;
    }

    public function getFileForAuthenticatedUpdate(string $id): MediaLibraryFile
    {
        $user = Auth::authenticate();

        if (! $user instanceof User) {
            throw new AccessDeniedHttpException;
        }

        return $this->getFileForUpdate($id, $user);
    }

    public function getFileForUpdate(string $id, User $currentUser): MediaLibraryFile
    {
        return $this->fetch($id, $currentUser, false);
    }

    private function fetch($id, User $user, bool $allowShared): MediaLibraryFile
    {
        $file = is_string($id) ? $this->fileRepository->findById($id) : null;
        $site = XeSite::getCurrentSiteKey();

        if (! $file instanceof MediaLibraryFile || $file->site_key !== $site || $file->file?->site_key !== $site) {
            throw new NotFoundFileException(statusCode: 404);
        }

        $this->assertAccessibleFile($file, $user, $site, $allowShared);

        return $file;
    }

    private function assertAccessibleFile(MediaLibraryFile $file, User $user, string $site, bool $allowShared): void
    {
        if (
            ! $user->isAdmin()
            && $file->user_id !== $user->getId()
            && (
                ! $allowShared
                || Gate::denies('view', new Instance('media_library.'.$file->id, $site))
            )
        ) {
            throw new NotFoundFileException(statusCode: 404);
        }

        if (
            ! $allowShared
            && $file->origin_file_id !== null
            && $file->originFile?->site_key !== $site
        ) {
            throw new NotFoundFileException(statusCode: 404);
        }
    }

    private function resolveScopedFolderId(MediaLibraryFolder $folderItem, int $indexMode): ?string
    {
        if (MediaLibraryIndexMode::isAdmin($indexMode)) {
            return (string) $folderItem->getKey();
        }

        $rootFolderItem = $this->folderRepository->getRootFolderItem();

        if ($rootFolderItem->getKey() !== $folderItem->getKey()) {
            return (string) $folderItem->getKey();
        }

        return null;
    }
}
