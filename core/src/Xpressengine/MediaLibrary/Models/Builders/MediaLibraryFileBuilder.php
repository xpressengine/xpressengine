<?php

/**
 * Class MediaLibraryFileBuilder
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
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use RuntimeException;
use Xpressengine\MediaLibrary\Consts\MediaLibraryFileOrderType;
use Xpressengine\MediaLibrary\Consts\MediaLibraryIndexMode;
use Xpressengine\User\UserInterface;

/**
 * Class MediaLibraryFileBuilder
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Models\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryFileBuilder extends Builder
{
    public const array SEARCHABLE_COLUMNS = [
        'title',
        'caption',
        'alt_text',
        'description',
    ];

    public function whereTitleFilled(): self
    {
        return $this->whereNotNull('media_library_files.title')->where(
            'media_library_files.title',
            '<>',
            '',
        );
    }

    public function whereSiteKey(string $siteKey): self
    {
        return $this->where('media_library_files.site_key', '=', $siteKey);
    }

    public function whereCurrentSite(): self
    {
        return $this->whereSiteKey($this->currentSiteKey());
    }

    public function applyFilterConditions(array $attributes, ?string $currentUserId = null): self
    {
        /** @var Authenticatable&UserInterface $user */
        $user = Auth::authenticate();

        if (! $user->isAdmin() || (int) ($attributes['index_mode'] ?? 0) !== MediaLibraryIndexMode::ADMIN) {
            $this->where(
                'media_library_files.user_id',
                '=',
                $user->isAdmin() ? $currentUserId : $user->getId(),
            );
        }
        $site = $this->currentSiteKey();
        $this->whereHas(
            'file',
            function (Builder $query) use ($site): void {
                $query->where('files.site_key', '=', $site);
            },
        );

        if (isset($attributes['folder_id'])) {
            $this->where('media_library_files.folder_id', '=', $attributes['folder_id']);
        }

        if (isset($attributes['startDate'])) {
            $this->where(
                'media_library_files.updated_at',
                '>=',
                date(
                    'Y-m-d',
                    strtotime((string) $attributes['startDate']),
                ),
            );
        }

        if (isset($attributes['endDate'])) {
            $this->where(
                'media_library_files.updated_at',
                '<=',
                date(
                    'Y-m-d',
                    strtotime((string) $attributes['endDate']),
                ),
            );
        }

        if (isset($attributes['keyword'])) {
            $keyword = (string) $attributes['keyword'];

            if (isset($attributes['target'])) {
                $this->whereSearchTarget((string) $attributes['target'], $keyword);
            } else {
                $this->whereSearchKeyword($keyword);
            }
        }

        if (isset($attributes['mime']) && is_array($attributes['mime'])) {
            $this->whereHas(
                'file',
                function (Builder $query) use ($attributes): void {
                    $query->where(function (Builder $query) use ($attributes): void {
                        foreach ($attributes['mime'] as $mime) {
                            $query->orWhere('files.mime', 'like', (string) $mime);
                        }
                    });
                },
            );
        }

        return $this;
    }

    public function applyOrderConditions(?string $orderType): self
    {
        $resolvedOrderType = $orderType !== null ? (int) $orderType : MediaLibraryFileOrderType::UPDATED_DESC;

        return match ($resolvedOrderType) {
            MediaLibraryFileOrderType::CREATED_DESC => $this->orderBy(
                'media_library_files.created_at',
                'desc',
            ),
            MediaLibraryFileOrderType::TITLE_ASC => $this->orderBy(
                'media_library_files.title',
                'asc',
            ),
            MediaLibraryFileOrderType::FILE_SIZE_DESC => $this->select('media_library_files.*')->with('file')
                ->join('files', 'files.id', '=', 'media_library_files.file_id')->orderBy('files.size', 'desc'),
            MediaLibraryFileOrderType::USER_NAME_ASC => $this->select('media_library_files.*')->with('user')
                ->join('user', 'user.id', '=', 'media_library_files.user_id')->orderBy('user.display_name', 'asc'),
            default => $this->orderBy('media_library_files.updated_at', 'desc'),
        };
    }

    public function whereSearchKeyword(string $keyword): self
    {
        return $this->where(function (Builder $query) use ($keyword): void {
            foreach (self::SEARCHABLE_COLUMNS as $column) {
                $query->orWhere(function (Builder $nested) use ($column, $keyword): void {
                    $nested->whereColumnContains($column, $keyword);
                });
            }
        });
    }

    public function whereSearchTarget(string $target, string $keyword): self
    {
        return $this->whereColumnContains($target, $keyword);
    }

    public function existsSiblingTitled(string $folderId, string $title, string $exceptFileId): bool
    {
        return $this->where([
            [
                'media_library_files.id',
                '<>',
                $exceptFileId,
            ],
            [
                'media_library_files.folder_id',
                '=',
                $folderId,
            ],
            [
                'media_library_files.title',
                '=',
                $title,
            ],
        ])->exists();
    }

    public function whereColumnContains(string $column, string $keyword): self
    {
        $this->assertSearchableColumn($column);
        $escaped = str_replace([
            '!',
            '%',
            '_',
        ], [
            '!!',
            '!%',
            '!_',
        ], $keyword);
        $column = $this->getQuery()->getGrammar()->wrap($this->getModel()->qualifyColumn($column));

        return $this->whereRaw($column." LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
    }

    private function assertSearchableColumn(string $column): void
    {
        if (in_array($column, self::SEARCHABLE_COLUMNS, true)) {
            return;
        }

        throw new InvalidArgumentException(sprintf(
            'Unsupported media library search target [%s].',
            $column,
        ));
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
