<?php

/**
 * Class ThemeInstanceName
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Values;

/**
 * Class ThemeInstanceName
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class ThemeInstanceName
{
    private const string PREFIX = 'theme.settings';

    private const int INITIAL_THEME_INSTANCE_SEQUENCE = 0;

    private function __construct()
    {
    }

    public static function resolve(string $themeInstanceId): string
    {
        return self::PREFIX.'.'.$themeInstanceId;
    }

    public static function instanceId(string $themeComponentId, int|string $sequence): string
    {
        return $themeComponentId.'.'.$sequence;
    }

    public static function normalize(string $themeInstanceIdOrName): string
    {
        if (str_starts_with($themeInstanceIdOrName, self::prefix())) {
            return $themeInstanceIdOrName;
        }

        return self::resolve($themeInstanceIdOrName);
    }

    public static function fromPath(string|array $themeInstanceIdOrPath): string
    {
        return self::normalize(self::normalizePathSegments($themeInstanceIdOrPath));
    }

    public static function valueKey(string $themeInstanceId, string|array $themeInstanceKeyPath): string
    {
        return self::normalize($themeInstanceId.'.'.self::normalizePathSegments($themeInstanceKeyPath));
    }

    public static function isDefault(string $themeInstanceId): bool
    {
        return str_ends_with($themeInstanceId, '.'.self::INITIAL_THEME_INSTANCE_SEQUENCE);
    }

    public static function nextSequence(string $themeInstanceName): int
    {
        $pattern = '/\A'.preg_quote(self::prefix(), '/').'.+\.(\d+)\z/';

        if (preg_match($pattern, $themeInstanceName, $matches) !== 1) {
            return self::INITIAL_THEME_INSTANCE_SEQUENCE;
        }

        return (int) $matches[1] + 1;
    }

    public static function prefix(): string
    {
        return self::PREFIX.'.';
    }

    private static function normalizePathSegments(string|array $themeInstanceKeyPath): string
    {
        if (is_array($themeInstanceKeyPath)) {
            return implode('.', $themeInstanceKeyPath);
        }

        return $themeInstanceKeyPath;
    }
}
