<?php

/**
 * Enum LoggerGroupKey
 *
 * @category    Log
 * @package     Xpressengine\Log\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Enums;

/**
 * Enum LoggerGroupKey
 *
 * Logger register container에서 사용하는 그룹 키를 정의한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Enums
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
enum LoggerGroupKey: string
{
    /**
     * 관리자 로그 그룹.
     */
    case ADMIN = 'admin/logger';

    /**
     * 플러그인 로그 그룹.
     */
    case PLUGIN = 'plugin/logger';

    /**
     * 지원하는 전체 그룹 키 문자열 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $groupKey): string => $groupKey->value,
            self::cases(),
        );
    }
}
