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
        $componentPath = (string) self::componentClass()->getStaticPropertyValue('path', '');

        $absolutePluginPath = plugins_path($componentPath);
        $relativePluginPath = str_replace(base_path(), '', $absolutePluginPath);

        return trim($relativePluginPath, characters: DIRECTORY_SEPARATOR);
    }

    public static function info($key = null, $default = null)
    {
        $info = self::hasDeclaredInfoProperty() ? static::$info : self::cachedInfoData();

        if (! $info) {
            return $default;
        }

        return $key === null ? $info : Arr::get($info, $key, $default);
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

    private static function cachedInfoData(): mixed
    {
        if (array_key_exists(static::class, self::$cachedInfo)) {
            return self::$cachedInfo[static::class];
        }

        $path = base_path(static::getPath().'/'.self::INFO_FILE);

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        return self::$cachedInfo[static::class] = include $path;
    }

    private static function componentClass(): ReflectionClass
    {
        static $classes = [];

        return $classes[static::class] ??= new ReflectionClass(static::class);
    }

    private static function hasDeclaredInfoProperty(): bool
    {
        if (! filled(static::$info)) {
            return false;
        }

        static $declared = [];

        return $declared[static::class] ??= self::componentClass()
            ->getProperty('info')->getDeclaringClass()->getName() === static::class;
    }
}
