<?php

/**
 * Class MethodName
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Values;

use Stringable;
use Xpressengine\Interception\Exceptions\InvalidMethodNameException;

/**
 * Class MethodName
 *
 * interception 대상 메서드명의 형식을 보장하는 값 객체다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class MethodName implements Stringable
{
    /**
     * 이미 검증된 메서드명 문자열만 내부 상태로 보관한다.
     */
    private function __construct(
        private string $value,
    ) {
    }

    /**
     * 문자열 컨텍스트에서 메서드명을 그대로 노출한다.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * 문자열을 정규화해 유효한 메서드명 값 객체로 변환한다.
     *
     * @throws InvalidMethodNameException PHP 메서드 식별자 규칙을 위반한 경우
     */
    public static function fromString(string $methodName): self
    {
        $methodName = trim($methodName);

        if ($methodName === '' || ! preg_match('/^[a-zA-Z_]\w*$/', $methodName)) {
            // 빈 값이거나 PHP 메서드 식별자 규칙을 벗어나면 pointcut 대상 메서드명으로 사용할 수 없다.
            throw new InvalidMethodNameException($methodName);
        }

        return new self($methodName);
    }

    /**
     * 원본 메서드명 문자열을 반환한다.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * 다른 값 객체와 같은 메서드명을 표현하는지 비교한다.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
