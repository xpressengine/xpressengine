<?php

/**
 * Class ThemeHandler
 *
 * @category    Theme
 * @package     Xpressengine\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Theme;

use Closure;
use Illuminate\Contracts\View\Factory;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Http\Request;
use Xpressengine\Theme\Actions\RenderSettingThemeAction;
use Xpressengine\Theme\Actions\ResolveAssignedThemeAction;
use Xpressengine\Theme\Actions\ResolveThemeAction;
use Xpressengine\Theme\Stores\SiteThemeConfigStore;
use Xpressengine\Theme\Stores\ThemeComponentStore;
use Xpressengine\Theme\Stores\ThemeEntityCacheStore;
use Xpressengine\Theme\Stores\ThemeInstanceStore;
use Xpressengine\Theme\Stores\ThemeSelectionStore;

/**
 * Class ThemeHandler
 *
 * @category    Theme
 * @package     Xpressengine\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ThemeHandler
{
    public string $configDelimiter = '.';

    protected ?Closure $mobileResolver = null;

    public function __construct(
        protected ThemeComponentStore $themeComponentStore,
        protected ThemeInstanceStore $themeInstanceStore,
        protected SiteThemeConfigStore $siteThemeConfigStore,
        protected ThemeEntityCacheStore $themeEntityCacheStore,
        protected ThemeSelectionStore $themeSelectionStore,
        protected ResolveAssignedThemeAction $resolveAssignedThemeAction,
        protected Factory $viewFactory,
        protected RenderSettingThemeAction $renderSettingThemeAction,
        protected ResolveThemeAction $resolveThemeAction,
    ) {
    }

    public function getViewFactory(): Factory
    {
        return $this->viewFactory;
    }

    public function setMobileResolver(Closure $callback): void
    {
        $this->mobileResolver = $callback;
    }

    public function getMobileResolver(): Closure
    {
        return $this->mobileResolver ?? static function (): bool {
            $request = request();

            return $request instanceof Request && $request->isMobile();
        };
    }

    public function getCacheFilePath(string $themeFilePath): string
    {
        return $this->themeEntityCacheStore->resolveCacheFilePath($themeFilePath);
    }

    public function hasCache(string $themeFilePath): bool
    {
        return $this->themeEntityCacheStore->hasCache($themeFilePath);
    }

    public function selectTheme(string $themeIdentifier): void
    {
        $this->selectThemeIdentifier($themeIdentifier);
    }

    public function selectThemeIdentifier(string $themeIdentifier): void
    {
        $this->themeSelectionStore->select($themeIdentifier);
    }

    public function selectSiteTheme(?string $mode = null): void
    {
        $identifier = $this->getSiteThemeId($this->resolveDeviceMode($mode));

        if (! is_string($identifier) || $identifier === '') {
            $this->themeSelectionStore->clear();

            return;
        }

        $this->selectThemeIdentifier($identifier);
    }

    private function resolveDeviceMode(?string $mode): string
    {
        if ($mode !== null) {
            return $mode;
        }

        $resolver = $this->getMobileResolver();

        return $resolver() === true ? DeviceMode::MOBILE->value : DeviceMode::DESKTOP->value;
    }

    public function selectBlankTheme(): void
    {
        $this->themeSelectionStore->selectBlankTheme();
    }

    public function blankThemeComponentId(): string
    {
        return $this->themeSelectionStore->blankThemeComponentId();
    }

    public function deselectTheme(): void
    {
        $this->selectBlankTheme();
    }

    public function getSelectedTheme(): ?ThemeEntity
    {
        $id = $this->themeSelectionStore->selectedThemeIdentifier();

        if ($id === null) {
            return null;
        }
        $entity = $this->themeSelectionStore->selectedTheme();

        if (! $entity instanceof ThemeEntity) {
            $entity = $this->loadThemeEntity($id);
            $this->themeSelectionStore->cacheSelectedTheme($entity);
        }

        return $entity;
    }

    public function resolveAssignedTheme(): ?ThemeEntity
    {
        return $this->resolveAssignedThemeAction->resolveAssignedTheme();
    }

    public function getTheme(string $themeIdentifier): ?ThemeEntity
    {
        return $this->loadThemeEntity($themeIdentifier);
    }

    public function renderSettingTheme(string $themeInstanceName): string
    {
        return $this->renderSettingThemeAction->renderSetting($themeInstanceName);
    }

    public function setSiteTheme(string|array $id, ?string $mode = null): void
    {
        $this->siteThemeConfigStore->persistSiteTheme($id, $mode);
    }

    public function getSiteThemeId(?string $mode = null): mixed
    {
        return $this->siteThemeConfigStore->loadSiteThemeId($mode);
    }

    public function getAllTheme(): array
    {
        return $this->hydrateThemeCollection($this->themeComponentStore->resolveThemeComponentClasses());
    }

    public function getAllSettingsTheme(): array
    {
        return $this->hydrateThemeCollection($this->themeComponentStore->resolveSettingsThemeComponentClasses());
    }

    public function getAllThemeSupportingMobile(): array
    {
        return $this->filterThemeCollection(
            $this->getAllTheme(),
            static fn (ThemeEntity $theme): bool => $theme->supportMobile(),
        );
    }

    public function getAllThemeSupportingDesktop(): array
    {
        return $this->filterThemeCollection(
            $this->getAllTheme(),
            static fn (ThemeEntity $theme): bool => $theme->supportDesktop(),
        );
    }

    private function filterThemeCollection(array $themes, callable $callback): array
    {
        return array_filter($themes, static fn (mixed $theme): bool => $theme instanceof ThemeEntity && $callback($theme));
    }

    private function clearThemeCache(): void
    {
        $this->themeEntityCacheStore->clear();
        $this->themeSelectionStore->invalidateEntity();
    }

    public function hasThemeInstance(string $themeInstanceId): bool
    {
        return $this->themeInstanceStore->hasThemeInstance($themeInstanceId);
    }

    public function getThemeInstance(string|array $themeInstanceIdOrPath, bool $create = false): ?ConfigEntity
    {
        return $this->themeInstanceStore->loadThemeInstance($themeInstanceIdOrPath, $create);
    }

    public function setThemeInstance(string $themeInstanceId, array|string $config, mixed $configValue = null): void
    {
        if (! is_array($config)) {
            $this->setThemeInstanceValueByKey($themeInstanceId, $config, $configValue);

            return;
        }

        $this->setThemeInstancePayload($themeInstanceId, $config);
    }

    public function setThemeInstancePayload(string $themeInstanceId, array $themeInstancePayload): void
    {
        try {
            $this->themeInstanceStore->persistThemeInstance($themeInstanceId, $themeInstancePayload);
        } finally {
            $this->clearThemeCache();
        }
    }

    public function setThemeInstanceValue(string $themeInstanceId, string|array $configPath, mixed $configValue): void
    {
        $this->setThemeInstanceValueByKey($themeInstanceId, $configPath, $configValue);
    }

    public function setThemeInstanceValueByKey(string $themeInstanceId, string|array $themeInstanceKeyPath, mixed $themeInstanceValue): void
    {
        try {
            $this->themeInstanceStore->persistThemeInstanceValue(
                $themeInstanceId,
                $themeInstanceKeyPath,
                $themeInstanceValue,
            );
        } finally {
            $this->clearThemeCache();
        }
    }

    public function createThemeInstance(string $themeComponentId, string $title): string
    {
        $id = $this->themeInstanceStore->resolveNextThemeInstanceId(themeComponentId: $themeComponentId);
        $this->setThemeInstanceValueByKey($id, '_configTitle', $title);

        return $id;
    }

    public function deleteThemeInstance(string $themeInstanceId): void
    {
        try {
            $this->themeInstanceStore->deleteThemeInstance($themeInstanceId);
        } finally {
            $this->clearThemeCache();
        }
    }

    public function getThemeInstanceList(string $themeComponentId): array
    {
        return $this->themeInstanceStore->loadThemeInstanceList($themeComponentId);
    }

    public function loadThemeEntity(string $themeIdentifier): ?ThemeEntity
    {
        return $this->resolveThemeAction->resolve($themeIdentifier);
    }

    private function hydrateThemeCollection(array $classes): array
    {
        foreach (array_keys($classes) as $id) {
            $classes[$id] = $this->getTheme($id);
        }

        return $classes;
    }
}
