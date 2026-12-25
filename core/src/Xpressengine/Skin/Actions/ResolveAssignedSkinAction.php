<?php

/**
 * Class ResolveAssignedSkinAction
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Actions;

use Illuminate\Contracts\Container\BindingResolutionException;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinFactory;
use Xpressengine\Skin\Stores\DefaultSkinStore;
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\Skin\Values\SkinTarget;

/**
 * Class ResolveAssignedSkinAction
 *
 * target/mode 기준으로 실제 렌더 대상 SkinEntity를 선택한다.
 *
 * [선택 순서]
 * - 인스턴스별 선택 Skin
 * - target별 선택 Skin
 * - target별 기본 Skin
 * - target에 등록된 첫 Skin
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ResolveAssignedSkinAction
{
    /**
     * assigned skin 해석에 필요한 store/factory 의존성을 주입한다.
     */
    public function __construct(
        private SkinComponentStore $skinComponentStore,
        private SkinEntityFactory $skinEntityFactory,
        private SkinFactory $skinFactory,
        private SkinInstanceStore $skinInstanceStore,
        private DefaultSkinStore $defaultSkinStore,
    ) {
    }

    /**
     * target과 mode에 맞는 SkinEntity를 확정한다.
     *
     * @throws BindingResolutionException
     */
    public function resolveAssignedSkinEntity(SkinTarget $skinTarget, string $mode): SkinEntity
    {
        $storeKey = $skinTarget->storeKey();
        $primaryTarget = $skinTarget->primary();

        $skinComponentId = $this->resolveSkinComponentId(
            storeKey: $storeKey,
            primaryTarget: $primaryTarget,
            mode: $mode,
        );

        return $this->buildAssignedSkinEntity(
            storeKey: $storeKey,
            primaryTarget: $primaryTarget,
            skinComponentId: $skinComponentId,
        );
    }

    /**
     * 인스턴스 선택값, target 선택값, 기본값, 등록 순서 fallback으로 Skin id를 확정한다.
     *
     * @throws SkinNotFoundException
     */
    private function resolveSkinComponentId(string $storeKey, string $primaryTarget, string $mode): string
    {
        $skinComponentId = $this->resolveSelectedSkinComponentId(
            $storeKey,
            $primaryTarget,
            $mode,
        );

        $skinComponentId = $this->resolveDefaultSkinComponentId(
            $skinComponentId,
            $primaryTarget,
        );

        // 기본 설정도 없으면 target에 등록된 첫 번째 skin id로 최종 fallback한다.
        if (! is_string($skinComponentId)) {
            $skinComponentId = $this->findFirstRegisteredSkinId($primaryTarget);
        }

        // 여기까지도 확정되지 않으면 선택 가능한 skin 자체가 없는 상태다.
        if (! is_string($skinComponentId)) {
            throw new SkinNotFoundException();
        }

        return $skinComponentId;
    }

    /**
     * 인스턴스 우선, target 전역 차순으로 선택된 skin id를 읽는다.
     */
    private function resolveSelectedSkinComponentId(
        string $storeKey,
        string $primaryTarget,
        string $mode
    ): string|array|null {
        $skinComponentId = $this->skinInstanceStore->getSelectedSkin($storeKey, $mode);

        if ($skinComponentId === null) {
            return $this->skinInstanceStore->getSelectedSkin($primaryTarget, $mode);
        }

        return $skinComponentId;
    }

    /**
     * 선택값이 없거나 렌더 불가능하면 target 기본 skin id로 fallback한다.
     */
    private function resolveDefaultSkinComponentId(mixed $skinComponentId, string $primaryTarget): mixed
    {
        $canRenderSelectedSkin = is_string($skinComponentId) && $this->isRenderableSkinId($skinComponentId);

        if ($canRenderSelectedSkin) {
            return $skinComponentId;
        }

        return $primaryTarget !== '' ? $this->defaultSkinStore->getSkin($primaryTarget) : null;
    }

    /**
     * 선택된 Skin id와 저장된 설정값을 결합해 SkinEntity를 생성한다.
     *
     * @throws BindingResolutionException
     */
    private function buildAssignedSkinEntity(
        string $storeKey,
        string $primaryTarget,
        string $skinComponentId
    ): SkinEntity {
        $storedSkinConfig = $this->skinInstanceStore->getConfigs(
            $storeKey,
            $skinComponentId,
        );

        $skinEntity = $this->buildSkinEntityFromSkin(
            skinId: $skinComponentId,
            config: is_array($storedSkinConfig) ? $storedSkinConfig : null,
        );

        $defaultSkinId = $this->defaultSkinStore->getSkin($primaryTarget);

        // 선택된 skin이 기본 skin과 다를 때만 fallback 렌더용 기본 skin을 연결한다.
        if (is_string($defaultSkinId) && $defaultSkinId !== $skinComponentId) {
            $skinEntity->getSkin()->setDefaultSkin(
                $this->buildSkinFromSkin($defaultSkinId),
            );
        }

        return $skinEntity;
    }

    /**
     * 주어진 skin id가 렌더 가능한 AbstractSkin 구현체인지 확인한다.
     *
     * 존재하지 않는 id, 문자열이 아닌 등록값, 계약 미준수 class를 모두 차단한다.
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function isRenderableSkinId(string $skinId): bool
    {
        $skinClass = $this->skinComponentStore->findSkinClass($skinId);

        return is_string($skinClass) && is_subclass_of(
            $skinClass,
            class: AbstractSkin::class,
            allow_string: true
        );
    }

    /**
     * target에 등록된 skin 목록에서 첫 번째 id를 fallback 후보로 반환한다.
     *
     * 등록 목록이 비어 있으면 null을 반환한다.
     */
    private function findFirstRegisteredSkinId(string $primaryTarget): ?string
    {
        $skinClasses = $this->skinComponentStore->resolveSkinClasses(
            $primaryTarget,
        );

        $firstSkinId = array_key_first($skinClasses);

        return is_string($firstSkinId) ? $firstSkinId : null;
    }

    /**
     * component id에 대응되는 Skin class를 찾아 SkinEntity로 변환한다.
     *
     * @throws BindingResolutionException
     */
    private function buildSkinEntityFromSkin(string $skinId, ?array $config = null): SkinEntity
    {
        $skinClass = $this->skinComponentStore->findSkinClass($skinId);

        if ($skinClass === null) {
            throw new SkinNotFoundException();
        }

        return $this->skinEntityFactory->make($skinClass, $config);
    }

    /**
     * component id에 대응되는 Skin class를 찾아 runtime Skin 객체로 변환한다.
     *
     * @throws BindingResolutionException
     */
    private function buildSkinFromSkin(string $skinId): AbstractSkin
    {
        $skinClass = $this->skinComponentStore->findSkinClass($skinId);

        if ($skinClass === null) {
            throw new SkinNotFoundException();
        }

        return $this->skinFactory->make($skinClass);
    }
}
