<?php

/**
 * Class ClassPipe
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Pipes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy\Pipes;

use Xpressengine\Interception\Proxy\Contracts\ProxyPipe;
use Xpressengine\Interception\Proxy\ProxyConfig;
use Xpressengine\Interception\Proxy\ProxyGenerator;

/**
 * Class ClassPipe
 *
 * stub 클래스 선언부를 실제 프록시 클래스 선언으로 치환한다.
 *
 * @see ProxyGenerator::STUB_FILE_PATH
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Pipes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ClassPipe implements ProxyPipe
{
    private const string TEMPLATE_CLASS_DECLARATION = 'class Proxy';

    /**
     * readonly 대상이면 프록시도 readonly 클래스로 선언한다.
     */
    public function apply(string $code, ProxyConfig $proxyConfig): string
    {
        return str_replace(
            self::TEMPLATE_CLASS_DECLARATION,
            $this->buildClassDeclaration($proxyConfig),
            $code,
        );
    }

    /**
     * 대상 클래스 제약을 반영한 프록시 클래스 선언부를 생성한다.
     */
    private function buildClassDeclaration(ProxyConfig $proxyConfig): string
    {
        return sprintf(
            '%sclass %s extends %s',
            $proxyConfig->isReadonlyClass() ? 'readonly ' : '',
            $proxyConfig->getProxyName(),
            $proxyConfig->getTargetName(),
        );
    }
}
