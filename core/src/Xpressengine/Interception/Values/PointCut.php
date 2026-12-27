<?php

/**
 * Class PointCut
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
use Throwable;
use Xpressengine\Interception\Exceptions\InvalidPointCutFormatException;

/**
 * Class PointCut
 *
 * `ClassName@methodName` 조합을 표현하는 interception pointcut 값 객체다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class PointCut implements Stringable
{
    /**
     * 이미 검증된 클래스명과 메서드명 조합만 내부 상태로 보관한다.
     */
    private function __construct(
        private ClassName $className,
        private MethodName $methodName,
    ) {
    }

    /**
     * 문자열 컨텍스트에서 canonical pointcut 문자열을 반환한다.
     */
    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * 문자열 pointcut을 파싱해 값 객체로 변환한다.
     *
     * @throws InvalidPointCutFormatException 형식이 잘못됐거나 내부 값 객체 생성이 실패한 경우
     */
    public static function fromString(string $pointCutString): self
    {
        $pointCutString = trim($pointCutString);
        $parts = explode('@', $pointCutString);

        if ($pointCutString === '' || count($parts) !== 2) {
            throw new InvalidPointCutFormatException($pointCutString);
        }

        [$classNameStr, $methodNameStr] = $parts;

        if ($classNameStr === '' || $methodNameStr === '') {
            throw new InvalidPointCutFormatException($pointCutString);
        }

        try {
            return new self(
                ClassName::fromString($classNameStr),
                MethodName::fromString($methodNameStr),
            );
        } catch (Throwable $throwable) {
            throw new InvalidPointCutFormatException(
                $pointCutString,
                (int) $throwable->getCode(),
                previous: $throwable,
            );
        }
    }

    /**
     * 이미 검증된 클래스명과 메서드명 값 객체로 pointcut을 만든다.
     */
    public static function from(ClassName $className, MethodName $methodName): self
    {
        return new self($className, $methodName);
    }

    /**
     * 대상 클래스 값을 반환한다.
     */
    public function getClassName(): ClassName
    {
        return $this->className;
    }

    /**
     * pointcut을 canonical 문자열 형식으로 직렬화한다.
     */
    public function toString(): string
    {
        return $this->className->toString().'@'.$this->methodName->toString();
    }

    /**
     * 클래스명과 메서드명이 모두 같은 pointcut인지 비교한다.
     */
    public function equals(self $other): bool
    {
        return $this->className->equals($other->className)
            && $this->methodName->equals($other->methodName);
    }
}
