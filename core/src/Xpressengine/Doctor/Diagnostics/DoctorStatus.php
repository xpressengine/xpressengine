<?php

/**
 * Enum DoctorStatus
 *
 * @category    Doctor
 * @package     Xpressengine\Doctor\Diagnostics
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Doctor\Diagnostics;

/**
 * Enum DoctorStatus
 *
 * Doctor 점검 결과의 표준 상태값과 콘솔 표시 라벨을 정의한다.
 *
 * @category    Doctor
 * @package     Xpressengine\Doctor\Diagnostics
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
enum DoctorStatus: string
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Error = 'error';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'OK',
            self::Warning => 'WARN',
            self::Error => 'FAIL',
            self::Skipped => 'SKIP',
        };
    }
}
