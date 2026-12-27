<?php

/**
 * Enum ZipExtractionPolicy
 *
 * @category    Support
 * @package     Xpressengine\Support\Archive
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Support\Archive;

use RuntimeException;

/**
 * Enum ZipExtractionPolicy
 *
 * @category    Support
 * @package     Xpressengine\Support\Archive
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
enum ZipExtractionPolicy
{
    case CoreRelease;
    case Plugin;

    public const int MAX_ARCHIVE_BYTES = 256 * 1_024 * 1_024;

    public const int MAX_ENTRIES = 20_000;

    public const int MAX_FILE_BYTES = 128 * 1_024 * 1_024;

    public const int MAX_TOTAL_BYTES = 512 * 1_024 * 1_024;

    public const int MAX_RATIO = 200;

    public const int MAX_PATH_DEPTH = 64;

    public const int MAX_PATH_BYTES = 4_096;

    public const int MAX_SEGMENT_BYTES = 255;

    public static function maxArchiveBytes(): int
    {
        $limit = config('xe.zip.max_archive_bytes', self::MAX_ARCHIVE_BYTES);

        if (! is_int($limit) || $limit < 1) {
            throw new RuntimeException('Invalid ZIP archive size limit.');
        }

        return $limit;
    }

    /**
     * 디렉터리 이름도 검사해 금지된 경로 아래의 파일까지 차단한다.
     */
    public function allowsSegment(string $segment, bool $isRootFile): bool
    {
        return match (strtolower($segment)) {
            '.env', '.git', '.user.ini', '.htpasswd' => false,
            '.htaccess', 'web.config' => $this === self::CoreRelease && $isRootFile,
            default => true,
        };
    }
}
