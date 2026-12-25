<?php

/**
 * Interface ProxyPipe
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

use Xpressengine\Interception\Proxy\ProxyConfig;

/**
 * Interface ProxyPipe
 *
 * 프록시 stub 코드를 단계별로 변환하는 파이프 인터페이스다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface ProxyPipe
{
    /**
     * 주어진 stub 코드에 현재 파이프의 변환을 적용한다.
     */
    public function apply(string $code, ProxyConfig $proxyConfig): string;
}
