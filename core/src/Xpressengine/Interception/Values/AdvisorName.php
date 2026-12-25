<?php

/**
 * Class AdvisorName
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
use Xpressengine\Interception\Exceptions\InvalidAdvisorNameException;

/**
 * Class AdvisorName
 *
 * advisor 식별자 문자열의 형식을 보장하는 값 객체다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class AdvisorName implements Stringable
{
    /**
     * 이미 검증된 advisor 이름 문자열만 내부 상태로 보관한다.
     */
    private function __construct(
        private string $value,
    ) {
    }

    /**
     * 문자열 컨텍스트에서 advisor 이름을 그대로 노출한다.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * 문자열을 정규화해 유효한 advisor 이름 값 객체로 변환한다.
     *
     * @throws InvalidAdvisorNameException 빈 값이거나 세그먼트 규칙을 위반한 경우
     */
    public static function fromString(string $advisorName): self
    {
        $advisorName = trim($advisorName);

        if ($advisorName === '' || ! self::isValidAdvisorName($advisorName)) {
            throw new InvalidAdvisorNameException($advisorName);
        }

        return new self($advisorName);
    }

    /**
     * 원본 advisor 이름 문자열을 반환한다.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * 다른 값 객체와 논리적으로 같은 advisor 이름인지 비교한다.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * advisor 이름을 점(`.`) 구분 세그먼트 규칙으로 검증한다.
     */
    private static function isValidAdvisorName(string $advisorName): bool
    {
        $parts = explode('.', $advisorName);

        foreach ($parts as $part) {
            // 빈 세그먼트와 PHP 식별자 규칙을 벗어난 세그먼트는 advisor 이름으로 허용하지 않는다.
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
