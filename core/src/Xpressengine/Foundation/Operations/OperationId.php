<?php

/**
 * Class OperationId
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation\Operations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation\Operations;

/**
 * Class OperationId
 *
 * Composer를 불러오기 전에도 사용할 수 있는 작업 ID 규칙.
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation\Operations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class OperationId
{
    public const string PATTERN = '/^[a-f0-9]{32}$/D';

    public static function isValid(mixed $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1;
    }
}
