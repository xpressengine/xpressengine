<?php

/**
 * Class StorageFilename
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Support;

use InvalidArgumentException;
use Xpressengine\Storage\Consts\StorageFilenamePolicy;

/**
 * Class StorageFilename
 *
 * Storage 내부 저장 파일명으로 사용할 수 없는 경로 문자를 차단한다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageFilename
{
    /**
     * 파일명이 빈 값, 디렉터리 참조, 경로 구분자를 포함하지 않는지 보장한다.
     */
    public static function ensureSafe(string $filename): string
    {
        // 빈 문자열과 현재/상위 디렉터리 참조는 실제 저장 파일명으로 사용할 수 없다.
        if (
            blank($filename)
            || $filename === '.'
            || $filename === '..'
        ) {
            throw new InvalidArgumentException('Storage filename must not be empty or a directory reference.');
        }

        // 저장 파일명은 단일 basename이어야 하므로 경로 구분자와 제어 문자를 차단한다.
        if (StorageFilenamePolicy::containsUnsafePathCharacter($filename)) {
            throw new InvalidArgumentException('Storage filename must not contain path separators or control characters.');
        }

        return $filename;
    }
}
