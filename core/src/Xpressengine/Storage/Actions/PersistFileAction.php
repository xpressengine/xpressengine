<?php

/**
 * Class PersistFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Actions;

use RuntimeException;
use Symfony\Component\HttpFoundation\File\File as BaseFile;
use Throwable;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Storage\Exceptions\WritingFailException;
use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Values\PendingStorageFile;
use Xpressengine\Storage\Values\StoragePlacement;
use Xpressengine\User\UserInterface;

/**
 * Class PersistFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class PersistFileAction
{
    public function __construct(
        private FileRepository $fileRepository,
        private FilesystemHandler $filesystemHandler,
        private Keygen $keyGenerator,
        private ValidateUploadAction $validateUploadAction,
    ) {
    }

    public function persist(
        PendingStorageFile $pendingFile,
        StoragePlacement $storagePlacement,
        BaseFile $sourceFile,
        UserInterface $fileOwner,
    ): File {
        $this->validateUploadAction->assertStorable($pendingFile->filename, $pendingFile->mime);
        $fileId = $this->keyGenerator->generate();
        $storageDirectory = $this->buildStorageDirectory($fileId, $storagePlacement->basePath);
        $storageDisk = $this->resolveStorageDisk($storagePlacement, $sourceFile);
        $storagePathname = $storageDirectory.'/'.$pendingFile->filename;

        try {
            $fileStored = $this->filesystemHandler->store(
                $pendingFile->content,
                $storagePathname,
                $storageDisk,
                $storagePlacement->options,
            );
        } catch (Throwable $exception) {
            throw new WritingFailException(previous: $exception);
        }

        if ($fileStored === false) {
            throw new WritingFailException();
        }

        $attributes = [
            'user_id' => $fileOwner->getId(),
            'disk' => $storageDisk,
            'path' => $storageDirectory,
            'filename' => $pendingFile->filename,
            'clientname' => $pendingFile->clientName,
            'mime' => $pendingFile->mime,
            'size' => $pendingFile->size,
            'origin_id' => $pendingFile->originFileId,
        ];

        try {
            $file = $this->fileRepository->create($attributes, $fileId);
        } catch (Throwable $exception) {
            $this->discardWrite($attributes);

            throw $exception;
        }

        // 썸네일도 원본과 같은 트랜잭션에서 저장된다. 롤백 시 최초 기록한 경로만 정리한다.
        if ($file->wasRecentlyCreated) {
            $connection = $file->getConnection();

            if ($connection->transactionLevel() > 0) {
                $connection->afterRollBack(fn () => $this->discardWrite($attributes));
            }
        }

        return $file;
    }

    private function discardWrite(array $attributes): void
    {
        try {
            $file = new File($attributes);

            if (! $this->filesystemHandler->delete($file)) {
                report(new RuntimeException('Failed to remove unregistered file: '.$file->getPathname()));
            }
        } catch (Throwable $cleanupError) {
            report($cleanupError);
        }
    }

    private function resolveStorageDisk(StoragePlacement $storagePlacement, BaseFile $sourceFile): string
    {
        if (filled($storagePlacement->diskName)) {
            return $storagePlacement->diskName;
        }

        return $storagePlacement->distributor->allot($sourceFile);
    }

    private function buildStorageDirectory(string $fileId, string $basePath): string
    {
        $shardDirectory = substr($fileId, 0, 2).'/'.substr($fileId, 2);
        $basePath = trim($basePath, '/');

        return ($basePath === '' ? '' : $basePath.'/').$shardDirectory;
    }
}
