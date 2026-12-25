<?php

/**
 * Class StoreUploadedFileAction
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

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Storage\Exceptions\WritingFailException;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Support\StorageFilename;
use Xpressengine\Storage\Support\UploadedFilename;
use Xpressengine\Storage\Values\PendingStorageFile;
use Xpressengine\Storage\Values\StoragePlacement;
use Xpressengine\User\UserInterface;

/**
 * Class StoreUploadedFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class StoreUploadedFileAction
{
    public function __construct(
        private PersistFileAction $persistFileAction,
    ) {
    }

    public function store(
        UploadedFile $uploadedFile,
        StoragePlacement $storagePlacement,
        UserInterface $user,
        ?string $storedFilename = null,
    ): File {
        $resolvedFilename = $this->resolveStoredFilename($uploadedFile, $storedFilename);
        $resolvedMimeType = (string) $uploadedFile->getMimeType();
        $uploadedContent = file_get_contents($uploadedFile->getPathname());

        if ($uploadedContent === false) {
            throw new WritingFailException();
        }

        $pendingFile = PendingStorageFile::make(
            content: $uploadedContent,
            filename: $resolvedFilename,
            clientName: UploadedFilename::clientName($uploadedFile),
            mime: $resolvedMimeType,
            size: (int) $uploadedFile->getSize(),
        );

        return $this->persistFileAction->persist(
            $pendingFile,
            $storagePlacement,
            $uploadedFile,
            $user
        );
    }

    private function resolveStoredFilename(UploadedFile $uploadedFile, ?string $storedFilename = null): string
    {
        if ($storedFilename !== null) {
            return StorageFilename::ensureSafe($storedFilename);
        }

        return UploadedFilename::storedName($uploadedFile);
    }
}
