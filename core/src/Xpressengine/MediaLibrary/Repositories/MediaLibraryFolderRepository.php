<?php

/**
 * Class MediaLibraryFolderRepository
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Xpressengine\MediaLibrary\Exceptions\NotExistRootFolderException;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFolderBuilder;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;

/**
 * Class MediaLibraryFolderRepository
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryFolderRepository
{
    public function storeItem(array $attributes): MediaLibraryFolder
    {
        $folderItem = $this->createModel();

        $folderItem->fill($attributes);
        $folderItem->save();

        $generatedName = $this->generateAvailableName(
            $folderItem,
        );

        if ($folderItem->name !== $generatedName) {
            $folderItem->name = $generatedName;
            $folderItem->save();
        }

        return $folderItem;
    }

    public function update(MediaLibraryFolder $folderItem, array $data = []): MediaLibraryFolder
    {
        $folderItem->update($data);

        $data['name'] = $this->generateAvailableName($folderItem);

        if ($folderItem->name !== $data['name']) {
            $folderItem->name = $data['name'];
            $folderItem->update($data);
        }

        return $folderItem;
    }

    public function generateAvailableName(MediaLibraryFolder $folderItem): string
    {
        $hasDuplicateName = $this->newScopedQuery()->existsChildNamed(
            (string) $folderItem->parent_id,
            (string) $folderItem->name,
            $folderItem->getKey(),
        );

        if (! $hasDuplicateName) {
            return (string) $folderItem->name;
        }

        $increment = 0;

        while ($this->checkExistName($folderItem, $increment)) {
            $increment++;
        }

        return $this->attachNameIncrement(
            (string) $folderItem->name,
            $increment,
        );
    }

    public function getRootFolderItem(): MediaLibraryFolder
    {
        $rootFolderItem = $this->newScopedQuery()->root();

        if (! $rootFolderItem instanceof MediaLibraryFolder) {
            throw new NotExistRootFolderException(statusCode: 404);
        }

        return $rootFolderItem;
    }

    /**
     * @return Collection<int, MediaLibraryFolder>
     */
    public function getFolderItems(?string $keyword = null): Collection
    {
        $query = $this->newScopedQuery();

        if (filled($keyword)) {
            $query = $query->whereNameContains($keyword);
        }

        /** @var Collection<int, MediaLibraryFolder> $folderItems */
        $folderItems = $query->get();

        return $folderItems;
    }

    public function findById($folderId): ?MediaLibraryFolder
    {
        $folderItem = $this->newScopedQuery()->find($folderId);

        return $folderItem instanceof MediaLibraryFolder
            ? $folderItem
            : null;
    }

    public function findChildByName(string $parentFolderId, string $name): ?MediaLibraryFolder
    {
        $folderItem = $this->newScopedQuery()->where([
            ['parent_id', '=', $parentFolderId],
            ['name', '=', $name],
        ])->first();

        return $folderItem instanceof MediaLibraryFolder
            ? $folderItem
            : null;
    }

    public function delete(MediaLibraryFolder $folderItem): ?bool
    {
        return $folderItem->delete();
    }

    private function checkExistName(MediaLibraryFolder $folderItem, int $increment): bool
    {
        $candidateName = $this->attachNameIncrement(
            (string) $folderItem->name,
            $increment,
        );

        return $this->newScopedQuery()->existsChildNamed(
            (string) $folderItem->parent_id,
            $candidateName,
            $folderItem->getKey(),
        );
    }

    private function attachNameIncrement(string $name, int $increment): string
    {
        if ($increment > 0) {
            $name .= ' ('.$increment.')';
        }

        return $name;
    }

    private function createModel(): MediaLibraryFolder
    {
        return new MediaLibraryFolder;
    }

    private function newQuery(): MediaLibraryFolderBuilder
    {
        return $this->createModel()->newQuery();
    }

    private function newScopedQuery(): MediaLibraryFolderBuilder
    {
        return $this->newQuery()->whereCurrentSite();
    }
}
