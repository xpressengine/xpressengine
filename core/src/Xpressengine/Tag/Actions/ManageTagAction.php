<?php

/**
 * Class ManageTagAction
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

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Throwable;
use XeSite;
use Xpressengine\Tag\Decomposers\Contracts\Decomposer;
use Xpressengine\Tag\Models\Tag;
use Xpressengine\Tag\Support\TagWordNormalizer;

/**
 * Class ManageTagAction
 *
 * 하나의 태깅 대상에 대해 요청 단어를 정규화하고 최종 태그 집합을 동기화한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class ManageTagAction
{
    /**
     * 태그 조회, pivot 동기화, 단어 정규화 협력 객체를 조립한다.
     */
    public function __construct(
        private FetchTagsAction $fetchTagsAction,
        private SyncTaggablesAction $syncTaggablesAction,
        private Decomposer $decomposer,
        private TagWordNormalizer $tagWordNormalizer,
    ) {
    }

    /**
     * 요청 단어와 실제 부착 상태가 일치하도록 태그 집합을 재계산한다.
     *
     * @return EloquentCollection<int, Tag>
     *
     * @throws Throwable 트랜잭션 안에서 태그 생성 또는 동기화가 실패하면 전달한다.
     */
    public function set(
        string|int $taggableId,
        array $normalizedWords = [],
        ?string $instanceId = null,
    ): EloquentCollection {
        $normalizedWords = $this->tagWordNormalizer->normalize($normalizedWords);

        return $this->fetchTagsAction->query()->getModel()->getConnection()->transaction(
            function () use ($taggableId, $normalizedWords, $instanceId): EloquentCollection {
                $resolvedTags = $this->resolveByWords(
                    $normalizedWords,
                    $instanceId,
                );

                $sortedTags = $this->sortTags(
                    $normalizedWords,
                    $resolvedTags,
                );

                $this->syncTaggablesAction->sync(
                    $taggableId,
                    $sortedTags,
                    $instanceId,
                );

                return $sortedTags;
            },
        );
    }

    /**
     * 기존 태그를 먼저 읽고, 없는 단어만 새 태그로 생성해 합친다.
     *
     * @param array<int, string> $words
     *
     * @return EloquentCollection<int, Tag>
     */
    private function resolveByWords(array $words, ?string $instanceId = null): EloquentCollection
    {
        if ($words === []) {
            return new EloquentCollection;
        }

        $resolvedTags = $this->fetchTagsAction->fetchByWords(
            $words,
            $instanceId,
        );

        if ($instanceId === null) {
            $resolvedTags = $resolvedTags->whereNull('instance_id');
        }

        $resolvedWords = $resolvedTags->pluck('word')->all();

        $missingWords = array_diff($words, $resolvedWords);

        if ($missingWords === []) {
            return $resolvedTags;
        }

        foreach ($missingWords as $missingWord) {
            $resolvedTags->push(
                $this->createTag($missingWord, $instanceId),
            );
        }

        return $resolvedTags;
    }

    /**
     * 단어 하나를 분해 문자열과 함께 새 태그 행으로 저장한다.
     */
    private function createTag(string $word, ?string $instanceId = null): Tag
    {
        // 자동완성/유사 검색에 쓸 분해 문자열을 함께 저장한다.
        $decomposedWord = $this->decomposer->execute(
            $word,
        );

        /** @var Tag $model */
        $model = $this->fetchTagsAction->query()->create([
            'site_key' => XeSite::getCurrentSiteKey(),
            'word' => $word,
            'decomposed' => $decomposedWord,
            'instance_id' => $instanceId,
        ]);

        return $model;
    }

    /**
     * 태그를 해석한 뒤에도 호출자가 넘긴 단어 순서를 결과 컬렉션에 유지한다.
     *
     * @param array<int, string> $words
     * @param EloquentCollection<int, Tag> $tags
     *
     * @return EloquentCollection<int, Tag>
     */
    private function sortTags(array $words, EloquentCollection $tags): EloquentCollection
    {
        $order = array_flip($words);

        return $tags
            ->sortBy(static fn (Tag $tag): int => $order[$tag->word])
            ->values();
    }
}
