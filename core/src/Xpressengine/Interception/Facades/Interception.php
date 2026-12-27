<?php

/**
 * Class Interception
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class Interception
 *
 * Interception 서비스에 대한 정적 접근 지점을 제공한다.
 *
 * @method static AdvisorRegistry getAdvisorCollection()
 *
 * @see InterceptionHandler
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Interception extends Facade
{
    /**
     * Interception 파사드가 해석할 컨테이너 바인딩 키를 반환한다.
     */
    protected static function getFacadeAccessor(): string
    {
        return InterceptionHandler::class;
    }
}
