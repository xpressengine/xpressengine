<?php

/**
 * Class ToggleMenuComponentStore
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

use Xpressengine\Plugin\PluginRegister;
use Xpressengine\ToggleMenu\Consts\ToggleMenuComponent;

/**
 * Class ToggleMenuComponentStore
 *
 * ToggleMenu 등록소 경계를 캡슐화한다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ToggleMenuComponentStore
{
    public function __construct(
        private ToggleMenuConfigStore $toggleMenuConfigStore,
        private PluginRegister $pluginRegister,
    ) {
    }

    /**
     * 대상 타입에 해당하는 토글 컴포넌트 목록을 반환한다.
     *
     * @return array<string, class-string>
     */
    public function resolveRegisteredClasses(string $targetType): array
    {
        $registeredClasses = $this->pluginRegister->get(
            $this->buildRegisterTypeKey($targetType),
        );

        if (! is_array($registeredClasses)) {
            return [];
        }

        $resolvedClasses = [];

        foreach ($registeredClasses as $itemKey => $itemClass) {
            if (! is_string($itemKey) || ! is_string($itemClass) || ! class_exists($itemClass)) {
                continue;
            }

            $resolvedClasses[$itemKey] = $itemClass;
        }

        return $resolvedClasses;
    }

    /**
     * 활성화된 메뉴 아이템 클래스 목록을 정렬된 상태로 해석한다.
     *
     * @return array<string, class-string>
     */
    public function resolveActivatedClasses(string $targetType, ?string $instanceId = null): array
    {
        $activatedItemKeys = $this->toggleMenuConfigStore->resolveActivatedItemKeys(
            $targetType,
            $instanceId,
        );

        $registeredItemClasses = $this->resolveRegisteredClasses($targetType);

        // 설정에 저장된 활성 key와 실제 등록된 클래스 목록의 교집합만 남긴다.
        $activatedItems = array_intersect_key(
            $registeredItemClasses,
            array_flip($activatedItemKeys),
        );

        // 설정에 저장된 key 순서를 기준으로 다시 정렬해 화면/응답 순서를 일관되게 유지한다.
        $sortedActivatedItems = array_merge(
            array_flip($activatedItemKeys),
            $activatedItems,
        );

        return array_filter(
            $sortedActivatedItems,
            static fn (mixed $itemClass): bool => is_string($itemClass) && class_exists($itemClass),
        );
    }

    /**
     * 비활성화된 메뉴 아이템 클래스 목록을 반환한다.
     *
     * @return array<string, class-string>
     */
    public function resolveDeactivatedClasses(string $targetType, ?string $instanceId = null): array
    {
        return array_diff_key(
            $this->resolveRegisteredClasses($targetType),
            $this->resolveActivatedClasses($targetType, $instanceId),
        );
    }

    /**
     * PluginRegister에서 ToggleMenu 컴포넌트 묶음을 조회할 때 쓰는 type key를 조립한다.
     *
     * 예: 대상 타입이 `board`이면 `board/toggleMenu` key를 만든다.
     */
    private function buildRegisterTypeKey(string $targetType): string
    {
        return $targetType.PluginRegister::KEY_DELIMITER.ToggleMenuComponent::TYPE;
    }
}
