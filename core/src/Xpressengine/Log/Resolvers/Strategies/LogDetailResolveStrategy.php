<?php

/**
 * Interface LogDetailResolveStrategy
 *
 * @category    Log
 * @package     Xpressengine\Log\Resolvers\Strategies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Resolvers\Strategies;

use Xpressengine\Log\Models\Log;

/**
 * Interface LogDetailResolveStrategy
 *
 * 로그 상세 문자열 생성 전략 계약.
 *
 * @category    Log
 * @package     Xpressengine\Log\Resolvers\Strategies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface LogDetailResolveStrategy
{
    /**
     * 현재 전략이 대상 로그를 처리할 수 있으면 true를 반환한다.
     */
    public function supports(Log $log): bool;

    /**
     * 전략 규칙에 따라 상세 문자열을 반환한다.
     */
    public function resolve(Log $log): ?string;
}
