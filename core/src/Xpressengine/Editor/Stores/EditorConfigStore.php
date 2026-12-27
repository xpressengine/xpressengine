<?php

/**
 * Class EditorConfigStore
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Stores;

use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;

/**
 * Class EditorConfigStore
 *
 * Editor 선택값과 설정 key 조립을 ConfigManager 경계 뒤로 분리한다.
 *
 * - 인스턴스별 Editor 선택값을 저장하고 조회한다.
 * - 인스턴스별/전역 EditorTool 활성화 목록을 저장하고 조회한다.
 * - 인스턴스 설정과 전역 설정을 같은 key 규칙으로 관리한다.
 * - EditorHandler가 ConfigManager 저장 구조를 직접 알지 않도록 설정 접근을 캡슐화한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorConfigStore
{
    /**
     * Editor 설정을 저장할 config key prefix다.
     */
    public const string CONFIG_KEY_PREFIX = 'editor';

    /**
     * 인스턴스와 선택된 Editor 식별자 매핑을 저장할 config key다.
     */
    public const string SELECTED_EDITOR_CONFIG_KEY = 'editors';

    /**
     * EditorTool 활성화 목록을 저장하는 설정 필드명이다.
     */
    private const string ACTIVATED_TOOL_IDS_FIELD = 'tools';

    /**
     * Editor 설정 저장에 필요한 ConfigManager 경계를 고정한다.
     */
    public function __construct(
        private ConfigManager $configManager,
    ) {
    }

    /**
     * 특정 인스턴스가 사용할 Editor 식별자를 저장한다.
     */
    public function persistSelectedEditorId(string $instanceId, ?string $editorId): ConfigEntity
    {
        return $this->configManager->set(self::SELECTED_EDITOR_CONFIG_KEY, [
            $instanceId => $editorId,
        ]);
    }

    /**
     * 특정 인스턴스에 매핑된 Editor 식별자를 반환한다.
     */
    public function findSelectedEditorId(string $instanceId): ?string
    {
        $configEntity = $this->configManager->getOrNew(
            self::SELECTED_EDITOR_CONFIG_KEY,
        );

        $editorId = $configEntity->get(
            $instanceId,
        );

        return is_string($editorId) ? $editorId : null;
    }

    /**
     * 특정 Editor 인스턴스의 설정 데이터를 저장한다.
     *
     * @param array<string, mixed> $data
     */
    public function persistInstanceConfig(string $instanceId, array $data): ConfigEntity
    {
        $resolvedConfigKey = $this->resolveConfigKey(
            $instanceId,
        );

        return $this->configManager->set(
            $resolvedConfigKey,
            $data,
        );
    }

    /**
     * 특정 Editor 인스턴스 설정을 조회하고 없으면 빈 설정 객체를 반환한다.
     */
    public function loadInstanceConfig(string $instanceId): ConfigEntity
    {
        $resolvedConfigKey = $this->resolveConfigKey(
            $instanceId,
        );

        return $this->configManager->getOrNew(
            $resolvedConfigKey,
        );
    }

    /**
     * 인스턴스별 설정이 없을 때 참조할 전역 Editor 설정을 저장한다.
     *
     * @param array<string, mixed> $data
     */
    public function persistGlobalConfig(array $data): ConfigEntity
    {
        $resolvedGlobalConfigKey = $this->resolveConfigKey();

        return $this->configManager->set(
            $resolvedGlobalConfigKey,
            $data,
        );
    }

    /**
     * 인스턴스별 설정이 없을 때 참조할 전역 Editor 설정을 반환한다.
     */
    public function loadGlobalConfig(): ConfigEntity
    {
        $resolvedGlobalConfigKey = $this->resolveConfigKey();

        return $this->configManager->getOrNew(
            $resolvedGlobalConfigKey,
        );
    }

    /**
     * 특정 인스턴스에서 활성화할 EditorTool 식별자 목록을 저장한다.
     *
     * @param array<int, string> $toolIds
     */
    public function persistInstanceActivatedTools(string $instanceId, array $toolIds): ConfigEntity
    {
        return $this->persistInstanceConfig($instanceId, [
            self::ACTIVATED_TOOL_IDS_FIELD => $toolIds,
        ]);
    }

    /**
     * 특정 인스턴스에서 활성화된 EditorTool 식별자 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public function resolveInstanceToolIds(string $instanceId): array
    {
        return $this->normalizeToolIds(
            $this->loadInstanceConfig($instanceId)->get(self::ACTIVATED_TOOL_IDS_FIELD, []),
        );
    }

    /**
     * 특정 인스턴스의 Tool 설정을 비워 전역 또는 기본 설정 흐름으로 되돌린다.
     */
    public function clearInstanceToolIds(string $instanceId): ConfigEntity
    {
        return $this->persistInstanceConfig($instanceId, [
            self::ACTIVATED_TOOL_IDS_FIELD => null,
        ]);
    }

    /**
     * 모든 Editor 인스턴스가 참조할 전역 Tool 식별자 목록을 저장한다.
     *
     * @param array<int, string> $toolIds
     */
    public function persistGlobalToolIds(array $toolIds): ConfigEntity
    {
        return $this->persistGlobalConfig([
            self::ACTIVATED_TOOL_IDS_FIELD => $toolIds,
        ]);
    }

    /**
     * 모든 Editor 인스턴스가 참조할 전역 Tool 식별자 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public function resolveGlobalToolIds(): array
    {
        return $this->normalizeToolIds(
            $this->loadGlobalConfig()->get(self::ACTIVATED_TOOL_IDS_FIELD, []),
        );
    }

    /**
     * Editor 설정과 권한 key가 같은 namespace를 공유하도록 config key를 조립한다.
     *
     * 빈 인스턴스는 전역 Editor 설정을 의미하고, 문자열 인스턴스는 `editor.{instanceId}` 형식을 따른다.
     */
    public function resolveConfigKey(?string $instanceId = null): string
    {
        if ($instanceId === null || $instanceId === '') {
            return self::CONFIG_KEY_PREFIX;
        }

        return self::CONFIG_KEY_PREFIX.'.'.$instanceId;
    }

    /**
     * 설정 저장소에서 읽은 Tool ID 목록을 문자열 배열로 정규화한다.
     *
     * 과거 설정 데이터가 배열이 아니거나 문자열이 아닌 값을 포함하더라도 Tool 생성 경계에는
     * 검증 가능한 component id 후보만 전달한다.
     *
     * @return array<int, string>
     */
    private function normalizeToolIds(mixed $toolIds): array
    {
        if (! is_array($toolIds)) {
            return [];
        }

        return array_values(
            array_filter(
                $toolIds,
                is_string(...),
            ),
        );
    }
}
