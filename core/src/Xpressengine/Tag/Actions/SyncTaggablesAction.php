<?php

/**
 * Class SyncTaggablesAction
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Actions;

use Closure;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use PDOException;
use Throwable;
use XeSite;
use Xpressengine\Tag\Exceptions\TagException;
use Xpressengine\Tag\Models\Tag;

/**
 * Class SyncTaggablesAction
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class SyncTaggablesAction
{
    public function __construct(
        private FetchTagsAction $fetchTagsAction,
    ) {
    }

    /**
     * @throws Throwable
     */
    public function sync(string|int $taggableId, Collection $tags, ?string $instanceId = null): void
    {
        $this->writeAttachments(
            function () use ($taggableId, $tags, $instanceId): void {
                $selected = $this->resolveTags(
                    $this->tagIds($tags),
                );

                foreach ($selected as $tag) {
                    if ($tag->getAttribute('instance_id') !== $instanceId) {
                        throw new InvalidArgumentException(
                            'Cannot synchronize tags from another instance.',
                        );
                    }
                }

                $oldTags = $this->fetchTagsAction->fetchByTaggable(
                    $taggableId,
                    $instanceId,
                );

                foreach ($oldTags as $tag) {
                    if ($tag->instance_id === $instanceId && ! isset($selected[$tag->getKey()])) {
                        $this->deleteAttachment($taggableId, $tag);
                    }
                }

                $this->syncTags($taggableId, $selected);
            },
        );
    }

    /**
     * @throws Throwable
     */
    public function attach(string|int $taggableId, iterable $tags): void
    {
        $ids = $this->tagIds($tags);

        if ($ids === []) {
            return;
        }

        $this->writeAttachments(
            function () use ($taggableId, $ids): void {
                $this->syncTags($taggableId, $this->resolveTags($ids));
            },
        );
    }

    public function detach(string|int $taggableId, iterable $tags): void
    {
        try {
            $this->fetchTagsAction->query()->getModel()->getConnection()->transaction(
                function () use ($taggableId, $tags): void {
                    foreach ($this->resolveTags($this->tagIds($tags), false) as $tag) {
                        $this->deleteAttachment($taggableId, $tag);
                    }
                },
            );
        } catch (Throwable) {
        }
    }

    /**
     * @throws Throwable
     */
    private function writeAttachments(Closure $write): void
    {
        try {
            $this->fetchTagsAction->query()->getModel()->getConnection()->transaction($write);
        } catch (PDOException $error) {
            throw TagException::withMessage(
                $error->getMessage(),
                code: (int) $error->getCode(),
                previous: $error,
            );
        }
    }

    private function tagIds(iterable $tags): array
    {
        $ids = [];

        foreach ($tags as $tag) {
            if (! $tag instanceof Tag) {
                throw new InvalidArgumentException('Attachments require tag models.');
            }

            $siteKey ??= (string) XeSite::getCurrentSiteKey();

            if ((string) $tag->getAttribute('site_key') !== $siteKey) {
                throw new InvalidArgumentException('Cannot modify tags from another site.');
            }

            $ids[$tag->getKey()] = $tag->getKey();
        }

        return $ids;
    }

    private function resolveTags(array $ids, bool $requireExisting = true): array
    {
        if ($ids === []) {
            return [];
        }

        // Acquire locks in key order, then restore the caller's attachment order.
        $siteKey = (string) XeSite::getCurrentSiteKey();

        $query = $this->fetchTagsAction->query();
        $key = $query->getModel()->getKeyName();

        $current = $query->where('site_key', '=', $siteKey)
            ->whereKey(array_values($ids))
            ->orderBy($key)
            ->lockForUpdate()
            ->get()
            ->getDictionary();

        $resolved = [];

        foreach ($ids as $id) {
            if (isset($current[$id])) {
                $resolved[$id] = $current[$id];
            } elseif ($requireExisting) {
                throw new InvalidArgumentException(
                    'Cannot attach a deleted tag.',
                );
            }
        }

        return $resolved;
    }

    private function pivotQuery(Tag $tag)
    {
        return $tag->getConnection()->table($tag->getTaggablesTable())
            ->where('site_key', '=', XeSite::getCurrentSiteKey());
    }

    private function syncTags(string|int $taggableId, array $tags): void
    {
        if ($tags === []) {
            return;
        }

        $ids = array_keys($tags);
        $model = $tags[$ids[0]];
        $existing = $this->pivotQuery($model)
            ->where('taggable_id', '=', $taggableId)
            ->whereIn('tag_id', $ids)
            ->lockForUpdate()
            ->pluck('tag_id')
            ->flip();
        $added = [];
        $siteKey = XeSite::getCurrentSiteKey();

        foreach ($ids as $position => $id) {
            $attached = $existing->has($id);

            if (! $attached) {
                $now ??= now();
                $inserted = $model->getConnection()->table($model->getTaggablesTable())->insertOrIgnore([
                    'tag_id' => $id,
                    'taggable_id' => $taggableId,
                    'position' => $position,
                    'created_at' => $now,
                    'site_key' => $siteKey,
                ]);

                if ($inserted > 0) {
                    $added[] = $id;

                    continue;
                }
            }

            $relation = $this->pivotQuery($model)
                ->where('tag_id', '=', $id)
                ->where('taggable_id', '=', $taggableId);

            if (! $attached && ! $relation->exists()) {
                throw new InvalidArgumentException(
                    'The pivot uniqueness constraint rejected the attachment.',
                );
            }

            $relation->update([
                'position' => $position,
            ]);
        }

        if ($added !== []) {
            $this->fetchTagsAction
                ->query()
                ->where('site_key', '=', $siteKey)
                ->whereKey($added)
                ->increment('count');
        }
    }

    private function deleteAttachment(string|int $taggableId, Tag $tag): void
    {
        $deleted = $this->pivotQuery($tag)
            ->where('tag_id', '=', $tag->getKey())
            ->where('taggable_id', '=', $taggableId)
            ->delete();

        if ($deleted === 0) {
            return;
        }

        $tag->decrement('count', $deleted);

        if ($tag->count <= 0 && ! $this->pivotQuery($tag)->where(
            'tag_id',
            '=',
            $tag->getKey(),
        )->exists()) {
            $tag->delete();
        }
    }
}
