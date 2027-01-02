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
use XeSite;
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

    public function attach(string $fileableId, File $file, ?string $editorInstance = ''): void
    {
        $file->getConnection()->table($file->getFileableTable())->insert([
            'file_id' => $file->getKey(),
            'fileable_id' => $fileableId,
            'site_key' => $file->site_key,
            'editor_instance_id' => $editorInstance,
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

    public function sync(string $fileableId, array $fileIds, ?string $editorInstance = null): array
    {
        $files = $this->fileRepository->fetchIn($fileIds)->getDictionary();

        if ($editorInstance !== null && $files !== []) {
            $site = XeSite::getCurrentSiteKey();

            foreach ($files as $file) {
                if (! $file->belongsToSite($site)) {
                    throw new \Illuminate\Auth\Access\AuthorizationException;
                }
            }
        }
        $attachedFilesById = ($editorInstance === null
            ? $this->fileRepository->fetchByFileable($fileableId)
            : $this->fileRepository->fetchAttachmentLinks($fileableId))->getDictionary();

        foreach ($fileIds as $fileId) {
            $file = $files[$fileId] ?? null;

            if ($file === null) {
                continue;
            }

            unset($files[$fileId]);

            if (isset($attachedFilesById[$fileId])) {
                $link = $attachedFilesById[$fileId];

                if ($editorInstance !== null && $link->getAttribute('attachment_editor') === null
                    && FileRepository::belongsToEditor($link, $editorInstance)) {
                    $link->getConnection()->table($link->getFileableTable())
                        ->where('fileable_id', $fileableId)->where('file_id', $fileId)
                        ->whereNull('editor_instance_id')->update(['editor_instance_id' => $editorInstance]);
                }
                unset($attachedFilesById[$fileId]);
            } else {
                $this->attach($fileableId, $file, $editorInstance);
            }
        }

        $filesToDelete = [];

        foreach ($attachedFilesById as $attachedFile) {
            if ($editorInstance !== null && ! FileRepository::belongsToEditor($attachedFile, $editorInstance)) {
                continue;
            }
            $detachedFile = $this->detach($fileableId, $attachedFile, remove: true);

            if ($detachedFile !== null) {
                $filesToDelete[] = $detachedFile;
            }
        }

        return $filesToDelete;
    }
}
