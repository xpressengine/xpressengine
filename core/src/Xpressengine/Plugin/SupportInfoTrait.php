<?php

/**
 * Trait SupportInfoTrait
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Plugin;

use ErrorException;
use Illuminate\Support\Arr;
use ReflectionClass;

/**
 * Trait SupportInfoTrait
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait SupportInfoTrait
{
    private const string INFO_FILE = 'info.php';

    private const string SETTING_DECLARATION_KEY = 'setting';

    private static $cachedInfo = [];

    protected static $info = [];

    public static function supportDesktop(): bool
    {
        return static::info(key: 'support.desktop') !== null;
    }

    public static function supportMobile(): bool
    {
        return static::info(key: 'support.mobile') !== null;
    }

    public static function getPath()
    {
        $componentPath = '';
        $pathProperty = 'path';

        if (property_exists(static::class, property: $pathProperty)) {
            $componentPath = (string) static::${$pathProperty};
        }

        $absolutePluginPath = plugins_path($componentPath);
        $relativePluginPath = str_replace(base_path(), '', $absolutePluginPath);

        return trim($relativePluginPath, characters: DIRECTORY_SEPARATOR);
    }

    public static function info($key = null, $default = null)
    {
        if (self::hasDeclaredInfoProperty()) {
            $declaredInfo = static::$info;

            if ($key !== null) {
                return self::readInfoValue($declaredInfo, $key, $default);
            }

            return $declaredInfo;
        }

        $cachedInfo = self::cachedInfoData($default);

        if ($cachedInfo) {
            if ($key !== null) {
                return self::readInfoValue($cachedInfo, $key, $default);
            }

            return $cachedInfo;
        }

        return null;
    }

    protected static function settingDeclaration(): mixed
    {
        return static::info(
            key: self::SETTING_DECLARATION_KEY,
        );
    }

    protected static function settingViewDeclaration(): ?string
    {
        $setting = static::settingDeclaration();

        return is_string($setting)
            ? $setting
            : null;
    }

    protected static function settingFormSchema(): ?array
    {
        $setting = static::settingDeclaration();

        return is_array($setting)
            ? $setting
            : null;
    }

    private static function cachedInfoData(mixed $default): mixed
    {
        if (array_key_exists(static::class, static::$cachedInfo)) {
            return Arr::get(static::$cachedInfo, static::class);
        }

        try {
            static::$cachedInfo[static::class] = include self::infoFilePath();
        } catch (ErrorException) {
            return $default;
        }

        return Arr::get(
            static::$cachedInfo,
            key: static::class,
        );
    }

    private static function readInfoValue(mixed $cachedInfo, mixed $key, mixed $default): mixed
    {
        return Arr::get($cachedInfo, $key, $default);
    }

    private static function infoFilePath(): string
    {
        return base_path(
            path: static::getPath().'/'.self::INFO_FILE,
        );
    }

    private static function hasDeclaredInfoProperty(): bool
    {
        if (! property_exists(static::class, 'info')) {
            return false;
        }

        $reflectionClass = new ReflectionClass(static::class);

        if (! $reflectionClass->hasProperty('info')) {
            return false;
        }

        if ($reflectionClass->getProperty('info')->getDeclaringClass()->getName() !== static::class) {
            return false;
        }

        return filled(static::$info);
    }
}
