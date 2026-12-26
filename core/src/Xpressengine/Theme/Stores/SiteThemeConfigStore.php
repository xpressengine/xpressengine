<?php

/**
 * Class SiteThemeConfigStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Stores;

use Xpressengine\Config\ConfigManager;
use Xpressengine\Device\Enums\DeviceMode;

/**
 * Class SiteThemeConfigStore
 *
 * 사이트 기본 Theme 선택값의 저장/조회 규칙을 캡슐화한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SiteThemeConfigStore
{
    /**
     * 사이트 기본 테마(desktop/mobile) 선택값을 저장/조회할 ConfigManager value key다.
     */
    private const string SITE_THEME_VALUE_KEY = 'theme.setting.siteTheme';

    public function __construct(
        private ConfigManager $configManager,
    ) {
    }

    /**
     * site theme config를 전체 map 또는 mode별 값으로 저장한다.
     *
     * siteThemeSelection은 사이트 기본 Theme 선택값이다.
     * 저장 value는 ConfigManager 저장 name(`themeConfigName`)이 아니라, ThemeHandler가 선택할 공개 Theme 식별자다.
     * - array: desktop/mobile mode별 `themeConfigId` map. 예: `theme/together@together.1`
     * - string: 특정 device mode에 저장할 `themeConfigId`. 예: `theme/together@together.1`
     *
     * @param string|array<string, string> $siteThemeSelection
     */
    public function persistSiteTheme(string|array $siteThemeSelection, DeviceMode|string|null $deviceMode = null): void
    {
        if (is_array($siteThemeSelection)) {
            // 전체 map 저장 시에는 `theme.setting.siteTheme` 아래 desktop/mobile 값을 함께 보관한다.
            $this->configManager->setVal(self::SITE_THEME_VALUE_KEY, $siteThemeSelection);

            return;
        }

        // ConfigManager treats the final path segment as the value key.
        $mode = $this->resolveDeviceMode($deviceMode) ?? DeviceMode::DESKTOP;
        $selection = $this->loadSiteThemeId();

        if (! is_array($selection)) {
            $selection = is_string($selection) ? array_fill_keys(
                ['desktop', 'mobile'],
                $selection,
            ) : [];
        }
        $selection[$mode->value] = $siteThemeSelection;
        $this->configManager->setVal(self::SITE_THEME_VALUE_KEY, $selection);
    }

    /**
     * site theme config를 전체 map 또는 mode별 id로 조회한다.
     */
    public function loadSiteThemeId(DeviceMode|string|null $deviceMode = null): mixed
    {
        // 저장값은 전체 map일 수도 있고, legacy 경로에서 단일 Theme 식별자일 수도 있다.
        $siteThemeSelection = $this->configManager->getVal(
            key: self::SITE_THEME_VALUE_KEY,
        );

        if ($siteThemeSelection === null) {
            $siteThemeSelection = $this->configManager->get(self::SITE_THEME_VALUE_KEY)?->getPureAll();
        }
        $resolvedDeviceMode = $this->resolveDeviceMode($deviceMode);

        if ($resolvedDeviceMode === null || ! is_array($siteThemeSelection)) {
            return $siteThemeSelection;
        }

        return $siteThemeSelection[$resolvedDeviceMode->value] ?? null;
    }

    /**
     * legacy 문자열 mode와 DeviceMode enum을 같은 내부 표현으로 정규화한다.
     *
     * 허용되지 않는 문자열은 호출부가 fallback 정책을 적용할 수 있도록 null로 반환한다.
     */
    private function resolveDeviceMode(DeviceMode|string|null $deviceMode): ?DeviceMode
    {
        if ($deviceMode instanceof DeviceMode) {
            return $deviceMode;
        }

        if (! is_string($deviceMode)) {
            return null;
        }

        return DeviceMode::tryFrom($deviceMode);
    }
}
