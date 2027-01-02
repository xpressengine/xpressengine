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

use Illuminate\Database\UniqueConstraintViolationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\File as BaseFile;
use Throwable;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Storage\Exceptions\StoragePathCollisionException;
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
        $storageDisk = $this->resolveStorageDisk($storagePlacement, $sourceFile);
        $connection = $this->fileRepository->getConnection();
        $attributes = [
            'user_id' => $fileOwner->getId(),
            'disk' => $storageDisk,
            'filename' => $pendingFile->filename,
            'clientname' => $pendingFile->clientName,
            'mime' => $pendingFile->mime,
            'size' => $pendingFile->size,
            'origin_id' => $pendingFile->originFileId,
        ];

        for ($attempt = 1; ; $attempt++) {
            $fileId = $this->keyGenerator->generate();
            $attributes['path'] = $this->buildStorageDirectory($fileId, $storagePlacement->basePath);

            try {
                return $connection->transaction(function () use ($attributes, $fileId, $pendingFile, $storagePlacement, $connection) {
                    $file = $this->fileRepository->create($attributes, $fileId);

                    try {
                        $stored = $this->filesystemHandler->storeExclusive(
                            $pendingFile->content,
                            $attributes['path'].'/'.$pendingFile->filename,
                            $attributes['disk'],
                            $storagePlacement->options,
                        );
                    } catch (Throwable $exception) {
                        throw new WritingFailException(previous: $exception);
                    }

                    if ($stored === null) {
                        throw new StoragePathCollisionException;
                    }

                    if (! $stored) {
                        throw new WritingFailException;
                    }

                    $connection->afterRollBack(function () use ($attributes): void {
                        $this->discardWrite($attributes);
                    });

                    return $file;
                });
            } catch (UniqueConstraintViolationException|StoragePathCollisionException $collision) {
                if ($attempt === 3) {
                    throw new WritingFailException(previous: $collision);
                }
            }
        }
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
