<?php

/**
 * Class InstancePolicy
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Policies;

use Illuminate\Support\Facades\Gate;
use Xpressengine\Permission\Instance;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\User\UserInterface;

/**
 * Class InstancePolicy
 *
 * 인스턴스 기반 게이트 요청을 실제 권한 정책 검사로 중계한다.
 *
 * 권한이 등록되지 않은 인스턴스는 거부한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class InstancePolicy
{
    public function __construct(
        private PermissionHandler $permissionHandler,
    ) {
    }

    /**
     * 게이트의 동적 권한 이름을 권한 설정 액션명으로 전달한다.
     *
     * @param array{
     *     UserInterface,
     *     Instance
     * } $arguments 인자 배열 ([0] => User, [1] => Instance)
     *
     * @phpstan-param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments)
    {
        [$user, $instance] = $arguments;

        $permission = $this->permissionHandler->get(
            $instance->getName(),
            $instance->getSiteKey(),
        );

        if ($permission === null) {
            return false;
        }

        return Gate::forUser($user)->allows($name, $permission);
    }
}
