<?php

/**
 * Class ClassName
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
use Xpressengine\Interception\Exceptions\InvalidClassNameException;

/**
 * Class ClassName
 *
 * interception 대상 클래스의 FQCN 형식을 보장하는 값 객체다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ClassName implements Stringable
{
    /**
     * 이미 검증된 FQCN 문자열만 내부 상태로 보관한다.
     */
    private function __construct(
        private string $value,
    ) {
    }

    /**
     * 문자열 컨텍스트에서 클래스명을 그대로 노출한다.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * 문자열을 정규화해 유효한 클래스명 값 객체로 변환한다.
     *
     * @throws InvalidClassNameException 클래스명 세그먼트 규칙을 위반한 경우
     */
    public static function fromString(string $className): self
    {
        $className = trim($className, " \t\n\r\0\x0B\\");

        if ($className === '' || ! self::isValidClassName($className)) {
            throw new InvalidClassNameException($className);
        }

        return new self($className);
    }

    /**
     * 원본 FQCN 문자열을 반환한다.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * 다른 값 객체와 같은 클래스명을 표현하는지 비교한다.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * 네임스페이스를 포함한 PHP 클래스명 규칙을 검증한다.
     */
    private static function isValidClassName(string $className): bool
    {
        $parts = explode('\\', $className);

        foreach ($parts as $part) {
            // 각 네임스페이스 세그먼트는 비어 있지 않아야 하고 PHP 클래스 식별자 규칙을 따라야 한다.
            if ($part === '' || in_array(preg_match('/^[a-zA-Z_]\w*$/', $part), [
                0,
                false,
            ], true)) {
                return false;
            }
        }

        return true;
    }
}
