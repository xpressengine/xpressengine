<?php

/**
 * Class SpotlightEntityException
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Exceptions;

/**
 * Class SpotlightEntityException
 *
 * SpotlightEntity 정규화/무결성 검증 실패를 표현한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightEntityException extends SpotlightException
{
    /**
     * 필수 필드(id/title/link 등)가 누락되었을 때 사용한다.
     */
    public static function missingRequired(string $field): self
    {
        return self::withMessage(sprintf('Required value %s does not exist.', $field));
    }

    /**
     * 필수 필드가 문자열로 정규화될 수 없을 때 사용한다.
     */
    public static function invalidValue(string $field): self
    {
        return self::withMessage(sprintf('Value %s must be stringable.', $field));
    }

    /**
     * description 필드가 문자열로 정규화될 수 없을 때 사용한다.
     */
    public static function invalidDescription(): self
    {
        return self::withMessage('Description value must be stringable.');
    }
}
