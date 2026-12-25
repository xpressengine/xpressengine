<?php

/**
 * Class RoundRobinDistributor
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Distributors
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Distributors;

use Symfony\Component\HttpFoundation\File\File as BaseFile;
use Xpressengine\Storage\Distributors\Constructs\Distributor;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Stores\FilesystemConfigStore;

/**
 * Class RoundRobinDistributor
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Distributors
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RoundRobinDistributor implements Distributor
{
    protected FilesystemConfigStore $filesystemConfigStore;

    protected FileRepository $fileRepository;

    public function __construct(
        FilesystemConfigStore $filesystemConfigStore,
        FileRepository $fileRepository,
    ) {
        $this->filesystemConfigStore = $filesystemConfigStore;
        $this->fileRepository = $fileRepository;
    }

    public static function fromFilesystemConfigStore(
        FilesystemConfigStore $filesystemConfigStore,
        FileRepository $fileRepository,
    ): self {
        return new self($filesystemConfigStore, $fileRepository);
    }

    public function allot(BaseFile $file): string
    {
        if (! $this->isDivisionEnabled()) {
            return $this->defaultDisk();
        }

        $lastFileRecord = $this->findLatestFileRecord();
        $divisionDisks = $this->divisionDisks();

        if ($lastFileRecord === null) {
            return $divisionDisks[0];
        }

        return $this->nextDiskAfter(
            (string) $lastFileRecord->disk,
        );
    }

    private function findLatestFileRecord(): ?File
    {
        return $this->fileRepository->latestStoredFile();
    }

    private function nextDiskAfter(string $lastDiskName): string
    {
        $disks = $this->divisionDisks();

        $nextDiskIndex = array_search($lastDiskName, $disks);
        $nextDiskIndex = ++$nextDiskIndex > count($disks) - 1 ? 0 : $nextDiskIndex;

        return $disks[$nextDiskIndex];
    }

    private function isDivisionEnabled(): bool
    {
        return $this->filesystemConfigStore->isDivisionEnabled();
    }

    private function divisionDisks(): array
    {
        return $this->filesystemConfigStore->divisionDisks();
    }

    private function defaultDisk(): string
    {
        return $this->filesystemConfigStore->defaultDisk();
    }
}
