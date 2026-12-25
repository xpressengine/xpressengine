<?php

/**
 * Class MediaLibraryFolderBuilder
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Models\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Models\Builders;

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;

/**
 * Class MediaLibraryFolderBuilder
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Models\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryFolderBuilder extends Builder
{
    public function whereSiteKey(string $siteKey): self
    {
        return $this->where('site_key', '=', $siteKey);
    }

    public function whereCurrentSite(): self
    {
        return $this->whereSiteKey($this->currentSiteKey());
    }

    public function existsChildNamed(string $parentFolderId, string $name, string $exceptFolderId): bool
    {
        return $this->where([
            [
                'id',
                '<>',
                $exceptFolderId,
            ], [
                'parent_id',
                '=',
                $parentFolderId,
            ], [
                'name',
                '=',
                $name,
            ],
        ])->exists();
    }

    public function whereRoot(): self
    {
        return $this->where(function (Builder $query): void {
            $query->where(function (Builder $rootParentQuery): void {
                $rootParentQuery->whereNull('parent_id')->orWhere('parent_id', '=', '');
            });

            $query->where('name', '=', '/');
        });
    }

    public function root(): ?MediaLibraryFolder
    {
        $rootFolderItem = $this->whereRoot()->first();

        return $rootFolderItem instanceof MediaLibraryFolder ? $rootFolderItem : null;
    }

    public function whereNameContains(string $keyword): self
    {
        $escapedKeyword = str_replace([
            '!',
            '%',
            '_',
        ], [
            '!!',
            '!%',
            '!_',
        ], $keyword);

        return $this->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escapedKeyword.'%']);
    }

    private function currentSiteKey(): string
    {
        $siteKey = trim((string) XeSite::getCurrentSiteKey());

        if ($siteKey !== '') {
            return $siteKey;
        }

        throw new RuntimeException('Current media library site key could not be resolved.');
    }
}
