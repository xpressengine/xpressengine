<?php

/**
 * Class AdvisorIterator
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

/**
 * Class AdvisorIterator
 *
 * 정렬된 advisor 이름 목록을 실제 advisor 인스턴스로 순회한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Advisor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AdvisorIterator
{
    /**
     * @param array<int, string> $sortedAdvisorNames
     * @param array<string, Advisor> $advisors
     */
    public function __construct(
        private array $sortedAdvisorNames,
        private readonly array $advisors,
    ) {
    }

    /**
     * 다음 advisor를 꺼내고, 더 이상 없으면 `null`을 반환한다.
     */
    public function next(): ?Advisor
    {
        $nextName = array_shift($this->sortedAdvisorNames);

        if ($nextName !== null) {
            return $this->advisors[$nextName];
        }

        return null;
    }

    /**
     * 남아 있는 advisor 이름 순서를 디버깅용으로 반환한다.
     *
     * @return array<int, string>
     */
    public function getAll(): array
    {
        return $this->sortedAdvisorNames;
    }
}
