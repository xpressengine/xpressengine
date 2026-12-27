<?php

/**
 * Class ResolveAssignedThemeAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Actions;

use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Theme\Stores\SiteThemeConfigStore;
use Xpressengine\Theme\Stores\ThemeSelectionStore;
use Xpressengine\Theme\ThemeEntity;

/**
 * Class ResolveAssignedThemeAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ResolveAssignedThemeAction
{
    public function __construct(
        private SiteThemeConfigStore $siteThemeConfigStore,
        private ThemeSelectionStore $themeSelectionStore,
        private MobileDetector $mobileDetector,
        private ResolveThemeAction $resolveThemeAction,
    ) {
    }

    public function resolveAssignedTheme(): ?ThemeEntity
    {
        $selectedTheme = $this->resolveSelectedTheme();

        if ($selectedTheme instanceof ThemeEntity) {
            return $selectedTheme;
        }

        $deviceMode = $this->resolveDeviceMode();
        $siteThemeId = $this->siteThemeConfigStore->loadSiteThemeId($deviceMode);

        if (! is_string($siteThemeId) || $siteThemeId === '') {
            return null;
        }

        $this->themeSelectionStore->select($siteThemeId);

        return $this->resolveSelectedTheme();
    }

    private function resolveSelectedTheme(): ?ThemeEntity
    {
        $selectedThemeIdentifier = $this->themeSelectionStore->selectedThemeIdentifier();

        if ($selectedThemeIdentifier === null) {
            return null;
        }

        $selectedTheme = $this->themeSelectionStore->selectedTheme();

        if ($selectedTheme instanceof ThemeEntity) {
            return $selectedTheme;
        }

        return $this->resolveSelectedThemeById($selectedThemeIdentifier);
    }

    private function resolveSelectedThemeById(string $id): ?ThemeEntity
    {
        $selectedTheme = $this->resolveThemeAction->resolve($id);

        if (! $selectedTheme instanceof ThemeEntity) {
            return null;
        }

        $this->themeSelectionStore->cacheSelectedTheme($selectedTheme);

        return $selectedTheme;
    }

    private function resolveDeviceMode(): string
    {
        return $this->mobileDetector->detectDeviceMode(request())->value;
    }
}
