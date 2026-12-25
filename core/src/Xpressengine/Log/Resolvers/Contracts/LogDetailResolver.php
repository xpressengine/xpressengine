<?php

/**
 * Interface LogDetailResolver
 *
 * @category    Log
 * @package     Xpressengine\Log\Resolvers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Resolvers\Contracts;

use Xpressengine\Log\Models\Log;

/**
 * Interface LogDetailResolver
 *
 * 로그 모델의 detail 표현 해석 경계 계약.
 *
 * @category    Log
 * @package     Xpressengine\Log\Resolvers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface LogDetailResolver
{
    /**
     * 로그 상세 표현 문자열을 해석해 반환한다.
     */
    public function resolve(Log $log): ?string;
}
