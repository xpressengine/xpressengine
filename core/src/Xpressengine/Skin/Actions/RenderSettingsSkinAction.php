<?php

/**
 * Class RenderSettingsSkinAction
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
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;

/**
 * Class RenderSettingsSkinAction
 *
 * Skin 설정 화면 렌더링 경계를 담당한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class RenderSettingsSkinAction
{
    public function __construct(
        private SkinComponentStore $skinComponentStore,
        private SkinInstanceStore $skinInstanceStore,
        private SkinEntityFactory $skinEntityFactory,
        private SkinErrorResponseAction $skinErrorResponseAction,
        private Guard $guard,
    ) {
    }

    /**
     * Skin 설정 화면 HTML을 렌더링한다.
     *
     * @throws BindingResolutionException
     * @throws SkinNotFoundException
     * @throws Throwable
     */
    public function renderSetting(string $skinId, string $skinInstanceId): mixed
    {
        return $this->executeWithErrorPolicy(
            callback: function () use ($skinId, $skinInstanceId): mixed {
                $skinConfig = $this->resolveSkinConfig(
                    $skinInstanceId,
                    $skinId,
                );

                return $this->resolveSkinEntity($skinId, $skinConfig)->renderSetting($skinConfig);
            },
        );
    }

    /**
     * Skin 설정 렌더링 경계를 공통 오류 노출 정책으로 감싼다.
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

    /**
     * 저장된 Skin 설정값을 renderSetting() 입력 계약에 맞는 배열로 정규화한다.
     *
     * @return array<string, mixed>
     */
    private function resolveSkinConfig(string $skinInstanceId, string $skinId): array
    {
        $skinConfig = $this->skinInstanceStore->getConfigs(
            $skinInstanceId,
            $skinId,
        );

        return is_array($skinConfig) ? $skinConfig : [];
    }

    /**
     * 등록된 Skin component class와 저장된 설정값을 결합한 SkinEntity를 반환한다.
     *
     * @param array<string, mixed> $skinConfig
     *
     * @throws BindingResolutionException
     * @throws SkinNotFoundException
     */
    private function resolveSkinEntity(string $skinId, array $skinConfig): SkinEntity
    {
        $skinClass = $this->skinComponentStore->findSkinClass($skinId);

        if ($skinClass === null) {
            throw new SkinNotFoundException();
        }

        return $this->skinEntityFactory->make($skinClass, $skinConfig);
    }
}
