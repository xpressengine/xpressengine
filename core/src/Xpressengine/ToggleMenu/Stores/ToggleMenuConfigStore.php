<?php

/**
 * Class ToggleMenuConfigStore
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu\Stores;

use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Exceptions\NotExistsException;
use Xpressengine\ToggleMenu\Consts\ToggleMenuComponent;

/**
 * Class ToggleMenuConfigStore
 *
 * ToggleMenu 설정 저장소 경계를 캡슐화한다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ToggleMenuConfigStore
{
    /**
     * ToggleMenu 설정 key prefix.
     */
    private const string CONFIG_KEY_PREFIX = ToggleMenuComponent::TYPE.'@';

    /**
     * 활성 토글 메뉴 key 목록을 저장하는 설정 필드명이다.
     */
    private const string ACTIVATED_ITEMS_FIELD = 'activate';

    public function __construct(
        private ConfigManager $configManager,
    ) {
    }

    /**
     * 현재 타입과 인스턴스 범위에 대응하는 설정 key를 반환한다.
     *
     * 예: 대상 타입이 `board`, 인스턴스 id가 `notice`이면 `toggleMenu@board.notice`를 만든다.
     */
    public function resolveScopedConfigKey(string $targetType, ?string $instanceId): string
    {
        return self::CONFIG_KEY_PREFIX.$targetType.($instanceId !== null ? '.'.$instanceId : '');
    }

    /**
     * 현재 범위 설정에서 활성 토글 메뉴 key 목록을 정규화해 반환한다.
     *
     * @return array<int, string>
     */
    public function resolveActivatedItemKeys(string $targetType, ?string $instanceId = null): array
    {
        $toggleConfigKey = $this->resolveScopedConfigKey(
            $targetType,
            $instanceId,
        );

        $configEntity = $this->configManager->getOrNew(
            $toggleConfigKey,
        );

        return $this->normalizeActivatedItemKeys(
            $configEntity->get(self::ACTIVATED_ITEMS_FIELD, []),
        );
    }

    /**
     * 인스턴스 설정에 활성화 키가 없으면 부모 상속 모드로 해석한다.
     */
    public function usesParentActivation(string $targetType, ?string $instanceId): bool
    {
        $toggleConfigKey = $this->resolveScopedConfigKey(
            $targetType,
            $instanceId,
        );

        $configEntity = $this->configManager->getOrNew(
            $toggleConfigKey,
        );

        // 인스턴스 범위가 있어야만 부모 활성화 설정 상속 여부를 판단할 수 있다.
        $hasScopedInstance = $instanceId !== null && $instanceId !== '';

        return $hasScopedInstance && $configEntity->getPure(self::ACTIVATED_ITEMS_FIELD) === null;
    }

    /**
     * 활성 토글 메뉴 key 목록을 현재 범위 설정에 저장한다.
     *
     * @param array<int, string> $itemKeys
     */
    public function persistActivatedItemKeys(
        string $targetType,
        ?string $instanceId = null,
        array $itemKeys = [],
    ): ConfigEntity {
        $toggleConfigKey = $this->resolveScopedConfigKey(
            $targetType,
            $instanceId,
        );

        $activatedItemsPayload = [
            self::ACTIVATED_ITEMS_FIELD => $this->normalizeActivatedItemKeys($itemKeys),
        ];

        // 기존 설정이 있으면 갱신하고, 아직 생성되지 않은 범위면 새 설정 엔트리를 만든다.
        try {
            return $this->configManager->put(
                $toggleConfigKey,
                $activatedItemsPayload,
            );

        } catch (NotExistsException) {
            return $this->configManager->add(
                $toggleConfigKey,
                $activatedItemsPayload,
            );
        }
    }

    /**
     * 인스턴스 범위 설정을 비워 부모 설정을 따르도록 전환한다.
     */
    public function clearInstanceScopedActivation(string $targetType, ?string $instanceId): void
    {
        $hasScopedInstance = $instanceId !== null && $instanceId !== '';

        if (! $hasScopedInstance) {
            return;
        }

        try {
            $toggleConfigKey = $this->resolveScopedConfigKey(
                $targetType,
                $instanceId,
            );

            $this->configManager->put($toggleConfigKey, []);
        } catch (NotExistsException) {
            // 상속 모드 전환은 기존 인스턴스 설정이 있을 때만 의미가 있으므로 미존재 시 무시한다.
        }
    }

    /**
     * 설정 저장소에서 온 활성 key 입력을 array_flip 가능한 안전한 문자열 목록으로 정규화한다.
     *
     * @return array<int, string>
     */
    private function normalizeActivatedItemKeys(mixed $itemKeys): array
    {
        if (! is_array($itemKeys)) {
            return [];
        }

        $normalizedItemKeys = [];

        foreach ($itemKeys as $itemKey) {
            if (is_string($itemKey) || is_int($itemKey)) {
                $normalizedItemKeys[] = (string) $itemKey;
            }
        }

        return array_values(array_unique($normalizedItemKeys));
    }
}
