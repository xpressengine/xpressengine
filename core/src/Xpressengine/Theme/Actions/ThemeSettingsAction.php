<?php

/**
 * Class ThemeSettingsAction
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

use InvalidArgumentException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Theme\Exceptions\ThemeNotSupportedException;
use Xpressengine\Theme\Stores\ThemeComponentStore;
use Xpressengine\Theme\Stores\ThemeEntityCacheStore;
use Xpressengine\Theme\Stores\ThemeInstanceStore;
use Xpressengine\Theme\Stores\ThemeSelectionStore;
use Xpressengine\Theme\ThemeEntity;

/**
 * Class ThemeSettingsAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeSettingsAction
{
    private const string CONFIG_TITLE_KEY = '_configTitle';

    private const string CONFIG_ID_KEY = '_configId';

    public function __construct(
        protected ThemeComponentStore $themeComponentStore,
        protected ThemeInstanceStore $themeInstanceStore,
        protected ThemeEntityCacheStore $themeEntityCacheStore,
        protected ResolveThemeAction $resolveThemeAction,
        protected ThemeSettingFileAction $themeSettingFileAction,
        private ThemeSelectionStore $themeSelectionStore,
    ) {
    }

    public function create(string $themeComponentId, string $title): string
    {
        $entity = $this->resolveConfigurableTheme($themeComponentId);
        $componentId = $this->themeComponentStore->normalizeThemeComponentId($entity->getId());
        $id = $this->themeInstanceStore->resolveNextThemeInstanceId($componentId);

        try {
            $this->themeInstanceStore->persistThemeInstanceValue(
                $id,
                self::CONFIG_TITLE_KEY,
                $title,
            );
        } finally {
            $this->invalidate();
        }

        return $id;
    }

    public function update(string $themeInstanceId, array $themeSettingPayload): void
    {
        $entity = $this->resolveConfigurableTheme($themeInstanceId);
        $payload = $this->normalizePayload($themeSettingPayload, $themeInstanceId);

        try {
            $resolved = $this->resolvePayload($entity, $payload);
            $this->themeInstanceStore->persistThemeInstance($themeInstanceId, $resolved);
        } finally {
            $this->invalidate();
        }
    }

    public function delete(string $themeInstanceId): void
    {
        $entity = $this->resolveConfigurableTheme($themeInstanceId);
        $config = $entity->setting();

        if (! $config instanceof ConfigEntity) {
            return;
        }

        try {
            $this->themeSettingFileAction->deleteThemeConfigFileBindings($themeInstanceId);
            $this->themeInstanceStore->deleteThemeInstance($themeInstanceId);
        } finally {
            $this->invalidate();
        }
    }

    private function normalizePayload(array $payload, string $instanceId): array
    {
        unset($payload['_token'], $payload['_method']);
        $payload[self::CONFIG_ID_KEY] = $instanceId;

        return array_map(static fn (mixed $value): mixed => $value ?? '', $payload);
    }

    private function resolvePayload(ThemeEntity $entity, array $payload): array
    {
        $config = $entity->setting();

        if (! $config instanceof ConfigEntity) {
            throw new InvalidArgumentException('A stored theme configuration is required.');
        }

        $id = $payload[self::CONFIG_ID_KEY];
        $storedId = $config->get(self::CONFIG_ID_KEY);

        if (filled($storedId) && $storedId !== $id) {
            throw new InvalidArgumentException('Mismatched theme configuration ID.');
        }

        if ($storedId !== $id) {
            $config = clone $config;
            $config->set(self::CONFIG_ID_KEY, $id);
        }

        $payload = $this->themeSettingFileAction->resolveFileReferences($config, $payload);
        $resolved = $entity->resolveSetting($payload);
        $resolved[self::CONFIG_ID_KEY] = $id;

        return $resolved + array_intersect_key($payload, [self::CONFIG_TITLE_KEY => true]);
    }

    private function resolveConfigurableTheme(string $themeIdentifier): ThemeEntity
    {
        $entity = $this->resolveThemeAction->resolve($themeIdentifier);

        if (! $entity instanceof ThemeEntity || ! $entity->hasSetting()) {
            throw ThemeNotSupportedException::setting();
        }

        return $entity;
    }

    private function invalidate(): void
    {
        $this->themeEntityCacheStore->clear();
        $this->themeSelectionStore->invalidateEntity();
    }
}
