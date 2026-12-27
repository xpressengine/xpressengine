<?php

/**
 * Class ComponentServiceProvider
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Providers;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Permission\Components\UIObjects\PermissionUIObject;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class ComponentServiceProvider
 *
 * 권한 UI Object를 플러그인 등록기에 등록해 Section 렌더링 경로를 제공한다.
 *
 * [책임]
 * - 기본 권한 UI 컴포넌트 후보를 정리한다.
 * - 등록 시점의 중복 등록을 방지해 idempotent하게 동작한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ComponentServiceProvider extends ServiceProvider
{
    /**
     * 권한 도메인에서 기본으로 제공하는 UIObject 클래스 목록.
     *
     * @var array<int, class-string>
     */
    private const array BASE_UI_OBJECTS = [
        PermissionUIObject::class,
    ];

    /**
     * 중복 등록을 방지하기 위한 실행 상태 플래그.
     */
    private bool $componentsRegistered = false;

    /**
     * 플러그인 등록기 준비 시점과 선행 등록 상태를 모두 고려해 UIObject를 등록한다.
     *
     * @throws BindingResolutionException
     */
    public function register(): void
    {
        $registerComponents = function (PluginRegister $pluginRegister): void {
            $this->registerComponents($pluginRegister);
        };

        $this->app->resolving(
            abstract: 'xe.pluginRegister',
            callback: $registerComponents,
        );

        // resolved된 pluginRegister가 이미 존재하면 즉시 한 번 더 등록을 수행해
        // 해결 시점이 이미 지난 초기화 경로도 누락 없이 처리한다.
        if ($this->app->resolved(abstract: 'xe.pluginRegister')) {
            $registerComponents(
                $this->app->make(abstract: 'xe.pluginRegister'),
            );
        }
    }

    /**
     * 등록 상태를 추적해 동일 컴포넌트가 중복으로 들어오는 걸 차단한다.
     */
    private function registerComponents(PluginRegister $pluginRegister): void
    {
        if ($this->componentsRegistered) {
            return;
        }

        $resolvedComponents = $this->resolveComponents(
            componentClasses: self::BASE_UI_OBJECTS,
        );

        if ($resolvedComponents === []) {
            return;
        }

        $this->componentsRegistered = true;

        foreach ($resolvedComponents as $resolvedComponent) {
            // PluginRegister::exists()가 제공되면 기존 동의한 정체성(클래스 기준)으로 중복 등록을 선차단한다.
            if (method_exists(
                $pluginRegister,
                'exists',
            ) && $pluginRegister->exists($resolvedComponent)) {
                continue;
            }

            // getId() 기반 등록이 이미 존재하면 별도 조회 경로를 통해 중복 생성을 차단한다.
            if (method_exists(
                $resolvedComponent,
                'getId',
            ) && $pluginRegister->get($resolvedComponent::getId()) !== null) {
                continue;
            }

            // 위 두 경로에서 모두 미중복일 때만 실제 등록을 수행한다.
            $pluginRegister->add(
                $resolvedComponent,
            );
        }
    }

    /**
     * 등록 후보를 문자열 정규화·유일성·클래스 존재성 기준으로 걸러낸다.
     *
     * @param array<array-key, mixed> $componentClasses
     *
     * @return list<class-string>
     */
    private function resolveComponents(array $componentClasses): array
    {
        $resolved = [];
        $unique = [];

        foreach ($componentClasses as $componentClass) {
            // 문자열이 아니거나 빈 문자열이면 후보로 사용할 수 없으므로 스킵한다.
            if (! is_string($componentClass) || ($normalized = ltrim(
                trim($componentClass),
                '\\',
            )) === '') {
                continue;
            }

            // 중복 클래스명이나 자동 로딩 가능한 클래스가 아닌 값은 등록 후보에서 제외한다.
            if (isset($unique[$normalized]) || ! class_exists($normalized)) {
                continue;
            }

            $unique[$normalized] = true;
            $resolved[] = $normalized;
        }

        return $resolved;
    }
}
