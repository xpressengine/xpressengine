<?php

/**
 * Class FileAttachmentAction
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

use Carbon\Carbon;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;

/**
 * Class FileAttachmentAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class FileAttachmentAction
{
    public function __construct(
        private FileRepository $fileRepository,
    ) {
    }

    public function attach(string $fileableId, File $file): void
    {
        $file->getConnection()->table($file->getFileableTable())->insert([
            'file_id' => $file->getKey(),
            'fileable_id' => $fileableId,
            'created_at' => Carbon::now(),
        ]);
        $this->fileRepository->increment($file, 'use_count');
    }

    public function detach(string $fileableId, File $file, bool $remove = false): ?File
    {
        $file->getConnection()->table($file->getFileableTable())
            ->where('file_id', '=', $file->getKey())->where('fileable_id', '=', $fileableId)->delete();

        if ($remove === true && $file->use_count - 1 < 1) {
            return $file;
        }

        $this->fileRepository->decrement($file, 'use_count');

        return null;
    }

    public function isAttached(string $fileableId, File $file): bool
    {
        return $file->getConnection()->table($file->getFileableTable())
            ->where('file_id', '=', $file->getKey())->where('fileable_id', '=', $fileableId)->first() !== null;
    }

    public function sync(string $fileableId, array $fileIds): array
    {
        $files = $this->fileRepository->fetchIn($fileIds)->getDictionary();
        $attachedFilesById = $this->fileRepository->fetchByFileable($fileableId)->getDictionary();

        foreach ($fileIds as $fileId) {
            $file = $files[$fileId] ?? null;

            if ($file === null) {
                continue;
            }

            unset($files[$fileId]);

            if (isset($attachedFilesById[$fileId])) {
                unset($attachedFilesById[$fileId]);
            } else {
                $this->attach($fileableId, $file);
            }
        }

        $filesToDelete = [];

        foreach ($attachedFilesById as $attachedFile) {
            $detachedFile = $this->detach($fileableId, $attachedFile, remove: true);

            if ($detachedFile !== null) {
                $filesToDelete[] = $detachedFile;
            }
        }

        return $filesToDelete;
    }
}
