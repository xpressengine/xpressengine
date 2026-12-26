<?php

/**
 * Class SkinHandler
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin;

use Illuminate\Contracts\Container\BindingResolutionException;
use Throwable;
use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Skin\Actions\RenderSettingsSkinAction;
use Xpressengine\Skin\Actions\ResolveAssignedSkinAction;
use Xpressengine\Skin\Actions\SkinSettingsAction;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Skin\Stores\DefaultSkinStore;
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\Skin\Values\SkinTarget;

/**
 * Class SkinHandler
 *
 * Skin component 조회, 선택, 기본값, 설정 저장 흐름을 조율한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SkinHandler
{
    public function __construct(
        protected SkinComponentStore $skinComponentStore,
        protected SkinEntityFactory $skinEntityFactory,
        protected SkinInstanceStore $skinInstanceStore,
        protected DefaultSkinStore $defaultSkinStore,
        protected ResolveAssignedSkinAction $resolveAssignedSkinAction,
        protected MobileDetector $mobileDetector,
        protected SkinSettingsAction $skinSettingsAction,
        protected RenderSettingsSkinAction $renderSettingsSkinAction,
    ) {
    }

    public function getStore(): SkinInstanceStore
    {
        return $this->skinInstanceStore;
    }

    /**
     * 등록된 Skin class를 설정값이 포함된 entity로 변환한다.
     *
     * @param array<string, mixed>|null $config
     *
     * @throws BindingResolutionException
     */
    public function get(string $id, ?array $config = null): ?SkinEntity
    {
        $className = $this->skinComponentStore->findSkinClass($id);

        if ($className === null) {
            return null;
        }

        return $this->skinEntityFactory->make($className, $config);
    }

    /**
     * 등록된 component가 실제 Skin 계약을 만족하는지 확인한다.
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    public function has(string $id): bool
    {
        $className = $this->skinComponentStore->findSkinClass($id);

        if ($className === null) {
            return false;
        }

        return is_subclass_of($className, AbstractSkin::class, allow_string: true);
    }

    /**
     * target에 등록된 Skin component class 목록을 반환한다.
     *
     * @param string|string[] $target
     *
     * @return array<string, string>
     */
    public function getClassList(array|string $target, bool $isSettings = false): array
    {
        $primaryTarget = SkinTarget::fromTarget($target)->primary();

        return $this->skinComponentStore->resolveSkinClasses(
            target: $primaryTarget,
            isSettings: $isSettings,
        );
    }

    /**
     * target에 등록된 Skin component 목록을 entity 목록으로 반환한다.
     *
     * @param string|string[] $target
     *
     * @return array<string, SkinEntity>
     *
     * @throws BindingResolutionException
     */
    public function getList(array|string $target, bool $isSettings = false): array
    {
        $skinClasses = $this->getClassList(
            $target,
            $isSettings,
        );

        return $this->skinEntityFactory->makeMany($skinClasses);
    }

    /**
     * target에 등록된 Skin 중 mobile 출력을 지원하는 항목만 반환한다.
     *
     * @param string|string[] $target
     *
     * @return array<string, SkinEntity>
     *
     * @throws BindingResolutionException
     */
    public function getListSupportingMobile(array|string $target, bool $isSettings = false): array
    {
        $skins = $this->getList(
            $target,
            $isSettings,
        );

        return array_where(
            $skins,
            static fn (SkinEntity $skinEntity): bool => $skinEntity->supportMobile(),
        );
    }

    /**
     * target에 등록된 Skin 중 desktop 출력을 지원하는 항목만 반환한다.
     *
     * @param string|string[] $target
     *
     * @return array<string, SkinEntity>
     *
     * @throws BindingResolutionException
     */
    public function getListSupportingDesktop(array|string $target, bool $isSettings = false): array
    {
        $skins = $this->getList(
            $target,
            $isSettings,
        );

        return array_where(
            $skins,
            static fn (SkinEntity $skinEntity): bool => $skinEntity->supportDesktop(),
        );
    }

    /**
     * target과 mode에 맞는 SkinEntity를 선택해 반환한다.
     *
     * @param string|string[] $target
     *
     * @throws BindingResolutionException
     */
    public function getAssignedSkinEntity(array|string $target, ?string $mode = null): SkinEntity
    {
        return $this->resolveAssignedSkinAction->resolveAssignedSkinEntity(
            skinTarget: SkinTarget::fromTarget($target),
            mode: $this->resolveMode($mode),
        );
    }

    /**
     * 외부 플러그인 호환을 위해 getAssignedSkinEntity()의 레거시 별칭을 유지한다.
     *
     * @param string|string[] $target
     *
     * @throws BindingResolutionException
     *
     * @deprecated getAssignedSkinEntity() 사용을 권장한다.
     */
    public function getAssigned(array|string $target, ?string $mode = null): SkinEntity
    {
        return $this->getAssignedSkinEntity(
            $target,
            $mode,
        );
    }

    /**
     * target에 지정된 settings Skin을 반환한다.
     *
     * Settings Skin은 mobile/desktop mode와 인스턴스별 선택 정보를 사용하지 않는다.
     *
     * @param string|string[] $target
     *
     * @throws BindingResolutionException
     */
    public function getAssignedSettings(array|string $target): SkinEntity
    {
        $primaryTarget = SkinTarget::fromTarget($target)->primary();

        $settingsSkinId = $this->defaultSkinStore->getSettingsSkin(
            $primaryTarget,
        );

        if (! is_string($settingsSkinId)) {
            return $this->resolveFirstSettingsSkinEntity($primaryTarget);
        }

        $settingsSkinEntity = $this->get($settingsSkinId);

        if ($settingsSkinEntity instanceof SkinEntity) {
            return $settingsSkinEntity;
        }

        throw new SkinNotFoundException;
    }

    /**
     * target에 선택 Skin을 저장해 이후 getAssignedSkinEntity() 조회 흐름에서 사용한다.
     *
     * @param string|string[] $target
     */
    public function assign(
        array|string $target,
        SkinEntity $skinEntity,
        string $mode = SkinInstanceStore::SKIN_MODE_DESKTOP,
    ): void {
        $storeKey = SkinTarget::buildStoreKey(
            $target,
        );

        $this->skinInstanceStore->setSelectedSkin(
            key: $storeKey,
            mode: $mode,
            skinId: $skinEntity->getId(),
        );
    }

    /**
     * target에 지정된 Skin의 현재 설정값을 저장한다.
     */
    public function saveConfig($target, SkinEntity $skinEntity): void
    {
        $this->skinSettingsAction->saveConfig(
            $target,
            $skinEntity,
        );
    }

    /**
     * target과 Skin id 기준으로 저장된 설정값을 조회한다.
     *
     * @return array|mixed
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function getConfig(array|string $target, string|SkinEntity $skin)
    {
        $storeKey = SkinTarget::buildStoreKey($target);
        $skinId = $skin instanceof SkinEntity ? $skin->getId() : $skin;

        return $this->skinInstanceStore->getConfigs(
            $storeKey,
            $skinId,
        );
    }

    /**
     * Skin id와 instance id 기준으로 설정 화면 HTML을 렌더링한다.
     *
     * @throws BindingResolutionException
     * @throws SkinNotFoundException
     * @throws Throwable
     */
    public function renderSettingSkin(string $skinId, string $skinInstanceId): mixed
    {
        return $this->renderSettingsSkinAction->renderSetting(
            $skinId,
            $skinInstanceId,
        );
    }

    /**
     * 레거시 시장형 API 호환을 위해 get()의 별칭을 제공한다.
     *
     * @throws BindingResolutionException
     *
     * @noinspection PhpUnused
     */
    public function buildSkinEntity(string $skinId, ?array $config = null): ?SkinEntity
    {
        return $this->get($skinId, $config);
    }

    /**
     * target 기준 Skin 목록 조회의 시장형 별칭이다.
     *
     * @param string|string[] $target
     *
     * @return array<string, SkinEntity>
     *
     * @throws BindingResolutionException
     *
     * @noinspection PhpUnused
     */
    public function buildSkinEntities(array|string $target): array
    {
        return $this->getList($target);
    }

    /**
     * settings Skin 목록 조회의 시장형 별칭이다.
     *
     * @param string|string[] $target
     *
     * @return array<string, SkinEntity>
     *
     * @throws BindingResolutionException
     *
     * @noinspection PhpUnused
     */
    public function buildSettingsSkinEntities(array|string $target): array
    {
        return $this->getList($target, isSettings: true);
    }

    /**
     * target과 device mode를 받아 assigned Skin을 반환하는 시장형 별칭이다.
     *
     * @param string|string[] $target
     *
     * @throws BindingResolutionException
     */
    public function buildAssignedSkinEntity(
        array|string $target,
        ?string $deviceMode = null,
        ?string $instanceId = null,
    ): SkinEntity {
        $assignedTarget = $this->buildAssignedSkinTarget(
            $target,
            $instanceId,
        );

        return $this->getAssignedSkinEntity($assignedTarget, $deviceMode);
    }

    /**
     * target에 지정된 settings Skin을 반환하는 시장형 별칭이다.
     *
     * @throws BindingResolutionException
     *
     * @noinspection PhpUnused
     */
    public function buildAssignedSettingsSkinEntity(string $target): SkinEntity
    {
        return $this->getAssignedSettings($target);
    }

    /**
     * 다중 device mode에 대한 assigned Skin을 한 번에 조회하는 시장형 별칭이다.
     *
     * @param string|string[] $target
     * @param array<int, string> $deviceModes
     *
     * @return array<string, SkinEntity>
     *
     * @throws BindingResolutionException
     *
     * @noinspection PhpUnused
     */
    public function buildAssignedSkinEntityByDevices(
        array|string $target,
        array $deviceModes,
        ?string $instanceId = null,
    ): array {
        $skinsByMode = [];

        foreach ($deviceModes as $deviceMode) {
            $skinsByMode[$deviceMode] = $this->buildAssignedSkinEntity(
                $target,
                $deviceMode,
                $instanceId,
            );
        }

        return $skinsByMode;
    }

    /**
     * 선택 정보가 없을 때 사용할 target별 기본 Skin id를 등록한다.
     */
    public function setDefaultSkin(string $target, string $skinId): void
    {
        $this->defaultSkinStore->setSkin($target, $skinId);
    }

    /**
     * settings Skin 선택 정보가 없을 때 사용할 target별 기본 settings Skin id를 등록한다.
     */
    public function setDefaultSettingsSkin(string $target, string $skinId): void
    {
        $this->defaultSkinStore->setSettingsSkin($target, $skinId);
    }

    /**
     * target 배열과 optional instance id를 store key 문자열로 정규화한다.
     *
     * @param string|array<int, string|null> $target
     *
     * @deprecated SkinTarget::buildStoreKey()를 직접 사용한다.
     */
    public function mergeKey(array|string $target, ?string $instanceId = null): string
    {
        return SkinTarget::buildStoreKey(
            $target,
            $instanceId,
        );
    }

    /**
     * 기본 settings skin 지정이 없을 때 target에 등록된 첫 settings skin을 반환한다.
     *
     * @throws BindingResolutionException
     */
    protected function resolveFirstSettingsSkinEntity(string $primaryTarget): SkinEntity
    {
        $settingsSkins = $this->getList($primaryTarget, true);
        $firstSettingsSkin = array_shift($settingsSkins);

        if ($firstSettingsSkin instanceof SkinEntity) {
            return $firstSettingsSkin;
        }

        throw new SkinNotFoundException;
    }

    /**
     * target에 optional instance id를 결합해 assigned-skin 조회 입력을 구성한다.
     *
     * @param string|string[] $target
     *
     * @return string|string[]
     */
    protected function buildAssignedSkinTarget(array|string $target, ?string $instanceId): array|string
    {
        if ($instanceId === null) {
            return $target;
        }

        return is_array($target)
            ? array_merge($target, [$instanceId])
            : [$target, $instanceId];
    }

    /**
     * 호출 인자 mode를 우선 사용하고, 없으면 MobileDetector 결과로 기본 mode를 결정한다.
     *
     * 명시 모드가 없을 때는 `mobile`/`desktop` 중 하나로 정규화해 assigned-skin 조회 계약을 유지한다.
     */
    private function resolveMode(?string $mode): string
    {
        if ($mode !== null) {
            return $mode;
        }

        return $this->detectMobileMode() === true
            ? SkinInstanceStore::SKIN_MODE_MOBILE
            : SkinInstanceStore::SKIN_MODE_DESKTOP;
    }

    /**
     * request context가 없는 CLI/test 환경에서는 기존 기본값처럼 desktop mode로 간주한다.
     */
    private function detectMobileMode(): bool
    {
        try {
            $request = request();
        } catch (Throwable) {
            return false;
        }

        return $this->mobileDetector->detect($request);
    }
}
