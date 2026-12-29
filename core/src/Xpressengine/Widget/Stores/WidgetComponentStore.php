<?php

/**
 * Class WidgetComponentStore
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Stores;

use Xpressengine\Plugin\PluginRegister;

/**
 * Class WidgetComponentStore
 *
 * PluginRegister의 Widget component 항목을 Widget 도메인에서 쓰는 조회 형태로 정규화한다.
 *
 * PluginRegister는 component id와 class 값을 느슨한 타입으로 반환할 수 있으므로,
 * 이 store에서 id 경로와 class-string 후보를 먼저 정리한 뒤 상위 factory에 전달한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetComponentStore
{
    /**
     * PluginRegister에서 Widget component 그룹을 조회할 때 사용하는 root key다.
     *
     * 개별 Widget id 조회 시에도 `widget/{id}` 경로를 구성하는 기준 prefix로 사용한다.
     */
    private const string COMPONENT_GROUP_KEY = 'widget';

    /**
     * Widget component registry 조회 경계를 주입받는다.
     */
    public function __construct(
        private PluginRegister $pluginRegister,
    ) {
    }

    /**
     * Widget id 후보를 registry 조회 경로로 정규화한 뒤 class-string 후보를 반환한다.
     *
     * 이 단계에서는 registry 데이터의 형식만 정리하고,
     * 실제 Widget 상속 계약 검증은 WidgetFactory에 남긴다.
     */
    public function findWidgetClass(string $widgetId): ?string
    {
        $normalizedWidgetId = $this->normalizeLookupWidgetId($widgetId);

        if ($normalizedWidgetId === null) {
            return null;
        }

        $componentClass = $this->pluginRegister->get($normalizedWidgetId);

        if (! is_string($componentClass)) {
            return null;
        }

        return $this->normalizeComponentClass($componentClass);
    }

    /**
     * @return array<string, string>
     *
     * registry에 등록된 Widget component 목록을 정규화된 id => class-string 후보 맵으로 반환한다.
     */
    public function resolveWidgetClasses(): array
    {
        $componentClasses = $this->pluginRegister->get(
            self::COMPONENT_GROUP_KEY,
        );

        if (! is_array($componentClasses)) {
            return [];
        }

        $normalized = [];

        foreach ($componentClasses as $componentId => $componentClass) {
            // PluginRegister는 외부 plugin 입력을 담으므로 scalar string 쌍만 lookup 후보로 인정한다.
            if (! is_string($componentId) || ! is_string($componentClass)) {
                continue;
            }

            $normalizedComponentId = $this->normalizeLookupWidgetId($componentId);
            $normalizedComponentClass = $this->normalizeComponentClass($componentClass);

            if ($normalizedComponentId === null || $normalizedComponentClass === null) {
                continue;
            }

            $normalized[$normalizedComponentId] = $normalizedComponentClass;
        }

        return $normalized;
    }

    /**
     * registry component id의 구분자를 PluginRegister 조회 기준으로 정리한다.
     *
     * 선행 namespace 구분자와 중복 슬래시는 제거하지만,
     * component path 자체의 계층 구조는 유지한다.
     */
    private function normalizeComponentId(string $componentId): string
    {
        $normalizedComponentId = ltrim(trim($componentId), '\\/');
        $collapsedComponentId = preg_replace(
            '/\/+/',
            '/',
            $normalizedComponentId,
        ) ?? $normalizedComponentId;

        return rtrim($collapsedComponentId, '/');
    }

    /**
     * Widget id 후보를 PluginRegister 조회용 `widget/{id}` 경로로 정규화한다.
     *
     * 호출자가 `sample`, `widget/sample`, `/widget/sample/` 중 어떤 형태를 넘겨도
     * 동일한 registry key로 수렴시킨다.
     */
    private function normalizeLookupWidgetId(string $widgetId): ?string
    {
        $normalizedWidgetId = $this->normalizeComponentId(
            $widgetId,
        );

        // `widget` root 자체는 component 그룹 키일 뿐 개별 widget id가 아니므로 조회 대상에서 제외한다.
        if ($normalizedWidgetId === '' || $normalizedWidgetId === self::COMPONENT_GROUP_KEY) {
            return null;
        }

        $prefix = self::COMPONENT_GROUP_KEY.'/';

        $relativeWidgetId = str_starts_with($normalizedWidgetId, $prefix)
            ? substr($normalizedWidgetId, strlen($prefix))
            : $normalizedWidgetId;

        $relativeWidgetId = trim($relativeWidgetId, '/');

        return $relativeWidgetId !== '' ? $prefix.$relativeWidgetId : null;
    }

    /**
     * registry class-string 후보에서 선행 namespace 구분자와 공백을 정리한다.
     *
     * 빈 문자열은 유효한 class 후보가 아니므로 null로 수렴시킨다.
     */
    private function normalizeComponentClass(string $componentClass): ?string
    {
        $componentClass = ltrim(trim($componentClass), '\\');

        return $componentClass !== '' ? $componentClass : null;
    }
}
