<?php

/**
 * Trait SortTrait
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags\Concerns;

/**
 * Trait SortTrait
 *
 * HTML presenter tag의 출력 순서를 group 단위로 정렬한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait SortTrait
{
    /**
     * 현재 tag가 뒤에 위치해야 하는 기준 key 목록.
     *
     * `before($key)` 호출은 현재 tag를 `$key`보다 먼저 출력하겠다는 의미이므로,
     * 정렬 계산에서는 기준 key를 이 목록에 보관한다.
     *
     * @var array<int, string>
     */
    protected array $befores = [];

    /**
     * 현재 tag가 앞에 위치해야 하는 기준 key 목록.
     *
     * `after($key)` 호출은 현재 tag를 `$key`보다 뒤에 출력하겠다는 의미이므로,
     * 정렬 계산에서는 기준 key를 이 목록에 보관한다.
     *
     * @var array<int, string>
     */
    protected array $afters = [];

    /**
     * 출력 group별 정렬된 tag key 목록.
     *
     * @var array<string, array<int, string>>
     */
    protected static array $sorted = [];

    /**
     * 현재 tag가 지정한 key보다 먼저 출력되도록 정렬 의도를 추가한다.
     *
     * 입력 key는 tag 구현체의 `resolveKey()`를 거쳐 실제 저장 key와 같은 형식으로 맞춘다.
     */
    public function before(string|array $befores): static
    {
        $befores = array_map(
            fn (string $before): string => $this->resolveKey($before),
            (array) $befores,
        );

        $this->befores = array_merge(
            $this->befores,
            $befores,
        );

        return $this;
    }

    /**
     * 현재 tag가 지정한 key보다 나중에 출력되도록 정렬 의도를 추가한다.
     *
     * 입력 key는 tag 구현체의 `resolveKey()`를 거쳐 실제 저장 key와 같은 형식으로 맞춘다.
     */
    public function after(string|array $afters): static
    {
        $afters = array_map(
            fn (string $after): string => $this->resolveKey($after),
            (array) $afters,
        );

        $this->afters = array_merge(
            $this->afters,
            $afters,
        );

        return $this;
    }

    /**
     * 지정한 group의 정렬된 tag key 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public static function getSorted(string $group = '*'): array
    {
        return static::$sorted[$group] ?? [];
    }

    /**
     * 사용자 입력 key를 tag 구현체가 저장소에서 사용하는 정렬 key로 변환한다.
     */
    abstract protected function resolveKey(string $key): string;

    /**
     * 현재 tag key를 group의 정렬 목록에 반영한다.
     *
     * before/after 기준 key를 함께 보존해 아직 로드되지 않은 tag와의 상대 순서도 이후 호출에서
     * 유지되도록 한다.
     */
    protected function sort(string|array $items, string $group = '*'): void
    {
        $itemKeys = $this->normalizeSortItemKeys($items);
        $sortableKeys = $this->buildSortableKeyList($group);

        // after 기준을 우선 반영하고, before 기준이 없을 때만 목록 끝에 추가한다.
        if ($this->afters !== []) {
            $sortableKeys = $this->insertAfterTargets($sortableKeys, $itemKeys);
        } elseif ($this->befores === []) {
            $sortableKeys = $this->appendWithoutBeforeTargets($sortableKeys, $itemKeys);
        }

        // before 기준은 최종 목록에서 대상 앞에 위치하도록 마지막에 반영한다.
        if ($this->befores !== []) {
            $sortableKeys = $this->insertBeforeTargets($sortableKeys, $itemKeys);
        }

        static::$sorted[$group] = $this->uniqueList($sortableKeys);
    }

    /**
     * 정렬 대상 key를 배열 형태로 정규화한다.
     *
     * @return array<int, string>
     */
    private function normalizeSortItemKeys(string|array $items): array
    {
        return is_array($items) ? $items : [$items];
    }

    /**
     * 기존 정렬 결과와 before/after 기준 key를 함께 포함한 정렬 후보 목록을 만든다.
     *
     * 아직 실제 tag가 로드되지 않은 기준 key도 후보에 포함해 이후 호출에서 상대 순서를 유지한다.
     *
     * @return array<int, string>
     */
    private function buildSortableKeyList(string $group): array
    {
        return $this->uniqueList(array_merge(
            static::$sorted[$group] ?? [],
            $this->befores,
            $this->afters,
        ));
    }

    /**
     * before 기준 key 앞에 현재 item을 배치한다.
     *
     * `before($target)`은 현재 item이 target보다 먼저 출력되어야 한다는 의미다.
     *
     * @param array<int, string> $sortableKeys
     * @param array<int, string> $itemKeys
     *
     * @return array<int, string>
     */
    private function insertBeforeTargets(array $sortableKeys, array $itemKeys): array
    {
        $sortableKeys = array_values(
            array_diff($sortableKeys, $itemKeys),
        );

        return $this->insertBeforeFirstMatch(
            $sortableKeys,
            $this->befores,
            $itemKeys,
        );
    }

    /**
     * before 기준이 없을 때 현재 item을 정렬 목록 뒤에 추가한다.
     *
     * @param array<int, string> $sortableKeys
     * @param array<int, string> $itemKeys
     *
     * @return array<int, string>
     */
    private function appendWithoutBeforeTargets(array $sortableKeys, array $itemKeys): array
    {
        return array_merge($sortableKeys, $itemKeys);
    }

    /**
     * after 기준 key 뒤에 현재 item을 배치한다.
     *
     * `after($target)`은 현재 item이 target보다 나중에 출력되어야 한다는 의미다.
     *
     * @param array<int, string> $sortableKeys
     * @param array<int, string> $itemKeys
     *
     * @return array<int, string>
     */
    private function insertAfterTargets(array $sortableKeys, array $itemKeys): array
    {
        $sortableKeys = array_values(
            array_diff($sortableKeys, $itemKeys),
        );

        return $this->insertAfterLastMatch(
            $sortableKeys,
            $this->afters,
            $itemKeys,
        );
    }

    /**
     * 기준 key 중 가장 뒤에 위치한 항목 다음에 값을 삽입한다.
     *
     * 기준 key가 목록에 없으면 끝에 추가해 정렬 정보 손실 없이 다음 sort 호출에서 다시 보정될 수 있게 한다.
     *
     * @param array<int, string> $list
     * @param array<int, string> $matches
     * @param array<int, string> $values
     *
     * @return array<int, string>
     */
    private function insertAfterLastMatch(array $list, array $matches, array $values): array
    {
        $indexes = array_keys(
            array_intersect($list, $matches),
        );

        $lastIndex = array_pop($indexes);

        if ($lastIndex === null) {
            return array_merge($list, $values);
        }

        array_splice($list, $lastIndex + 1, 0, $values);

        return $list;
    }

    /**
     * 기준 key 중 가장 앞에 위치한 항목 앞에 값을 삽입한다.
     *
     * 기준 key가 목록에 없으면 끝에 추가해 정렬 정보 손실 없이 다음 sort 호출에서 다시 보정될 수 있게 한다.
     *
     * @param array<int, string> $list
     * @param array<int, string> $matches
     * @param array<int, string> $values
     *
     * @return array<int, string>
     */
    private function insertBeforeFirstMatch(array $list, array $matches, array $values): array
    {
        $indexes = array_keys(
            array_intersect($list, $matches),
        );

        $firstIndex = array_shift($indexes);

        if ($firstIndex === null) {
            return array_merge($list, $values);
        }

        array_splice($list, $firstIndex, 0, $values);

        return $list;
    }

    /**
     * 정렬 목록의 중복을 제거하고 numeric index를 재정렬한다.
     *
     * @param array<int, string> $list
     *
     * @return array<int, string>
     */
    private function uniqueList(array $list): array
    {
        return array_values(
            array_unique($list),
        );
    }
}
