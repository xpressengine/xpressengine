<?php

/**
 * Class ManageFolderAction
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

use App\Facades\XeDB;
use App\Facades\XeSite;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFolderException;
use Xpressengine\MediaLibrary\Exceptions\UnableRootFolderException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFileRepository;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFolderRepository;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\Tree\NodePositionTrait;
use Xpressengine\User\Guard;

/**
 * Class ManageFolderAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ManageFolderAction
{
    use NodePositionTrait;

    private readonly FetchFilesAction $fetchFilesAction;

    public function __construct(
        private readonly MediaLibraryFileRepository $fileRepository,
        private readonly MediaLibraryFolderRepository $folderRepository,
        private readonly FetchFoldersAction $fetchFoldersAction,
    ) {
        $this->fetchFilesAction = new FetchFilesAction($fileRepository, $folderRepository);
    }

    public function createFolder(string $parentId, string $name): MediaLibraryFolder
    {
        $this->requireAdmin();
        $parent = $this->fetchFoldersAction->getFolderItem($parentId);

        return XeDB::transaction(function () use ($parent, $name): MediaLibraryFolder {
            $folder = $this->folderRepository->storeItem([
                'parent_id' => $parent->getKey(), 'disk' => $parent->disk,
                'name' => $name, 'ordering' => $this->nextOrdering($parent),
            ]);
            $folder->ancestors()->attach($folder->getKey(), [$folder->getDepthName() => 0]);
            $this->linkHierarchy($folder, $parent);

            return $folder;
        });
    }

    public function moveFolder($folderId, string $parentId): MediaLibraryFolder
    {
        $folder = $this->fetchFoldersAction->getFolderItem($folderId);
        $this->requireMutableFolder($folder);
        $parent = $this->fetchFoldersAction->getFolderItem($folder->parent_id);
        $destination = $this->fetchFoldersAction->getFolderItem($parentId);

        if ($folder->is($destination) || $folder->descendants()->where(function ($query) use ($destination) {
            $query->whereKey($destination->getKey())->orWhere(
                'site_key',
                '<>',
                XeSite::getCurrentSiteKey(),
            )->orWhereNull('site_key');
        })->exists()) {
            throw new AccessDeniedHttpException();
        }

        XeDB::transaction(function () use ($folder, $parent, $destination): void {
            $this->unlinkHierarchy($folder, $parent);
            $this->linkHierarchy($folder, $destination);
            $this->folderRepository->update($folder, [
                $folder->getParentIdName() => $destination->getKey(),
                $folder->getOrderKeyName() => $this->nextOrdering($destination),
            ]);
        });

        return $destination;
    }

    public function updateFolder($folderId, array $attributes): void
    {
        $folderItem = $this->fetchFoldersAction->getFolderItem($folderId);
        $this->requireMutableFolder($folderItem);
        $this->folderRepository->update($folderItem, Arr::only($attributes, ['name']));
    }

    public function dropItems(array $targetIds): void
    {
        $files = $folders = [];

        foreach ($this->targetIds($targetIds) as $id) {
            $folder = $this->folderRepository->findById($id);

            if ($folder !== null) {
                $this->collectDeletion($folder, $files, $folders);
            } else {
                $file = $this->fetchFilesAction->getFileForUpdate($id, Auth::authenticate());
                $files[$file->getKey()] = $file;
            }
        }
        XeDB::transaction(function () use ($files, $folders): void {
            foreach ($files as $file) {
                $this->fileRepository->delete($file);
            }

            foreach ($folders as [$folder, $parent]) {
                $this->unlinkHierarchy($folder, $parent);
                $folder->ancestors(false)->detach();
                $this->folderRepository->delete($folder);
            }
        });
    }

    private function requireAdmin(): void
    {
        /** @var Guard $guard */
        $guard = app('auth')->guard();

        if (! $guard->authenticate()->isAdmin()) {
            throw new AccessDeniedHttpException();
        }
    }

    private function requireMutableFolder(MediaLibraryFolder $folder): void
    {
        $this->requireAdmin();

        if ($folder->site_key !== XeSite::getCurrentSiteKey()) {
            throw new NotFoundFolderException(statusCode: 404);
        }

        if ($folder->getKey() === $this->folderRepository->getRootFolderItem()->getKey()) {
            throw new UnableRootFolderException(statusCode: 403);
        }
    }

    private function nextOrdering(MediaLibraryFolder $parent): int
    {
        return (MediaLibraryFolder::query()->whereCurrentSite()->where(
            'parent_id',
            $parent->getKey()
        )->max('ordering') ?? -1) + 1;
    }

    private function targetIds($ids): array
    {
        $ids = Arr::flatten(Arr::wrap($ids));

        foreach ($ids as $id) {
            if (! is_string($id) || $id === '') {
                throw new NotFoundFileException(statusCode: 404);
            }
        }

        return array_unique($ids);
    }

    private function collectDeletion(MediaLibraryFolder $folder, array &$files, array &$folders): void
    {
        if (isset($folders[$folder->getKey()])) {
            return;
        }

        $this->requireMutableFolder($folder);
        $parent = $this->fetchFoldersAction->getFolderItem($folder->parent_id);

        foreach ($folder->getChildren() as $child) {
            $this->collectDeletion($child, $files, $folders);
        }

        foreach ($folder->files()->get() as $item) {
            $file = $this->fetchFilesAction->getFileForUpdate(
                (string) $item->getKey(),
                Auth::authenticate()
            );
            $files[$file->getKey()] = $file;
        }
        $folders[$folder->getKey()] = [
            $folder,
            $parent,
        ];
    }
}
