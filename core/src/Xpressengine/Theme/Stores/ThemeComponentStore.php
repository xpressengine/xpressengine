<?php

/**
 * Class ThemeComponentStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Stores;

use Xpressengine\Plugin\PluginRegister;

/**
 * PluginRegister 경계에서 Theme component 조회를 담당한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final readonly class ThemeComponentStore
{
    /**
     * PluginRegister에서 일반 사이트 Theme 컴포넌트 group을 조회할 때 사용하는 key다.
     */
    private const string THEME_GROUP_KEY = 'theme';

    /**
     * PluginRegister에서 설정(관리)용 Theme 컴포넌트 group을 조회할 때 사용하는 key다.
     */
    private const string SETTINGS_THEME_GROUP_KEY = 'settingsTheme';

    public function __construct(
        private PluginRegister $pluginRegister,
    ) {
    }

    /**
     * Theme component id에 등록된 component class-string 후보를 조회한다.
     */
    public function findThemeComponentClass(string $themeComponentIdOrConfigId): ?string
    {
        $themeComponentClass = $this->pluginRegister->get(
            $this->normalizeThemeComponentId($themeComponentIdOrConfigId),
        );

        return is_string($themeComponentClass) ? $themeComponentClass : null;
    }

    /**
     * 일반 Theme group에 등록된 component class-string 후보 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function resolveThemeComponentClasses(): array
    {
        return $this->resolveComponentClasses(
            componentType: self::THEME_GROUP_KEY,
        );
    }

    /**
     * 관리페이지 Theme group에 등록된 component class-string 후보 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function resolveSettingsThemeComponentClasses(): array
    {
        return $this->resolveComponentClasses(
            componentType: self::SETTINGS_THEME_GROUP_KEY,
        );
    }

    /**
     * instance config suffix가 붙은 Theme id에서 component id만 분리한다.
     */
    public function normalizeThemeComponentId(string $themeComponentIdOrConfigId): string
    {
        return explode('.', $themeComponentIdOrConfigId, 2)[0];
    }

    /**
     * PluginRegister의 component group 반환값을 문자열 class 후보만 남긴 배열로 정규화한다.
     *
     * @return array<string, string>
     */
    private function resolveComponentClasses(string $componentType): array
    {
        $componentClasses = $this->pluginRegister->get(
            $componentType,
        );

        if (! is_array($componentClasses)) {
            return [];
        }

        return array_filter(
            $componentClasses,
            is_string(...),
        );
    }
}
