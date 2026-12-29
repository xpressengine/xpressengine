<?php

/**
 * Class ProxyDefinition
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy;

/**
 * Class ProxyDefinition
 *
 * 로더에 전달할 프록시 클래스명과 코드 묶음이다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ProxyDefinition
{
    /**
     * 프록시 메타데이터와 최종 생성 코드를 하나의 전달 객체로 묶는다.
     */
    public function __construct(
        private ProxyConfig $proxyConfig,
        private string $code,
    ) {
    }

    /**
     * 생성된 프록시 클래스명을 반환한다.
     */
    public function getClassName(): string
    {
        return $this->proxyConfig->getProxyName();
    }

    /**
     * 로더가 적재할 전체 PHP 코드를 반환한다.
     */
    public function getCode(): string
    {
        return $this->code;
    }
}
