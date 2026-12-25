<?php

/**
 * Class ThemeInstanceHierarchyStore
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

use Illuminate\Support\Str;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Theme\Values\ThemeInstanceName;

/**
 * Class ThemeInstanceHierarchyStore
 *
 * Theme component 아래 저장된 config 계층을 공개 theme instance id 목록으로 복원한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeInstanceHierarchyStore
{
    private const int INITIAL_THEME_INSTANCE_SEQUENCE = 0;

    public function __construct(
        private ConfigManager $configManager,
    ) {
    }

    /**
     * Theme component id 아래 config를 공개 theme instance id 기준 map으로 반환한다.
     *
     * 저장 name prefix가 theme instance 규칙과 맞는 항목만 남기고, 자연 정렬 기준으로 정렬한 뒤 반환한다.
     */
    public function loadThemeInstanceList(string $themeComponentId): array
    {
        $configEntity = $this->loadThemeInstance(
            $themeComponentId,
            createIfMissing: true,
        );

        $childThemeInstances = $this->configManager->children(
            $configEntity,
        );

        $themeInstanceMap = [];
        $themeInstanceNamePrefix = ThemeInstanceName::prefix();

        // ConfigManager 저장 name에서 prefix를 제거해 공개 theme instance id로 복원한다.
        foreach ($childThemeInstances as $childThemeInstance) {
            $themeInstanceName = $this->readConfigName(
                $childThemeInstance,
            );

            if (! Str::startsWith($themeInstanceName, ThemeInstanceName::prefix())) {
                continue;
            }

            $themeInstanceId = Str::after(
                $themeInstanceName,
                $themeInstanceNamePrefix,
            );

            $themeInstanceMap[$themeInstanceId] = $childThemeInstance;
        }

        ksort($themeInstanceMap, SORT_NATURAL);

        return $themeInstanceMap;
    }

    /**
     * 마지막 저장 name의 sequence를 기준으로 다음 공개 theme instance id를 계산한다.
     *
     * 계층이 비어 있으면 기본 instance(`*.0`)를 반환한다.
     */
    public function resolveNextThemeInstanceId(string $themeComponentId): string
    {
        $themeInstances = $this->loadThemeInstanceList(
            $themeComponentId,
        );

        // array_pop()은 배열의 마지막 값을 꺼내므로, 정렬된 목록의 마지막 theme instance를 가져온다.
        $lastThemeInstance = array_pop(
            $themeInstances,
        );

        if (! $lastThemeInstance instanceof ConfigEntity) {
            return ThemeInstanceName::instanceId(
                $themeComponentId,
                sequence: self::INITIAL_THEME_INSTANCE_SEQUENCE,
            );
        }

        $nextSequence = ThemeInstanceName::nextSequence(
            $this->readConfigName($lastThemeInstance),
        );

        return ThemeInstanceName::instanceId(
            $themeComponentId,
            $nextSequence,
        );
    }

    /**
     * theme instance id/path를 저장 name으로 변환해 config를 조회한다.
     *
     * createIfMissing=true면 존재하지 않는 루트 config를 즉시 생성한다.
     */
    private function loadThemeInstance(string|array $themeInstanceIdOrPath, bool $createIfMissing = false): ConfigEntity
    {
        $themeInstanceName = ThemeInstanceName::fromPath(
            $themeInstanceIdOrPath,
        );

        if ($createIfMissing && ! $this->hasThemeInstance($themeInstanceName)) {
            return $this->configManager->set($themeInstanceName, []);
        }

        return $this->configManager->get(
            $themeInstanceName,
            create: true,
        );
    }

    /**
     * 공개 theme instance id 또는 저장 name의 존재 여부를 확인한다.
     */
    private function hasThemeInstance(string $themeInstanceIdOrName): bool
    {
        $normalizedThemeInstanceName = ThemeInstanceName::normalize(
            $themeInstanceIdOrName,
        );

        return $this->findThemeInstance($normalizedThemeInstanceName) instanceof ConfigEntity;
    }

    /**
     * ConfigEntity에서 ConfigManager 저장 name만 읽는다.
     */
    private function readConfigName(ConfigEntity $configEntity): string
    {
        $attributes = $configEntity->getAttributes();
        $name = $attributes['name'] ?? null;

        return is_string($name) ? $name : '';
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
}
