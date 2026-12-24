<?php

/**
 * Trait ProxyTrait
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection PhpMultipleClassDeclarationsInspection, PhpUndefinedClassInspection */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy;

use Closure;
use SensitiveParameter;
use Xpressengine\Interception\Advisor\AdvisorIterator;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\AdvisorChainExecutor;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Values\ClassName;
use Xpressengine\Interception\Values\MethodName;
use Xpressengine\Interception\Values\PointCut;

/**
 * 생성된 프록시 클래스에 interception 진입 로직을 제공한다.
 *
 * - 원본 메서드 호출을 advisor 체인으로 우회시킨다.
 * - PointCut 값 객체를 메서드 단위로 캐시해 반복 생성 비용을 줄인다.
 * - readonly 프록시와 호환되도록 인스턴스 상태를 두지 않는다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ProxyTrait
{
    /**
     * 현재 애플리케이션의 advisor 저장소를 조회한다.
     */
    private function _getAdvisorCollection(): AdvisorRegistry
    {
        return app(InterceptionHandler::class)->getAdvisorCollection();
    }

    /**
     * 프록시 메서드 호출을 advisor 체인으로 위임한다.
     *
     * 생성자는 원본 생성자를 즉시 호출하고, 나머지 메서드는 advisor 체인을 거친다.
     *
     * @param array<array-key, mixed> $arguments
     */
    private function _proxyMethodCall(
        string $method,
        #[SensitiveParameter]
        array $arguments,
        bool $isCallMagicMethod = false,
    ): mixed {
        if ($method === '__construct') {
            parent::__construct(...$arguments);

            return null;
        }

        $advisorList = $this->resolveAdvisorList($method);

        if ($advisorList->getAll() === []) {
            return $isCallMagicMethod
                ? $this->_proxyTargetCall('__call', [$method, ...$arguments])
                : $this->_proxyTargetCall($method, $arguments);
        }

        $methodInvoker = $this->createMethodInvoker($isCallMagicMethod);

        return (new AdvisorChainExecutor($method, $advisorList))
            ->callProxy($arguments, $methodInvoker);
    }

    /**
     * 메서드별 PointCut 값 객체를 정적 캐시에 보관해 반복 생성 비용을 줄인다.
     */
    private function resolveAdvisorList(string $method): AdvisorIterator
    {
        /** @var array<string, PointCut> $pointCutCache */
        static $pointCutCache = [];

        $className = parent::class;
        $cacheKey = $className.'@'.$method;

        if (! isset($pointCutCache[$cacheKey])) {
            $classNameVO = ClassName::fromString($className);
            $methodNameVO = MethodName::fromString($method);
            $pointCutCache[$cacheKey] = PointCut::from($classNameVO, $methodNameVO);
        }

        return $this
            ->_getAdvisorCollection()
            ->getAdvisorIterator($pointCutCache[$cacheKey]);
    }

    /**
     * 일반 메서드와 `__call` 매직 메서드의 원본 호출 방식을 분기한다.
     */
    private function createMethodInvoker(bool $isCallMagicMethod): Closure
    {
        // A fixed parameter would consume a variadic argument with the same name.
        return function (#[SensitiveParameter] &...$args) use ($isCallMagicMethod) {
            if ($isCallMagicMethod) {
                return $this->_proxyTargetCall('__call', $args);
            }

            $method = $args[0];
            unset($args[0]);

            return $this->_proxyTargetCall($method, $args);
        };
    }

    /**
     * advisor 체인이 끝난 뒤 부모 클래스의 실제 메서드를 호출한다.
     *
     * @param array<array-key, mixed> $arguments
     */
    private function _proxyTargetCall(
        string $method,
        #[SensitiveParameter] array $arguments
    ): mixed {
        return parent::$method(...$arguments);
    }
}
