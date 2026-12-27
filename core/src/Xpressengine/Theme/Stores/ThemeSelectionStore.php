<?php

/**
 * Class ThemeSelectionStore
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

use Xpressengine\Site\SiteHandler;
use Xpressengine\Theme\ThemeEntity;

/**
 * Class ThemeSelectionStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeSelectionStore
{
    private ?ThemeEntity $themeEntity = null;

    private ?string $selectedThemeIdentifier = null;

    private ?string $siteKey = null;

    public function __construct(
        private readonly string $blankThemeComponentId,
    ) {
    }

    public function blankThemeComponentId(): string
    {
        return $this->blankThemeComponentId;
    }

    public function select(?string $themeIdentifier): void
    {
        $this->synchronizeSite();
        $this->selectedThemeIdentifier = $themeIdentifier;
        $this->themeEntity = null;
    }

    public function selectBlankTheme(): void
    {
        $this->select($this->blankThemeComponentId);
    }

    public function selectedThemeIdentifier(): ?string
    {
        $this->synchronizeSite();

        return $this->selectedThemeIdentifier;
    }

    public function selectedTheme(): ?ThemeEntity
    {
        $this->synchronizeSite();

        return $this->themeEntity;
    }

    public function cacheSelectedTheme(?ThemeEntity $themeEntity): void
    {
        $this->synchronizeSite();
        $this->themeEntity = $themeEntity;
    }

    public function invalidateEntity(): void
    {
        $this->themeEntity = null;
    }

    public function clear(): void
    {
        $this->selectedThemeIdentifier = null;
        $this->themeEntity = null;
    }

    private function synchronizeSite(): void
    {
        $site = app()->bound(SiteHandler::class) ? (string) app(SiteHandler::class)->getCurrentSiteKey() : '';

        if ($this->siteKey !== $site) {
            $this->clear();
            $this->siteKey = $site;
        }
    }
}
