<?php

/**
 * Class AdvisorRegistry
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Advisor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Advisor;

use Xpressengine\Interception\Exceptions\DuplicateAdvisorNameException;
use Xpressengine\Interception\Values\PointCut;
use Xpressengine\Support\Sorter;

/**
 * Class AdvisorRegistry
 *
 * PointCut별 advisor 등록과 실행 순서를 관리한다.
 *
 * - advisor 정의를 pointcut 단위로 저장한다.
 * - before/after 관계를 정렬 규칙으로 누적한다.
 * - alias pointcut을 실제 클래스명 기준 저장소로 옮긴다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Advisor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AdvisorRegistry
{
    /**
     * advisor 이름으로 원본 정의를 조회하는 전역 레지스트리다.
     *
     * @var array<string, Advisor>
     */
    private array $advisorArr = [];

    /**
     * 클래스와 메서드 조합별로 연결된 advisor 이름 목록을 보관한다.
     *
     * @var array<string, array<string, array{
     *     advisorArr: array<int, string>,
     *     sorted: bool
     * }>>
     */
    private array $advisorMap = [];

    /**
     * before/after 관계를 누적해 pointcut별 실행 순서를 계산한다.
     */
    private Sorter $sorter;

    private array $advisorRelations = [];

    /**
     * 이미 정렬한 pointcut 결과를 캐시해 반복 조회 비용을 줄인다.
     *
     * @var array<string, array<string, array<int, string>>>
     */
    private array $sorted = [];

    /**
     * 아직 실제 클래스명이 확정되지 않은 advisor alias를 초기 상태로 주입한다.
     *
     * @param array<string, string> $aliases
     */
    public function __construct(private array $aliases = [])
    {
        $this->sorter = new Sorter();
    }

    /**
     * advisor 정의를 이름 충돌 없이 등록하고 pointcut별 인덱스와 정렬 규칙을 함께 갱신한다.
     *
     * @param array{
     *     before?: string|list<string>,
     *     after?: string|list<string>
     * }|null $relation
     *
     * @throws DuplicateAdvisorNameException 같은 이름의 advisor가 이미 등록된 경우
     */
    public function put(Advisor $advisor, ?array $relation = null): void
    {
        $advisorName = (string) $advisor->getName();

        if (isset($this->advisorArr[$advisorName])) {
            throw new DuplicateAdvisorNameException($advisorName);
        }

        $this->advisorArr[$advisorName] = $advisor;
        $this->advisorRelations[$advisorName] = $relation;
        $this->sorted = [];

        foreach ($advisor->pointCuts as $pointCut) {
            [$class, $method] = explode('@', ltrim((string) $pointCut, '\\'), 2);
            $class = $this->aliases[$class] ?? $class;

            // 참조 반환된 저장 박스를 직접 잡아야 아래 append가 원본 advisorMap 배열에 즉시 반영된다.
            $pointCutBox = &$this->getPointCutBox($class, $method);
            $pointCutBox['advisorArr'][] = $advisorName;
        }

        $this->registerPriority($advisorName, $relation);
    }

    /**
     * 주어진 pointcut에 적용될 advisor 순서를 계산해 iterator로 반환한다.
     */
    public function getAdvisorIterator(PointCut|string $pointCut): AdvisorIterator
    {
        $pointCutStr = $pointCut instanceof PointCut ? $pointCut->toString() : $pointCut;
        [$class, $method] = explode('@', ltrim($pointCutStr, '\\'), 2);
        $class = $this->aliases[$class] ?? $class;

        $names = $this->sorted[$class][$method] ??= $this->sorter->sort(
            $this->advisorMap[$class][$method]['advisorArr'] ?? [],
        );

        return new AdvisorIterator($names, $this->advisorArr);
    }

    /**
     * 이름으로 advisor를 제거하고 관련 pointcut 캐시를 함께 정리한다.
     */
    public function removeByName(string $advisorName): void
    {
        if (! isset($this->advisorArr[$advisorName])) {
            return;
        }

        unset($this->advisorArr[$advisorName], $this->advisorRelations[$advisorName]);

        foreach ($this->advisorMap as &$methods) {
            foreach ($methods as &$box) {
                while (($index = array_search($advisorName, $box['advisorArr'], true)) !== false) {
                    array_splice($box['advisorArr'], $index, 1);
                }
            }
        }
        $this->sorted = [];
        $this->sorter = new Sorter();

        foreach ($this->advisorRelations as $name => $relation) {
            $this->registerPriority($name, $relation);
        }
    }

    /**
     * 특정 pointcut을 참조하는 advisor를 찾아 각 이름 제거 경로로 정리한다.
     */
    public function removeByPointcut(string $pointCut): void
    {
        [$class, $method] = explode('@', ltrim($pointCut, '\\'), 2);
        $class = $this->aliases[$class] ?? $class;

        foreach ($this->advisorMap[$class][$method]['advisorArr'] ?? [] as $name) {
            $this->removeByName($name);
        }
    }

    /**
     * 아직 실제 클래스명이 확정되지 않은 별칭 pointcut을 실제 클래스명으로 매핑한다.
     */
    public function setAlias(string $alias, string $class): void
    {
        $class = ltrim($class, '\\');
        $this->aliases[$alias] = $class;
        $this->sorted = [];

        if ($alias === $class) {
            return;
        }

        if (! isset($this->advisorMap[$alias])) {
            return;
        }

        foreach ($this->advisorMap[$alias] as $method => $value) {
            foreach ($value['advisorArr'] as $advisorName) {
                // alias에서 실제 클래스 저장소로 옮길 때도 같은 저장 박스를 참조로 받아 원본 맵을 갱신한다.
                $pointCutBox = &$this->getPointCutBox($class, $method);
                $pointCutBox['advisorArr'][] = $advisorName;
            }
        }

        unset($this->advisorMap[$alias]);
    }

    /**
     * 현재 등록된 class alias 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function getAliasList(): array
    {
        return $this->aliases;
    }

    private function registerPriority(string $advisorName, ?array $relation): void
    {
        $added = false;

        if (isset($relation['before'])) {
            $this->sorter->add($advisorName, Sorter::BEFORE, $relation['before']);
            $added = true;
        }

        if (isset($relation['after'])) {
            $this->sorter->add($advisorName, Sorter::AFTER, $relation['after']);
            $added = true;
        }

        if (! $added) {
            $this->sorter->add($advisorName);
        }
    }

    /**
     * PointCut별 advisor 저장 박스를 참조로 반환한다.
     *
     * 메서드 선언의 `&`는 반환값이 배열 복사본이 아니라 `$advisorMap[class][method]`
     * 원본 슬롯에 대한 참조임을 뜻한다.
     *
     * 저장 박스가 없으면 생성해 호출부가 동일한 참조를 계속 갱신하게 한다.
     *
     * @return array{
     *     advisorArr: array<int, string>,
     *     sorted: bool
     * }
     */
    private function &getPointCutBox(string $class, string $method): array
    {
        if (! isset($this->advisorMap[$class])) {
            $this->advisorMap[$class] = [];
        }

        if (! isset($this->advisorMap[$class][$method])) {
            $this->advisorMap[$class][$method] = [
                'advisorArr' => [],
                'sorted' => false,
            ];
        }

        return $this->advisorMap[$class][$method];
    }
}
