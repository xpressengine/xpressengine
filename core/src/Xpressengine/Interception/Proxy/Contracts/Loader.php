<?php

/**
 * Interface Loader
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy\Contracts;

use Xpressengine\Interception\Proxy\ProxyDefinition;

/**
 * Interface Loader
 *
 * 생성된 프록시 정의를 런타임에 적재하는 전략 인터페이스다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface Loader
{
    /**
     * 프록시 정의를 현재 프로세스에서 사용할 수 있도록 적재한다.
     */
    public function load(ProxyDefinition $proxyDefinition): void;

    /**
     * 로더가 관리하는 프록시 산출물을 정리한다.
     */
    public function clear(): void;
}
