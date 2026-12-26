<?php

/**
 * Class FetchFoldersAction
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

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Xpressengine\Config\ConfigManager;
use Xpressengine\MediaLibrary\Consts\MediaLibraryIndexMode;
use Xpressengine\MediaLibrary\Exceptions\NotFoundFolderException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\MediaLibrary\Repositories\MediaLibraryFolderRepository;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\Tree\NodePositionTrait;
use Xpressengine\User\Models\User;

/**
 * Class FetchFoldersAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FetchFoldersAction
{
    use NodePositionTrait;

    public function __construct(
        private readonly MediaLibraryFolderRepository $folderRepository,
    ) {
    }

    public function getFolderItem($folderId): MediaLibraryFolder
    {
        if ($folderId === '' || $folderId === null) {
            $folder = $this->folderRepository->getRootFolderItem();
        } else {
            $folder = is_string($folderId) ? $this->folderRepository->findById($folderId) : null;
        }

        if (
            ! $folder instanceof MediaLibraryFolder
            || $folder->site_key !== XeSite::getCurrentSiteKey()
        ) {
            throw new NotFoundFolderException(statusCode: 404);
        }
        /** @var User $user */
        $user = Auth::authenticate();

        if (
            ! $user->isAdmin()
            && (
                ! in_array($folder->parent_id, [null, ''], true)
                || $folder->name !== '/'
            )
        ) {
            throw new NotFoundFolderException(statusCode: 404);
        }

        return $folder;
    }

    public function getInstanceFolderItem($instanceId): MediaLibraryFolder
    {
        $root = $this->folderRepository->getRootFolderItem();
        $menuItem = app(MenuHandler::class)->items()->find($instanceId);

        if ($menuItem !== null) {
            if ($menuItem->site_key !== XeSite::getCurrentSiteKey()) {
                throw new NotFoundFolderException(statusCode: 404);
            }

            return $this->findOrCreateInstanceFolderItem($root, $menuItem['type']);
        }

        if (app(ConfigManager::class)->get('comment.'.$instanceId) !== null) {
            return $this->findOrCreateInstanceFolderItem($root, 'comment');
        }

        return $root;
    }

    public function getFolderList(
        MediaLibraryFolder $folderItem,
        User $user,
        int $indexMode,
        ?string $keyword = '',
    ): EloquentCollection {
        if (! $user->isAdmin() || ! MediaLibraryIndexMode::isAdmin($indexMode)) {
            return new EloquentCollection;
        }

        $this->assertSite($folderItem);

        if (blank($keyword)) {
            $folderList = $folderItem->getChildren();
        } else {
            $folderList = $this->folderRepository->getFolderItems($keyword);
        }

        foreach ($folderList as $childFolderItem) {
            $this->assertSite($childFolderItem);
            $childFolderItem->setAttribute(
                'file_count',
                $this->getChildHasFileCount($childFolderItem),
            );
        }

        return $folderList;
    }

    public function getChildHasFileCount(MediaLibraryFolder $parentFolderItem): int
    {
        /** @var User $user */
        $user = Auth::authenticate();

        if (! $user->isAdmin()) {
            throw new AccessDeniedHttpException;
        }

        $this->assertSite($parentFolderItem);
        $count = MediaLibraryFile::query()->whereCurrentSite()->where(
            'folder_id',
            $parentFolderItem->getKey(),
        )->count();

        foreach ($parentFolderItem->getChildren() as $child) {
            $count += $this->getChildHasFileCount($child);
        }

        return $count;
    }

    public function getFolderPath(MediaLibraryFolder $folderItem): array
    {
        $this->assertSite($folderItem);
        $paths = [];
        $ancestors = $folderItem->ancestors(false)->where('site_key', XeSite::getCurrentSiteKey())
            ->orderBy($folderItem->getDepthName())->get();

        foreach ($ancestors->reverse() as $ancestor) {
            $paths[] = [
                'id' => $ancestor->getKey(),
                'name' => (string) $ancestor->getAttribute('name'),
            ];
        }

        return $paths;
    }

    private function assertSite(MediaLibraryFolder $folder): void
    {
        if ($folder->site_key !== XeSite::getCurrentSiteKey()) {
            throw new NotFoundFolderException(statusCode: 404);
        }
    }

    private function findOrCreateInstanceFolderItem(
        MediaLibraryFolder $rootFolderItem,
        string $folderTitle,
    ): MediaLibraryFolder {
        $this->assertSite($rootFolderItem);
        $childFolderItem = $this->folderRepository->findChildByName(
            (string) $rootFolderItem->getKey(),
            $folderTitle,
        );

        if ($childFolderItem instanceof MediaLibraryFolder) {
            return $childFolderItem;
        }

        return $this->storeInstanceFolderItem($rootFolderItem, $folderTitle);
    }

    private function storeInstanceFolderItem(
        MediaLibraryFolder $parentFolderItem,
        string $folderTitle,
    ): MediaLibraryFolder {
        $folderItem = $this->folderRepository->storeItem([
            'parent_id' => $parentFolderItem->getKey(),
            'disk' => $parentFolderItem->getAttribute('disk'),
            'name' => $folderTitle,
            'ordering' => (MediaLibraryFolder::query()->whereCurrentSite()->where(
                'parent_id',
                $parentFolderItem->getKey(),
            )->max('ordering') ?? -1) + 1,
        ]);
        $folderItem->ancestors()->attach($folderItem->getKey(), [$folderItem->getDepthName() => 0]);
        $this->linkHierarchy($folderItem, $parentFolderItem);

        return $folderItem;
    }
}
