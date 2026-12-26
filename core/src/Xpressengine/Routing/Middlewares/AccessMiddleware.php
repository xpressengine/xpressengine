<?php

/**
 * Class AccessMiddleware
 *
 * @category    Routing
 * @package     Xpressengine\Routing\Middlewares
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Routing\Middlewares;

use Closure;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Http\Request;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class AccessMiddleware
 *
 * 현재 라우팅된 메뉴 항목의 공개 여부와 접근 권한을 검사한다.
 *
 * @category    Routing
 * @package     Xpressengine\Routing\Middlewares
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AccessMiddleware
{
    public function __construct(
        protected GateContract $gate,
    ) {
    }

    /**
     * 현재 요청의 메뉴 접근 가능 여부를 검사한 뒤 다음 파이프라인으로 넘긴다.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $this->checkPermission();

        return $next($request);
    }

    /**
     * 현재 메뉴의 활성 상태와 사용자 접근 권한을 함께 검증한다.
     *
     * @throws NotFoundHttpException 메뉴가 비활성화된 상태로 노출되면 404로 차단한다.
     * @throws AccessDeniedHttpException 메뉴는 존재하지만 현재 사용자에게 접근 권한이 없으면 차단한다.
     */
    protected function checkPermission(): void
    {
        $menuItem = $this->getMenuItem();

        if (! $menuItem instanceof MenuItem) {
            throw new NotFoundHttpException;
        }

        $user = Auth::user();

        $rating = $user instanceof UserInterface
            ? $user->getRating() ?? Rating::GUEST
            : Rating::GUEST;

        if (! $menuItem->activated) {
            throw new NotFoundHttpException;
        }

        if ($this->shouldDenyAccess($rating, $menuItem)) {
            throw new AccessDeniedHttpException;
        }
    }

    /**
     * 인스턴스 라우팅이 현재 요청에 연결한 메뉴 항목을 반환한다.
     */
    protected function getMenuItem(): ?MenuItem
    {
        return InstanceConfig::instance()->getMenuItem();
    }

    /**
     * 최고 관리자 우회 규칙을 반영해 현재 메뉴 접근을 차단해야 하는지 판단한다.
     */
    protected function shouldDenyAccess(string $rating, MenuItem $menuItem): bool
    {
        if ($rating === Rating::SUPER) {
            return false;
        }

        return $this->gate->denies('access', $menuItem);
    }
}
