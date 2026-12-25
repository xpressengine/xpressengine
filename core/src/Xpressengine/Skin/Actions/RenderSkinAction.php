<?php

/**
 * Class RenderSkinAction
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

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Container\BindingResolutionException;
use Throwable;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\Stores\DefaultSkinStore;
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\Skin\Values\SkinTarget;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;

/**
 * Class RenderSkinAction
 *
 * target 기준 Skin 선택/구성과 최종 render 호출을 조합한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class RenderSkinAction
{
    public function __construct(
        private ResolveAssignedSkinAction $resolveAssignedSkinAction,
        private DefaultSkinStore $defaultSkinStore,
        private SkinComponentStore $skinComponentStore,
        private SkinEntityFactory $skinEntityFactory,
        private SkinErrorResponseAction $skinErrorResponseAction,
        private Guard $guard,
    ) {
    }

    /**
     * target의 할당된 Skin에 view와 데이터를 적용해 렌더링한다.
     *
     * @throws BindingResolutionException
     * @throws Throwable
     */
    public function renderTargetSkin($target, string $view, array $viewData = [], ?string $deviceMode = null): mixed
    {
        $skinEntity = $this->resolveAssignedSkinAction->resolveAssignedSkinEntity(
            skinTarget: SkinTarget::fromTarget($target),
            mode: $deviceMode ?? SkinInstanceStore::SKIN_MODE_DESKTOP,
        );

        return $this->executeWithErrorPolicy(
            fn (): mixed => $this->renderSkin(
                $skinEntity,
                $view,
                $viewData,
            ),
        );
    }

    /**
     * target의 settings Skin에 view와 데이터를 적용해 렌더링한다.
     *
     * @throws BindingResolutionException
     * @throws Throwable
     */
    public function renderTargetSettingsSkin($target, string $view, array $viewData = []): mixed
    {
        $skinEntity = $this->resolveSettingsSkinEntity(
            SkinTarget::fromTarget($target)->primary(),
        );

        return $this->executeWithErrorPolicy(
            fn (): mixed => $this->renderSkin(
                $skinEntity,
                $view,
                $viewData,
            ),
        );
    }

    /**
     * target에 대응되는 settings SkinEntity를 확정한다.
     *
     * 기본 settings skin id가 있으면 즉시 반환하고, 없으면 등록된 첫 settings skin을 선택한다.
     *
     * @throws BindingResolutionException
     */
    private function resolveSettingsSkinEntity(string $primaryTarget): SkinEntity
    {
        $settingsSkinId = $this->defaultSkinStore->getSettingsSkin(
            $primaryTarget,
        );

        if (is_string($settingsSkinId)) {
            return $this->buildSettingsSkinEntityFromRegistry(
                $settingsSkinId,
            );
        }

        $settingsSkinClasses = $this->skinComponentStore->resolveSkinClasses(
            target: $primaryTarget,
            isSettings: true,
        );

        $settingsSkins = $this->skinEntityFactory->makeMany(
            $settingsSkinClasses,
        );

        $firstSettingsSkin = array_shift($settingsSkins);

        if ($firstSettingsSkin instanceof SkinEntity) {
            return $firstSettingsSkin;
        }

        throw new SkinNotFoundException();
    }

    /**
     * settings skin id를 registry에서 찾아 SkinEntity로 변환한다.
     *
     * @throws BindingResolutionException
     */
    private function buildSettingsSkinEntityFromRegistry(string $settingsSkinId): SkinEntity
    {
        $settingsSkinClass = $this->skinComponentStore->findSkinClass(
            $settingsSkinId,
        );

        if ($settingsSkinClass === null) {
            throw new SkinNotFoundException();
        }

        return $this->skinEntityFactory->make($settingsSkinClass);
    }

    /**
     * SkinEntity에 view/data를 주입해 최종 출력을 생성한다.
     *
     * @param array<string, mixed> $viewData
     *
     * @noinspection PhpMixedReturnTypeCanBeReducedInspection
     */
    private function renderSkin(SkinEntity $skinEntity, string $view, array $viewData): mixed
    {
        return $skinEntity
            ->setView($view)
            ->setData($viewData)
            ->render();
    }

    /**
     * 예외가 발생할 수 있는 Skin 최종 렌더링 경계를 공통 오류 노출 정책으로 감싼다.
     *
     * @param callable(): mixed $callback
     *
     * @throws Throwable
     */
    private function executeWithErrorPolicy(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $throwable) {
            return $this->skinErrorResponseAction->toResponse(
                $throwable,
                $this->resolveCurrentUser(),
            );
        }
    }

    /**
     * 인증 guard에서 Skin 렌더링 주체를 해석한다.
     */
    private function resolveCurrentUser(): UserInterface
    {
        $guardUser = $this->guard->user();

        return $guardUser instanceof UserInterface ? $guardUser : new Guest();
    }
}
