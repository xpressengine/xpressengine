<?php

/**
 * Class LogDetailResolver
 *
 * @category    Log
 * @package     Xpressengine\Log\Resolvers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Resolvers;

use Xpressengine\Log\Models\Log;
use Xpressengine\Log\Resolvers\Contracts\LogDetailResolver as LogDetailResolverContract;
use Xpressengine\Log\Resolvers\Strategies\LogDetailResolveStrategy;

/**
 * Class LogDetailResolver
 *
 * 등록된 상세 해석 전략 중 지원 가능한 전략을 선택해 실행한다.
 *
 * - 전략 목록의 순서를 우선순위로 간주해 첫 매칭 전략만 실행한다.
 * - 어떤 전략도 지원하지 않으면 null을 반환해 상세 렌더링을 생략한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Resolvers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class LogDetailResolver implements LogDetailResolverContract
{
    /**
     * 전략 컬렉션을 주입받아 실행 순서를 고정한다.
     *
     * @param iterable<LogDetailResolveStrategy> $strategies
     */
    public function __construct(
        private iterable $strategies,
    ) {
    }

    /**
     * 로그 인스턴스를 처리할 수 있는 첫 전략을 찾아 상세 문자열을 반환한다.
     */
    public function resolve(Log $log): ?string
    {
        foreach ($this->strategies as $strategy) {
            if (! $strategy->supports($log)) {
                continue;
            }

            return $strategy->resolve($log);
        }

        return null;
    }
}
