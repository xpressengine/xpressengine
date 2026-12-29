<?php

/**
 * Class ThemeInstanceStore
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

use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Theme\Values\ThemeInstanceName;

/**
 * Class ThemeInstanceStore
 *
 * Theme instance 저장 경계를 ConfigManager 중심으로 감싼다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeInstanceStore
{
    public function __construct(
        private ConfigManager $configManager,
        private ThemeInstanceHierarchyStore $themeInstanceHierarchyStore,
    ) {
    }

    /**
     * 공개 theme instance id 또는 저장 name의 존재 여부를 확인한다.
     */
    public function hasThemeInstance(string $themeInstanceIdOrName): bool
    {
        $normalizedThemeInstanceName = ThemeInstanceName::normalize(
            $themeInstanceIdOrName,
        );

        return $this->findThemeInstance($normalizedThemeInstanceName) instanceof ConfigEntity;
    }

    /**
     * theme instance id/path를 저장 name으로 변환해 조회하고, 필요하면 생성한다.
     *
     * createIfMissing=true면 비어 있는 root config를 즉시 생성한다.
     */
    public function loadThemeInstance(string|array $themeInstanceIdOrPath, bool $createIfMissing = false): ?ConfigEntity
    {
        $themeInstanceName = ThemeInstanceName::fromPath(
            $themeInstanceIdOrPath,
        );

        if ($createIfMissing && ! $this->hasThemeInstance($themeInstanceName)) {
            return $this->configManager->set($themeInstanceName, []);
        }

        return $this->fetchThemeInstance(
            $themeInstanceName,
        );
    }

    /**
     * 공개 theme instance id에 해당하는 ConfigManager 저장 name 아래 payload 전체를 저장한다.
     *
     * @param array<string, mixed> $themeInstancePayload
     */
    public function persistThemeInstance(string $themeInstanceId, array $themeInstancePayload): void
    {
        $themeInstanceName = ThemeInstanceName::fromPath(
            $themeInstanceId,
        );

        $this->configManager->set(
            $themeInstanceName,
            $themeInstancePayload,
        );
    }

    /**
     * theme instance id와 설정 key path를 합친 value key에 단일 값을 저장한다.
     */
    public function persistThemeInstanceValue(
        string $themeInstanceId,
        string|array $themeInstanceKeyPath,
        mixed $themeInstanceValue,
    ): void {
        $themeInstanceValueKey = ThemeInstanceName::valueKey(
            $themeInstanceId,
            $themeInstanceKeyPath,
        );

        $this->configManager->setVal(
            $themeInstanceValueKey,
            $themeInstanceValue,
        );
    }

    /**
     * Theme component id 아래에서 다음 공개 theme instance id를 반환한다.
     */
    public function resolveNextThemeInstanceId(string $themeComponentId): string
    {
        return $this->themeInstanceHierarchyStore->resolveNextThemeInstanceId(
            $themeComponentId,
        );
    }

    /**
     * 공개 theme instance id를 저장 name으로 변환해 config를 삭제한다.
     */
    public function deleteThemeInstance(string $themeInstanceId): void
    {
        $this->configManager->removeByName(
            ThemeInstanceName::resolve($themeInstanceId),
        );
    }

    /**
     * Theme component id 아래 config 목록이 비어 있으면 기본 instance를 만든다.
     *
     * @return array<string, ConfigEntity>
     *
     * 계층 store 결과가 비어 있으면 기본 instance(`*.0`)를 생성해 반환한다.
     */
    public function loadThemeInstanceList(string $themeComponentId): array
    {
        $themeInstances = $this->themeInstanceHierarchyStore->loadThemeInstanceList(
            $themeComponentId,
        );

        if (filled($themeInstances)) {
            return $themeInstances;
        }

        // config 목록이 없을 때 기본 Theme instance를 가리키는 ID를 생성한다.
        $defaultThemeInstanceId = ThemeInstanceName::instanceId(
            $themeComponentId,
            sequence: 0,
        );

        $defaultThemeInstance = $this->loadThemeInstance(
            $defaultThemeInstanceId,
            createIfMissing: true,
        );

        return [
            $defaultThemeInstanceId => $defaultThemeInstance,
        ];
    }

    /**
     * 빈 저장 name은 무시하고 ConfigManager에서 config를 직접 조회한다.
     */
    private function findThemeInstance(string $themeInstanceName): ?ConfigEntity
    {
        if ($themeInstanceName === '') {
            return null;
        }

        return $this->configManager->get($themeInstanceName);
    }

    /**
     * 빈 저장 name은 무시하고 ConfigManager에서 config를 조회하고 없으면 생성한다.
     */
    private function fetchThemeInstance(string $themeInstanceName): ?ConfigEntity
    {
        if ($themeInstanceName === '') {
            return null;
        }

        return $this->configManager->get(
            $themeInstanceName,
            create: true,
        );
    }
}
