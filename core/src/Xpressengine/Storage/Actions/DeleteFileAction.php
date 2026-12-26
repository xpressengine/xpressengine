<?php

/**
 * Class DeleteFileAction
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

use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;

/**
 * Class DeleteFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class DeleteFileAction
{
    public function __construct(
        private FileRepository $fileRepository,
        private FilesystemHandler $filesystemHandler,
    ) {
    }

    public function delete(File $file, ?callable $deleteDerived = null): bool
    {
        $connection = $file->getConnection();

        return $connection->transaction(function () use ($file, $connection, $deleteDerived): bool {
            if ($file->origin_id === null) {
                $deleteDerived ??= $this->delete(...);

                foreach ($file->getRawDerives() as $child) {
                    $deleteDerived($child);
                }
            }

            $connection->table($file->getFileableTable())->where(
                'file_id',
                '=',
                $file->id,
            )->delete();
            $deleted = $this->fileRepository->delete($file);

            if ($deleted) {
                $connection->afterCommit(fn () => $this->filesystemHandler->delete($file));
            }

            return $deleted;
        });
    }
}
