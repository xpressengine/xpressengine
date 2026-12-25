<?php

/**
 * Class EditorComponentStore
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

use Xpressengine\Plugin\PluginRegister;

/**
 * Class EditorComponentStore
 *
 * PluginRegister 경계에서 Editor component 조회를 담당한다.
 *
 * - Editor와 EditorTool component 조회 요청을 PluginRegister 읽기 형식으로 캡슐화한다.
 * - Handler가 레지스트리 내부 group key를 직접 알지 않도록 읽기 경계를 분리한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorComponentStore
{
    /**
     * PluginRegister에서 Editor component가 저장되는 최상위 key다.
     */
    private const string EDITOR_COMPONENT_TYPE_KEY = 'editor';

    /**
     * PluginRegister에서 EditorTool component가 저장되는 최상위 key다.
     */
    private const string EDITOR_TOOL_COMPONENT_TYPE_KEY = 'editortool';

    /**
     * Editor component 조회에 필요한 PluginRegister 읽기 경계를 고정한다.
     */
    public function __construct(
        private PluginRegister $pluginRegister,
    ) {
    }

    /**
     * 등록된 Editor component class를 반환한다.
     */
    public function findEditorClass(string $editorId): ?string
    {
        /** @var string|null $componentClass */
        $componentClass = $this->pluginRegister->get(
            $editorId,
        );

        return is_string($componentClass) ? $componentClass : null;
    }

    /**
     * 등록된 모든 Editor component class 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function resolveEditorClasses(): array
    {
        return $this->resolveComponentClasses(
            componentType: self::EDITOR_COMPONENT_TYPE_KEY,
        );
    }

    /**
     * 등록된 EditorTool component class를 반환한다.
     */
    public function findToolClass(string $toolId): ?string
    {
        /** @var string|null $componentClass */
        $componentClass = $this->pluginRegister->get($toolId);

        return is_string($componentClass) ? $componentClass : null;
    }

    /**
     * 등록된 모든 EditorTool component class 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function resolveToolClasses(): array
    {
        return $this->resolveComponentClasses(
            componentType: self::EDITOR_TOOL_COMPONENT_TYPE_KEY,
        );
    }

    /**
     * PluginRegister group 조회 결과에서 문자열 class 목록만 남긴다.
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
