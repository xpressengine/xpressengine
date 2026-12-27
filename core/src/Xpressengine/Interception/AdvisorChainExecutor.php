<?php

/**
 * Class AdvisorChainExecutor
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception;

use Closure;
use LogicException;
use ReflectionReference;
use SensitiveParameter;
use Xpressengine\Interception\Advisor\Advisor;
use Xpressengine\Interception\Advisor\AdvisorIterator;

/**
 * Class AdvisorChainExecutor
 *
 * Advisor 체인을 순차 실행하는 Decorator 진입점이다.
 *
 * @see AdvisorIterator
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AdvisorChainExecutor
{
    private ?Closure $originMethodCall = null;

    private array $arguments = [];

    public function __construct(
        private readonly string $targetMethodName,
        private readonly AdvisorIterator $advisorList,
    ) {
    }

    /**
     * 다음 advisor를 실행하고, 더 이상 advisor가 없으면 원본 메서드를 호출한다.
     *
     * `originMethodCall`이 초기화되지 않은 상태는 정상 흐름이 아니므로 예외로 처리한다.
     */
    public function __invoke(#[SensitiveParameter] mixed ...$args): mixed
    {
        foreach ($args as $key => $value) {
            if (
                array_key_exists($key, $this->arguments)
                && ReflectionReference::fromArrayElement($this->arguments, $key) !== null
            ) {
                $this->arguments[$key] = $value;
                $args[$key] = &$this->arguments[$key];
            }
        }

        return $this->dispatch($args);
    }

    /**
     * 현재 호출 인자와 원본 메서드 invoker를 바인딩한 뒤 advisor 체인을 시작한다.
     *
     * @param array<array-key, mixed> $args
     *
     * PHP의 호출 모델상 `void` 메서드도 interception 경로에서는 `null` 반환처럼 관찰될 수 있다.
     */
    public function callProxy(
        #[SensitiveParameter]
        array $args,
        Closure $originMethodCall,
    ): mixed {
        $this->originMethodCall = $originMethodCall;

        return $this->dispatch($args);
    }

    private function dispatch(#[SensitiveParameter] array $args): mixed
    {
        $advisor = $this->advisorList->next();

        if ($advisor instanceof Advisor) {
            $this->arguments = $args;

            return ($advisor->advice)($this, ...$args);
        }
        $closure = $this->originMethodCall;

        if (! $closure instanceof Closure) {
            throw new LogicException('Origin method call is not initialized.');
        }

        $method = $this->targetMethodName;

        return $closure($method, ...$args);
    }
}
