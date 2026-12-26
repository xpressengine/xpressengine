<?php

/**
 * Class ManageFileAction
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
use App\Facades\XeStorage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Media\MediaManager;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFileException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFileRepository;
use Xpressengine\Permission\Instance;
use Xpressengine\Storage\Models\File;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Models\User;

/**
 * Class ManageFileAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ManageFileAction
{
    private const array UPDATABLE_FILE_ATTRIBUTES = [
        'title',
        'caption',
        'alt_text',
        'description',
    ];

    private const string STORAGE_PATH_MEDIA_LIBRARY = 'public/media_library';

    private const string STORAGE_PATH_MEDIA_LIBRARY_MODIFY = 'public/media_library/modify';

    private const string STORAGE_GROUP_MEDIA = 'media';

    public function __construct(
        private readonly MediaLibraryFileRepository $fileRepository,
        private readonly MediaManager $mediaManager,
        private readonly FetchFoldersAction $fetchFoldersAction,
        private readonly FetchFilesAction $fetchFilesAction,
        private readonly ValidateUploadAction $validateUploadAction,
    ) {
    }

    public function updateFile($mediaLibraryFileId, array $attributes, User $currentUser): void
    {
        $file = $this->fetchFilesAction->getFileForUpdate(
            (string) $mediaLibraryFileId,
            $currentUser,
        );
        $this->fileRepository->update(
            $file,
            Arr::only($attributes, self::UPDATABLE_FILE_ATTRIBUTES),
        );
    }

    public function uploadModifyFile(UploadedFile $uploadFile, MediaLibraryFile $mediaLibraryFile): File
    {
        $item = $this->fetchFilesAction->getFileForUpdate(
            (string) $mediaLibraryFile->getKey(),
            Auth::authenticate(),
        );
        $this->assertValidUploadFile($uploadFile);
        $file = XeStorage::upload(
            $uploadFile,
            self::STORAGE_PATH_MEDIA_LIBRARY_MODIFY,
            null,
            self::STORAGE_GROUP_MEDIA,
        );

        try {
            XeStorage::bind($item->getKey(), $file);
        } catch (Throwable $error) {
            $this->cleanup($file);

            throw $error;
        }

        return $file;
    }

    public function storeMediaLibraryFile(
        UploadedFile $uploadFile,
        array $arguments,
        User $user,
        bool $force = false,
    ): MediaLibraryFile {
        $this->assertValidUploadFile($uploadFile);
        $folder = $this->resolveTargetFolderItem($arguments);
        $storedFile = XeStorage::upload(
            $uploadFile,
            self::STORAGE_PATH_MEDIA_LIBRARY,
            null,
            self::STORAGE_GROUP_MEDIA,
            null,
            [],
            $force,
        );

        try {
            if ($this->mediaManager->is($storedFile) === true) {
                $media = $this->mediaManager->make($storedFile);
                $this->mediaManager->createThumbnails($media);
            }
            $item = $this->fileRepository->storeItem([
                'file_id' => $storedFile->getKey(),
                'folder_id' => $folder->getKey(),
                'user_id' => $user->getId(),
                'title' => (string) $storedFile->clientname,
                'ext' => $uploadFile->getClientOriginalExtension() ?: pathinfo(
                    $storedFile->clientname,
                    PATHINFO_EXTENSION,
                ),
            ]);
            XeStorage::bind($item->getKey(), $storedFile);
            $this->fileRepository->applyVisibleAttributes($item);

            return $item;
        } catch (Throwable $error) {
            $this->cleanup($storedFile);

            throw $error;
        }
    }

    public function uploadMediaLibraryFile(UploadedFile $uploadFile, array $attributes, User $user): MediaLibraryFile
    {
        return XeDB::transaction(
            fn (): MediaLibraryFile => $this->storeMediaLibraryFile(
                $uploadFile,
                $attributes,
                $user,
            ),
        );
    }

    public function moveMediaLibraryFile(string $folderId, array $fileIds): void
    {
        $folder = $this->fetchFoldersAction->getFolderItem($folderId);
        $files = [];

        foreach ($this->targetIds($fileIds) as $id) {
            $files[] = $this->fetchFilesAction->getFileForUpdate($id, Auth::authenticate());
        }
        XeDB::transaction(function () use ($folder, $files): void {
            foreach ($files as $file) {
                $this->fileRepository->update($file, ['folder_id' => $folder->getKey()]);
            }
        });
    }

    private function cleanup(File $file): void
    {
        try {
            XeStorage::delete($file);
        } catch (Throwable $cleanupError) {
            report($cleanupError);
        }
    }

    private function resolveTargetFolderItem(array $args): MediaLibraryFolder
    {
        if ($instanceId = Arr::get($args, 'instance_id')) {
            if (
                ! is_string($instanceId)
                || Gate::denies(
                    'upload',
                    new Instance(app(EditorHandler::class)->getPermKey($instanceId)),
                )
                || ! app(EditorHandler::class)->get($instanceId)->getConfig()->get(
                    'uploadActive',
                    true,
                )
            ) {
                throw new AccessDeniedHttpException;
            }

            return $this->fetchFoldersAction->getInstanceFolderItem($instanceId);
        }

        return $this->fetchFoldersAction->getFolderItem(Arr::get($args, 'folder_id', ''));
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

    private function assertValidUploadFile(UploadedFile $uploadFile): void
    {
        $validationFailure = $this->validateUploadAction->validate($uploadFile);

        if ($validationFailure === null) {
            return;
        }

        throw new HttpException(
            statusCode: $validationFailure['statusCode'],
            message: xe_trans($validationFailure['messageKey'], $validationFailure['parameters']),
        );
    }
}
