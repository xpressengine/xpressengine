<?php

/**
 * Class FetchTagsAction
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use XeSite;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Tag\Models\Builders\TagBuilder;
use Xpressengine\Tag\Models\Tag;

/**
 * Class FetchTagsAction
 *
 * `tags` 테이블에 대한 생성과 조회 경계를 캡슐화한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class FetchTagsAction
{
    /**
     * 선택적 instance 경계 안에서 정확히 일치하는 단어 태그를 불러온다.
     *
     * @return EloquentCollection<int, Tag>
     */
    public function fetchByWords(array $words, ?string $instanceId = null): EloquentCollection
    {
        if ($words === []) {
            return new EloquentCollection;
        }

        $tagBuilder = $this->query()->whereWordsIn($words);

        return $this->tagCollection($this->applyInstance($tagBuilder, $instanceId)->get());
    }

    /**
     * 많이 사용된 태그를 읽고, 필요하면 하나의 instance로 범위를 좁힌다.
     *
     * @return EloquentCollection<int, Tag>
     */
    public function fetchPopular(?string $instanceId = null, int $take = 15): EloquentCollection
    {
        $tagBuilder = $this->query()->popular()->take(
            $take,
        );

        return $this->tagCollection($this->applyInstance($tagBuilder, $instanceId)->get());
    }

    /**
     * instance 제약이 없는 전체 인기 태그 조회를 감싼다.
     *
     * @return EloquentCollection<int, Tag>
     */
    public function fetchPopularWhole(int $take = 15): EloquentCollection
    {
        return $this->fetchPopular(
            take: $take,
        );
    }

    /**
     * 분해 문자열 prefix 검색으로 자동완성과 한글 유사 검색을 지원한다.
     *
     * @return EloquentCollection<int, Tag>
     */
    public function fetchSimilar(string $decomposed, int $take = 15, ?string $instanceId = null): EloquentCollection
    {
        $escapedDecomposed = $this->escapeLikePrefix(
            $decomposed,
        );

        // 분해 문자열 prefix 일치 후보만 모은 뒤, 사용량 기준으로 상위 태그를 우선 노출한다.
        $tagQuery = $this->query()->whereRaw(
            'decomposed LIKE ? ESCAPE ?',
            [$escapedDecomposed.'%', '\\'],
        );

        $tagQuery = $tagQuery->popular()->take(
            $take,
        );

        return $this->tagCollection($this->applyInstance($tagQuery, $instanceId)->get());
    }

    /**
     * 기간 안의 태그 사용량을 집계하면서 기존 인기 정렬 규칙을 유지한다.
     *
     * @return EloquentCollection<int, Tag>
     */
    public function fetchPopularPeriod(
        mixed $since,
        mixed $until = null,
        ?string $instanceId = null,
        int $take = 15,
    ): EloquentCollection {
        $tagTableName = $this->tagTableName();

        $tagQuery = $this->query()->joinedTaggables(type: 'inner')
            ->select([$tagTableName.'.*', new Expression('count(*) as cnt')])
            ->groupBy($tagTableName.'.id');

        $tagQuery = $tagQuery
            ->orderBy('cnt', 'desc')
            ->orderBy($tagTableName.'.id', 'desc')
            ->take($take);

        // 열린 구간/닫힌 구간 차이를 helper로 숨겨 기간 조건 적용 방식을 한 곳에 모은다.
        $this->applyCreatedAtRange(
            $tagQuery,
            since: $since,
            until: $until,
        );

        return $this->tagCollection($this->applyInstance($tagQuery, $instanceId)->get());
    }

    /**
     * 하나의 태깅 대상에 연결된 태그를 저장된 순서대로 불러온다.
     *
     * @return EloquentCollection<int, Tag>
     */
    public function fetchByTaggable(string|int $taggableId, ?string $instanceId = null): EloquentCollection
    {
        // pivot 기준 정렬과 필터를 유지하면서 연결된 태그 행을 함께 읽기 위해 taggables 쪽으로 조인한다.
        $tagBuilder = $this->query()->joinedTaggables(
            type: 'inner',
        );

        return $this->tagCollection(
            $this->applyInstance($tagBuilder, $instanceId)
                ->where(column: 'taggable_id', operator: '=', value: $taggableId)
                ->orderBy(column: 'position')
                ->select([$this->tagTableName().'.*'])
                ->get(),
        );
    }

    /**
     * pivot 교집합에 존재하는 유효 태그 행만 추려서 반환한다.
     *
     * @return EloquentCollection<int, Tag>
     */
    public function fetchAttachedTags(string|int $taggableId, ?string $instanceId = null): EloquentCollection
    {
        $tagBuilder = $this->query()->joinedTaggables(type: 'inner')
            ->select('tags.*')
            ->where('taggables.taggable_id', '=', $taggableId);

        return $this->tagCollection($this->applyInstance($tagBuilder, $instanceId)->get());
    }

    /**
     * 위 model scope들이 기대하는 XE 전용 Eloquent builder를 노출한다.
     */
    public function query(): TagBuilder
    {
        $query = $this->newTagQuery();

        return $query->where($query->getModel()->qualifyColumn('site_key'), XeSite::getCurrentSiteKey());
    }

    protected function newTagQuery(): TagBuilder
    {
        return Tag::query();
    }

    /**
     * instance 제약이 주어졌을 때만 공통 조회 범위를 적용한다.
     */
    private function applyInstance(TagBuilder $tagBuilder, ?string $instanceId): TagBuilder
    {
        if (filled($instanceId)) {
            return $tagBuilder->byInstance($instanceId);
        }

        return $tagBuilder;
    }

    /**
     * @template TModel of Model
     *
     * @param EloquentCollection<int, TModel> $models
     *
     * @return EloquentCollection<int, Tag>
     */
    private function tagCollection(EloquentCollection $models): EloquentCollection
    {
        return $models->whereInstanceOf(Tag::class)->values();
    }

    /**
     * 종료 시각 유무에 따라 닫힌 구간 또는 열린 구간 조건을 적용한다.
     */
    private function applyCreatedAtRange(Builder $tagBuilder, mixed $since, mixed $until): void
    {
        $taggablesTableName = $this->taggablesTableName();
        $createdAtColumn = $taggablesTableName.'.created_at';

        // 종료 시각이 있으면 닫힌 기간 조회를, 없으면 시작 시각 이후의 열린 구간 조회를 적용한다.
        if ($until !== null) {
            $tagBuilder->whereBetween(
                $createdAtColumn,
                [$since, $until],
            );

            return;
        }

        $tagBuilder->where(
            $createdAtColumn,
            operator: '>',
            value: $since,
        );
    }

    /**
     * LIKE prefix 검색에서 wildcard로 해석되는 문자를 일반 문자로 고정한다.
     */
    private function escapeLikePrefix(string $value): string
    {
        return strtr($value, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
    }

    /**
     * 태그 원본 테이블 이름을 store 내부 공통 표현으로 감싼다.
     */
    private function tagTableName(): string
    {
        return (new Tag)->getTable();
    }

    /**
     * 태깅 pivot 테이블 이름을 store 내부 공통 표현으로 감싼다.
     */
    private function taggablesTableName(): string
    {
        return (new Tag)->getTaggablesTable();
    }
}
