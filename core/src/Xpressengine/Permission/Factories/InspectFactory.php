<?php

/**
 * Class InspectFactory
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Factories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Factories;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Xpressengine\Permission\Exceptions\PermissionInspectException;
use Xpressengine\Permission\Inspects\Concerns\PermissionInspectInterface;
use Xpressengine\Permission\Stores\InspectStore;

/**
 * Class InspectFactory
 *
 * 권한 타입별 검사기 클래스 매핑을 해석해 런타임 검사기를 생성하는 팩토리.
 *
 * [책임]
 * - 통과 규칙(pass)과 예외 규칙(except) 검사기 매핑을 분리해 보관.
 * - 컨테이너 기반 생성 실패나 타입 불일치 시 즉시 실패를 전파해
 *   상위 권한 판단 로직에서 잘못된 타입을 조기에 감지.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Factories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class InspectFactory
{
    /**
     * 팩토리를 구성할 DI 컨테이너를 주입받는다.
     */
    public function __construct(
        private Container $container,
        private InspectStore $inspectStore,
    ) {
    }

    /**
     * pass(허용) 검사기 타입 맵을 인스턴스화한다.
     *
     * 권한 타입 문자열을 키로 하여 {@see PermissionInspectInterface} 구현체를 생성한다.
     *
     * @return array<string, PermissionInspectInterface>
     *
     * @throws PermissionInspectException 인터페이스 계약을 만족하지 않는 인스턴스가 주입된 경우
     */
    public function makePassInspects(): array
    {
        return array_map(
            $this->makeInspect(...),
            $this->inspectStore->allPassInspects(),
        );
    }

    /**
     * except(예외) 검사기 타입 맵을 인스턴스화한다.
     *
     * 권한 타입 문자열을 키로 하여 {@see PermissionInspectInterface} 구현체를 생성한다.
     *
     * @return array<string, PermissionInspectInterface>
     *
     * @throws PermissionInspectException 인터페이스 계약을 만족하지 않는 인스턴스가 주입된 경우
     */
    public function makeExceptInspects(): array
    {
        return array_map(
            $this->makeInspect(...),
            $this->inspectStore->allExceptInspects(),
        );
    }

    /**
     * 컨테이너로 생성한 객체가 검사기 계약을 준수하는지 런타임에서 검증한다.
     *
     * @param class-string<PermissionInspectInterface> $inspect
     *
     * @throws BindingResolutionException
     * @throws PermissionInspectException
     */
    private function makeInspect(string $inspect): PermissionInspectInterface
    {
        $permissionInspect = $this->container->make(
            $inspect,
        );

        if (! $permissionInspect instanceof PermissionInspectInterface) {
            throw new PermissionInspectException([
                'inspect' => $inspect,
                'interface' => PermissionInspectInterface::class,
            ]);
        }

        return $permissionInspect;
    }
}
