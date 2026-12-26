<?php

/**
 * Class ToggleMenuHandler
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu;

use Illuminate\Contracts\Container\BindingResolutionException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu;
use Xpressengine\ToggleMenu\Exceptions\WrongInstanceException;
use Xpressengine\ToggleMenu\Stores\ToggleMenuComponentStore;
use Xpressengine\ToggleMenu\Stores\ToggleMenuConfigStore;

/**
 * Class ToggleMenuHandler
 *
 * ToggleMenu 조회와 설정 저장 공개 진입점을 조합한다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class ToggleMenuHandler
{
    public function __construct(
        private ToggleMenuConfigStore $toggleMenuConfigStore,
        private ToggleMenuComponentStore $toggleMenuComponentStore,
        private ToggleMenuFactory $toggleMenuFactory,
    ) {
    }

    /**
     * 대상 타입에 등록된 ToggleMenu 클래스 목록을 반환한다.
     *
     * @return array<string, class-string>
     */
    public function resolveRegisteredClasses(string $targetType): array
    {
        return $this->toggleMenuComponentStore->resolveRegisteredClasses($targetType);
    }

    /**
     * 활성화된 메뉴 아이템 클래스 목록을 정렬된 상태로 해석한다.
     *
     * @return array<string, class-string>
     */
    public function resolveActivatedItems(string $targetType, ?string $instanceId = null): array
    {
        return $this->toggleMenuComponentStore->resolveActivatedClasses($targetType, $instanceId);
    }

    /**
     * 비활성화된 메뉴 아이템 클래스 목록을 반환한다.
     *
     * @return array<string, class-string>
     */
    public function resolveDeactivatedItems(string $targetType, ?string $instanceId = null): array
    {
        return $this->toggleMenuComponentStore->resolveDeactivatedClasses($targetType, $instanceId);
    }

    /**
     * 활성화된 ToggleMenu만 현재 런타임 문맥의 인스턴스로 생성한다.
     *
     * @return array<string, AbstractToggleMenu>
     *
     * @throws WrongInstanceException 생성된 인스턴스가 ToggleMenu 계약을 따르지 않을 때 발생한다.
     * @throws BindingResolutionException
     */
    public function getItems(string $targetType, ?string $instanceId = null, string|int|null $identifier = null): array
    {
        $activatedItemClasses = $this->toggleMenuComponentStore->resolveActivatedClasses(
            $targetType,
            $instanceId,
        );

        return array_map(
            fn (string $itemClass): AbstractToggleMenu => $this->toggleMenuFactory->make(
                $itemClass,
                $instanceId,
                $identifier,
            ),
            $activatedItemClasses,
        );
    }

    /**
     * 현재 대상 타입과 인스턴스 범위에 대응하는 ToggleMenu 설정 key를 반환한다.
     */
    public function getConfigKey(string $targetType, ?string $instanceId): string
    {
        return $this->toggleMenuConfigStore->resolveScopedConfigKey($targetType, $instanceId);
    }

    /**
     * 현재 인스턴스가 부모 활성화 설정을 상속받는지 반환한다.
     */
    public function inheritsActivationFromParent(string $targetType, ?string $instanceId): bool
    {
        return $this->toggleMenuConfigStore->usesParentActivation($targetType, $instanceId);
    }

    /**
     * 활성화할 토글 메뉴 key 목록을 현재 범위 설정에 저장한다.
     *
     * @param array<int, string> $itemKeys
     */
    public function saveActivatedItems(
        string $targetType,
        ?string $instanceId = null,
        array $itemKeys = [],
    ): ConfigEntity {
        return $this->toggleMenuConfigStore->persistActivatedItemKeys(
            $targetType,
            $instanceId,
            $itemKeys,
        );
    }

    /**
     * 대상 타입에 등록된 ToggleMenu 클래스 목록을 반환한다.
     *
     * 기존 외부 호출과의 호환을 위한 alias다.
     *
     * @return array<string, class-string>
     */
    public function all(string $targetType): array
    {
        return $this->resolveRegisteredClasses($targetType);
    }

    /**
     * 활성화된 메뉴 아이템 클래스 목록을 반환한다.
     *
     * 기존 외부 호출과의 호환을 위한 alias다.
     *
     * @return array<string, class-string>
     */
    public function getActivated(string $targetType, ?string $instanceId = null): array
    {
        return $this->resolveActivatedItems($targetType, $instanceId);
    }

    /**
     * 비활성화된 메뉴 아이템 클래스 목록을 반환한다.
     *
     * 기존 외부 호출과의 호환을 위한 alias다.
     *
     * @return array<string, class-string>
     */
    public function getDeactivated(string $targetType, ?string $instanceId = null): array
    {
        return $this->resolveDeactivatedItems($targetType, $instanceId);
    }

    /**
     * 현재 인스턴스가 상속 모드인지 반환한다.
     *
     * 기존 외부 호출과의 호환을 위한 alias다.
     */
    public function isInherit(string $targetType, ?string $instanceId): bool
    {
        return $this->inheritsActivationFromParent($targetType, $instanceId);
    }

    /**
     * 활성화할 메뉴 아이템 key 목록을 저장한다.
     *
     * 기존 외부 호출과의 호환을 위한 alias다.
     *
     * @param array<int, string> $itemKeys
     */
    public function setActivates(string $targetType, ?string $instanceId = null, array $itemKeys = []): ConfigEntity
    {
        return $this->saveActivatedItems($targetType, $instanceId, $itemKeys);
    }
}
