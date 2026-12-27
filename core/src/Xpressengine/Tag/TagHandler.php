<?php

/**
 * Class TagHandler
 *
 * @category    Tag
 * @package     Xpressengine\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag;

use BadMethodCallException;
use Exception;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection as SupportCollection;
use Throwable;
use Xpressengine\Tag\Actions\FetchTaggablesAction;
use Xpressengine\Tag\Actions\FetchTagsAction;
use Xpressengine\Tag\Actions\ManageTagAction;
use Xpressengine\Tag\Actions\SyncTaggablesAction;
use Xpressengine\Tag\Decomposers\Contracts\Decomposer;
use Xpressengine\Tag\Support\TagWordNormalizer;

/**
 * Class TagHandler
 *
 * 레거시 호출부와 새 Tag 도메인 구조를 연결하는 호환 계층이다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin FetchTagsAction
 * @mixin FetchTaggablesAction
 * @mixin SyncTaggablesAction
 */
readonly class TagHandler
{
    /**
     * 쓰기 action, 읽기 store, 보조 유틸리티를 묶어 레거시 핸들러 표면을 구성한다.
     */
    public function __construct(
        protected ManageTagAction $manageTagAction,
        protected FetchTagsAction $fetchTagsAction,
        protected FetchTaggablesAction $fetchTaggablesAction,
        protected SyncTaggablesAction $syncTaggablesAction,
        protected Decomposer $decomposer,
        protected TagWordNormalizer $tagWordNormalizer,
    ) {
    }

    /**
     * 알 수 없는 호출은 하위 store/action 객체로 위임해 과거 동적 API를 유지한다.
     */
    public function __call(string $name, array $arguments): mixed
    {
        // 레거시 TagHandler 표면을 유지하기 위해 읽기 태그, 읽기 pivot, 쓰기 pivot 순서로 하위 action 메서드를 탐색한다.
        if (method_exists($this->fetchTagsAction, $name)) {
            return $this->fetchTagsAction->{$name}(...$arguments);
        }

        if (method_exists($this->fetchTaggablesAction, $name)) {
            return $this->fetchTaggablesAction->{$name}(...$arguments);
        }

        if (method_exists($this->syncTaggablesAction, $name)) {
            return $this->syncTaggablesAction->{$name}(...$arguments);
        }

        throw new BadMethodCallException(
            sprintf('Method [%s] does not exist.', $name),
        );
    }

    /**
     * 레거시 쓰기 진입점을 유지하면서 실제 orchestration은 action 계층에 위임한다.
     *
     * @throws Throwable
     */
    public function set(string|int $taggableId, array $words = [], ?string $instanceId = null): EloquentCollection
    {
        return $this->manageTagAction->set(
            $taggableId,
            $words,
            $instanceId,
        );
    }

    /**
     * 입력 문자열을 먼저 분해한 뒤 prefix 검색을 store에 위임한다.
     */
    public function similar(string $string, int $take = 15, ?string $instanceId = null): EloquentCollection
    {
        // 한글 prefix 검색이 가능하도록 입력어를 자모 분해 형태로 먼저 변환한다.
        $decomposed = $this->decomposer->execute($string);

        return $this->fetchTagsAction->fetchSimilar(
            decomposed: $decomposed,
            take: $take,
            instanceId: $instanceId,
        );
    }

    /**
     * 자동완성 소비자는 중복 태그 행이 필요 없으므로 단어만 유일하게 추려낸다.
     *
     * @return array<int, string>
     */
    public function similarWord(string $string, int $take = 15, ?string $instanceId = null): array
    {
        $tags = $this->similar($string, $take, $instanceId);

        return array_values(
            array_unique(
                $tags->pluck('word')->all(),
            ),
        );
    }

    /**
     * 하위 호환 호출부를 위해 인기 태그 조회를 전용 store로 전달한다.
     */
    public function fetchPopular(?string $instanceId = null, int $take = 15): EloquentCollection
    {
        return $this->fetchTagsAction->fetchPopular(
            $instanceId,
            $take,
        );
    }

    /**
     * instance 경계가 없는 전체 인기 태그 조회를 감싼다.
     */
    public function fetchPopularWhole(int $take = 15): EloquentCollection
    {
        return $this->fetchTagsAction->fetchPopularWhole(
            $take,
        );
    }

    /**
     * 기간 기반 인기 태그 조회를 읽기 store로 전달한다.
     */
    public function fetchPopularPeriod(
        mixed $since,
        mixed $until = null,
        ?string $instanceId = null,
        int $take = 15,
    ): EloquentCollection {
        return $this->fetchTagsAction->fetchPopularPeriod(
            since: $since,
            until: $until,
            instanceId: $instanceId,
            take: $take,
        );
    }

    /**
     * 전체 사이트 기준 기간 조회 래퍼를 예전 API 형태로 유지한다.
     */
    public function fetchPopularPeriodWhole(mixed $since, mixed $until = null, int $take = 15): EloquentCollection
    {
        return $this->fetchTagsAction->fetchPopularPeriod(
            since: $since,
            until: $until,
            take: $take,
        );
    }

    /**
     * 하나의 대상에 연결된 태그를 저장 순서대로 불러온다.
     */
    public function fetchByTaggable(string|int $taggableId, ?string $instanceId = null): EloquentCollection
    {
        return $this->fetchTagsAction->fetchByTaggable(
            $taggableId,
            $instanceId,
        );
    }

    /**
     * 교집합 조회를 통해 유효하게 부착된 태그만 반환한다.
     */
    public function fetchAttachedTags(string|int $taggableId, ?string $instanceId = null): EloquentCollection
    {
        return $this->fetchTagsAction->fetchAttachedTags(
            (string) $taggableId,
            $instanceId,
        );
    }

    /**
     * taggable 식별자가 필요한 레거시 소비자에게 raw pivot 행을 노출한다.
     */
    public function fetchByTag(string|int $tagId): SupportCollection
    {
        return $this->fetchTaggablesAction->byTag(
            $tagId,
        );
    }

    /**
     * 기존 핸들러 계약을 바꾸지 않고 전달된 태그를 대상에 부착한다.
     *
     * @param iterable<Models\Tag> $tags
     *
     * @throws Throwable
     */
    public function attach(string|int $taggableId, iterable $tags): void
    {
        $this->syncTaggablesAction->attach(
            $taggableId,
            $tags,
        );
    }

    /**
     * pivot 행 제거와 카운트/고아 정리는 pivot action에 위임한다.
     *
     * @param iterable<Models\Tag> $tags
     *
     * @throws Exception
     */
    public function detach(string|int $taggableId, iterable $tags): void
    {
        $this->syncTaggablesAction->detach(
            $taggableId,
            $tags,
        );
    }
}
