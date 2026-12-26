<?php

/**
 * Class StorageFilenamePolicy
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Consts;

/**
 * Class StorageFilenamePolicy
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageFilenamePolicy
{
    public const string SAFE_DOWNLOAD_NAME_FALLBACK = 'download';

    public const string UNSAFE_UPLOAD_NAME_PATTERN = '/[%\\\\\/\x00-\x1f\x7f]/';

    public const string UNSAFE_PATH_NAME_PATTERN = '/[\/\\\\\x00-\x1f\x7f]/';

    private function __construct()
    {
    }

    public static function hasUnsafeUploadName(string $filename): bool
    {
        return $filename === ''
            || $filename !== rtrim($filename, ' .')
            || str_contains($filename, ':')
            || preg_match(self::UNSAFE_UPLOAD_NAME_PATTERN, $filename) === 1
            || in_array(
                strtolower($filename),
                ['.htaccess', '.htpasswd', '.user.ini', 'web.config'],
                true,
            );
    }

    public static function containsUnsafePathCharacter(string $filename): bool
    {
        return preg_match(self::UNSAFE_PATH_NAME_PATTERN, $filename) === 1;
    }
}
