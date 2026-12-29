<?php

/**
 * Class EvalLoader
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Loaders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy\Loaders;

use Xpressengine\Interception\Proxy\Contracts\Loader;
use Xpressengine\Interception\Proxy\ProxyDefinition;

/**
 * Class EvalLoader
 *
 * 프록시 코드를 메모리에서 바로 평가해 적재한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Loaders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EvalLoader implements Loader
{
    /**
     * 아직 선언되지 않은 프록시 클래스만 `eval`로 적재한다.
     */
    public function load(ProxyDefinition $proxyDefinition): void
    {
        if (! class_exists($proxyDefinition->getClassName(), false)) {
            eval($this->stripPhpOpeningTag($proxyDefinition->getCode()));
        }
    }

    /**
     * 메모리 평가 방식은 별도 정리 작업이 없다.
     */
    public function clear(): void
    {
    }

    /**
     * `eval` 입력 전에 선행 PHP opening tag를 제거한다.
     */
    private function stripPhpOpeningTag(string $code): string
    {
        return preg_replace('/^<\?php\s*/', '', $code, 1) ?? $code;
    }
}
