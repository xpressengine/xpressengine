<?php

/**
 * Class Storage
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage;

use Illuminate\Support\Arr;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Xpressengine\Storage\Actions\DeleteFileAction;
use Xpressengine\Storage\Actions\DownloadFileAction;
use Xpressengine\Storage\Actions\FileAttachmentAction;
use Xpressengine\Storage\Actions\StoreUploadedFileAction;
use Xpressengine\Storage\Actions\ValidateUploadAction;
use Xpressengine\Storage\Actions\WriteFileAction;
use Xpressengine\Storage\Distributors\Constructs\Distributor;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository as StorageFileRepository;
use Xpressengine\Storage\Values\StoragePlacement;
use Xpressengine\Storage\Values\StoredFileContent;
use Xpressengine\User\UserInterface;

/**
 * Class Storage
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin \Xpressengine\Storage\Repositories\FileRepository
 */
class Storage
{
    protected StorageFileRepository $fileRepository;

    protected Distributor $distributor;

    protected ValidateUploadAction $validateUploadAction;

    protected StoreUploadedFileAction $storeUploadedFileAction;

    protected WriteFileAction $writeFileAction;

    protected DownloadFileAction $downloadFileAction;

    protected DeleteFileAction $deleteFileAction;

    protected FileAttachmentAction $fileAttachmentAction;

    public function __construct(
        StorageFileRepository $fileRepository,
        Distributor $distributor,
        ValidateUploadAction $validateUploadAction,
        StoreUploadedFileAction $storeUploadedFileAction,
        WriteFileAction $writeFileAction,
        DownloadFileAction $downloadFileAction,
        DeleteFileAction $deleteFileAction,
        FileAttachmentAction $fileAttachmentAction,
    ) {
        $this->fileRepository = $fileRepository;
        $this->distributor = $distributor;
        $this->validateUploadAction = $validateUploadAction;
        $this->storeUploadedFileAction = $storeUploadedFileAction;
        $this->writeFileAction = $writeFileAction;
        $this->downloadFileAction = $downloadFileAction;
        $this->deleteFileAction = $deleteFileAction;
        $this->fileAttachmentAction = $fileAttachmentAction;
    }

    public function __call(string $name, array $arguments): mixed
    {
        return call_user_func_array([$this->fileRepository, $name], $arguments);
    }

    public function find(
        string|int $id,
        array $columns = ['*'],
    ): ?File {
        return $this->fileRepository->find($id, $columns);
    }

    public function upload(
        UploadedFile $uploaded,
        string $path,
        ?string $name = null,
        ?string $disk = null,
        ?UserInterface $user = null,
        mixed $option = [],
        bool $force = false,
    ): File {
        $user = $user ?? auth()->guard()->user();

        $this->validateUploadFile(
            $uploaded,
            $force,
        );

        $storagePlacement = StoragePlacement::make(
            $this->distributor,
            $path,
            $disk,
            $option,
        );

        return $this->storeUploadedFileAction->store(
            $uploaded,
            $storagePlacement,
            $user,
            $name,
        );
    }

    public function create(
        string $content,
        string $path,
        string $name,
        ?string $disk = null,
        ?string $originId = null,
        ?UserInterface $user = null,
        mixed $option = [],
    ): File {
        $user = $user ?? auth()->guard()->user();

        $storagePlacement = StoragePlacement::make(
            $this->distributor,
            $path,
            $disk,
            $option,
        );

        return $this->writeFileAction->create(
            StoredFileContent::make($name, $content),
            $storagePlacement,
            $user,
            $originId,
        );
    }

    public function download(File $file, ?string $name = null): BinaryFileResponse
    {
        return $this->downloadFileAction->download($file, $name);
    }

    public function streamDownload(File $file, ?string $name = null): StreamedResponse
    {
        return $this->downloadFileAction->streamDownload($file, $name);
    }

    public function delete(File $file): bool
    {
        // Derived files must also pass through the media deletion interceptor.
        return $this->deleteFileAction->delete($file, $this->delete(...));
    }

    public function attach(string|int $fileableId, File $file): void
    {
        $this->fileAttachmentAction->attach(
            (string) $fileableId,
            $file,
        );
    }

    public function detach(string|int $fileableId, File $file, bool $remove = false): void
    {
        $detachedFile = $this->fileAttachmentAction->detach(
            (string) $fileableId,
            $file,
            $remove,
        );

        if ($detachedFile !== null) {
            $this->delete($detachedFile);
        }
    }

    public function sync(string|int $fileableId, array|string $fileIds = []): void
    {
        $this->syncAttachments((string) $fileableId, Arr::wrap($fileIds), null);
    }

    public function syncEditor(string $targetId, string $instanceId, array $fileIds): void
    {
        if ($instanceId === '') {
            throw new InvalidArgumentException('An editor instance is required.');
        }

        $this->syncAttachments($targetId, $fileIds, $instanceId);
    }

    public function isAttached(string|int $fileableId, File $file): bool
    {
        return $this->fileAttachmentAction->isAttached(
            (string) $fileableId,
            $file,
        );
    }

    public function detachAll(string|int $fileableId, bool $remove = false): void
    {
        $fileableKey = (string) $fileableId;

        $attachedFiles = $this->fileRepository->fetchByFileable(
            $fileableKey,
        );

        foreach ($attachedFiles as $file) {
            $this->detach($fileableKey, $file, $remove);
        }
    }

    public function bind(string|int $fileableId, File $file): void
    {
        $this->attach($fileableId, $file);
    }

    public function has(string|int $fileableId, File $file): bool
    {
        return $this->isAttached($fileableId, $file);
    }

    public function unBind(string|int $fileableId, File $file, bool $remove = false): void
    {
        $this->detach($fileableId, $file, $remove);
    }

    public function unBindAll(string|int $fileableId, bool $remove = false): void
    {
        $this->detachAll($fileableId, $remove);
    }

    protected function validateUploadFile(UploadedFile $uploadedFile, bool $force = false): void
    {
        $validationFailure = $this->validateUploadAction->validate(
            $uploadedFile,
            $force,
        );

        if ($validationFailure === null) {
            return;
        }

        throw new InvalidFileException(
            $validationFailure,
        );
    }

    private function syncAttachments(string $targetId, array $fileIds, ?string $instanceId): void
    {
        $detachedFilesToDelete = $this->fileAttachmentAction->sync($targetId, $fileIds, $instanceId);

        foreach ($detachedFilesToDelete as $detachedFileToDelete) {
            $this->delete($detachedFileToDelete);
        }
    }
}
