<?php

/**
 * Class PolicyServiceProvider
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

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Permission\Instance;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Policies\InstancePolicy;
use Xpressengine\Permission\Policies\PermissionPolicy;

/**
 * Class PolicyServiceProvider
 *
 * 권한 도메인 모델과 정책 클래스의 정적 매핑을 게이트에 등록한다.
 *
 * [책임]
 * - Instance/Permission 모델의 정책 바인딩을 부팅 시점에 선결정한다.
 * - 정책 맵을 단일 지점에서 관리해 정책 추가/변경 부담을 낮춘다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PolicyServiceProvider extends ServiceProvider
{
    /**
     * 정책 바인딩 대상 모델과 정책 클래스의 정적 맵.
     *
     * @var array<class-string, class-string>
     */
    private const array POLICY_MAP = [
        Instance::class => InstancePolicy::class,
        Permission::class => PermissionPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }

    /**
     * 게이트 정책 등록을 수행한다.
     */
    private function registerPolicies(): void
    {
        foreach (self::POLICY_MAP as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }
}
