<?php

/**
 * Class MediaLibraryHandler
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\MediaLibrary;

use Exception;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\MediaLibrary\Actions\FetchFilesAction;
use Xpressengine\MediaLibrary\Actions\FetchFoldersAction;
use Xpressengine\MediaLibrary\Actions\ManageFileAction;
use Xpressengine\MediaLibrary\Actions\ManageFolderAction;
use Xpressengine\MediaLibrary\Actions\SwapImageAction;
use Xpressengine\MediaLibrary\Consts\MediaLibraryIndexMode;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\Storage\Models\File;
use Xpressengine\User\Models\User;

/**
 * Class MediaLibraryHandler
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryHandler
{
    private ManageFolderAction $manageFolderAction;

    private ManageFileAction $manageFileAction;

    private FetchFilesAction $fetchFilesAction;

    private FetchFoldersAction $fetchFoldersAction;

    private SwapImageAction $swapImageAction;

    public function __construct(
        ManageFolderAction $manageFolderAction,
        ManageFileAction $manageFileAction,
        FetchFilesAction $fetchFilesAction,
        FetchFoldersAction $fetchFoldersAction,
        SwapImageAction $swapImageAction,
    ) {
        $this->manageFolderAction = $manageFolderAction;
        $this->manageFileAction = $manageFileAction;
        $this->fetchFilesAction = $fetchFilesAction;
        $this->fetchFoldersAction = $fetchFoldersAction;
        $this->swapImageAction = $swapImageAction;
    }

    public function createFolder(string $parentId, string $name): MediaLibraryFolder
    {
        return $this->manageFolderAction->createFolder(
            $parentId,
            $name,
        );
    }

    public function moveFolder($folderId, string $parentId): MediaLibraryFolder
    {
        return $this->manageFolderAction->moveFolder(
            $folderId,
            $parentId,
        );
    }

    public function updateFolder($folderId, array $attributes): void
    {
        $this->manageFolderAction->updateFolder(
            $folderId,
            $attributes,
        );
    }

    public function dropItems(array $targetIds): void
    {
        $this->manageFolderAction->dropItems($targetIds);
    }

    public function getInstanceFolderItem($instanceId): MediaLibraryFolder
    {
        return $this->fetchFoldersAction->getInstanceFolderItem($instanceId);
    }

    public function getFolderItem($folderId): MediaLibraryFolder
    {
        return $this->fetchFoldersAction->getFolderItem(
            $folderId,
        );
    }

    public function getFolderList(
        MediaLibraryFolder $folderItem,
        User $user,
        int $indexMode = MediaLibraryIndexMode::USER,
        ?string $keyword = '',
    ): EloquentCollection {
        return $this->fetchFoldersAction->getFolderList($folderItem, $user, $indexMode, $keyword);
    }

    public function getChildHasFileCount(MediaLibraryFolder $parentFolderItem): int
    {
        return $this->fetchFoldersAction->getChildHasFileCount(
            $parentFolderItem,
        );
    }

    public function getFolderPath(MediaLibraryFolder $folderItem): array
    {
        return $this->fetchFoldersAction->getFolderPath(
            $folderItem,
        );
    }

    public function getMediaLibraryFileList(MediaLibraryFolder $folderItem, array $requestAttributes, User $currentUser): LengthAwarePaginator
    {
        return $this->fetchFilesAction->getMediaLibraryFileList(
            $folderItem,
            $requestAttributes,
            $currentUser,
        );
    }

    public function getMediaLibraryFileItem($mediaLibraryFileId, User $currentUser): MediaLibraryFile
    {
        return $this->fetchFilesAction->getMediaLibraryFileItem(
            $mediaLibraryFileId,
            $currentUser,
        );
    }

    public function updateFile($mediaLibraryFileId, array $attributes, User $currentUser): void
    {
        $this->manageFileAction->updateFile(
            $mediaLibraryFileId,
            $attributes,
            $currentUser,
        );
    }

    public function uploadModifyFile(UploadedFile $uploadFile, MediaLibraryFile $mediaLibraryFile): File
    {
        return $this->manageFileAction->uploadModifyFile(
            $uploadFile,
            $mediaLibraryFile,
        );
    }

    public function storeMediaLibraryFile(UploadedFile $uploadFile, array $args, User $user, bool $force = false): MediaLibraryFile
    {
        return $this->manageFileAction->storeMediaLibraryFile(
            $uploadFile,
            $args,
            $user,
            $force
        );
    }

    public function uploadMediaLibraryFile(UploadedFile $uploadFile, array $attributes, User $user): MediaLibraryFile
    {
        return $this->manageFileAction->uploadMediaLibraryFile(
            $uploadFile,
            $attributes,
            $user,
        );
    }

    public function moveMediaLibraryFile(string $folderId, array $fileIds): void
    {
        $this->manageFileAction->moveMediaLibraryFile(
            $folderId,
            $fileIds,
        );
    }

    public function swapImageFile(MediaLibraryFile $mediaLibraryFile, File $newFile): void
    {
        $this->swapImageAction->execute(
            $mediaLibraryFile,
            $newFile,
        );
    }
}
