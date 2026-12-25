<?php

/**
 * Class FreezeSeo
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Middlewares
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Middlewares;

use Closure;
use Xpressengine\Http\Request;
use Xpressengine\Seo\SeoHandler;

/**
 * Class FreezeSeo
 *
 * SEO 처리 중단 미들웨어.
 *
 * 이 미들웨어가 적용된 요청에서는 SEO 메타 태그 생성이 중단되며,
 * 대신 <meta name="robots" content="noindex"> 태그가 출력됩니다.
 *
 * [사용 예시]
 * Route::middleware('xe.seo.freeze')->get(...)
 * Route::middleware('xe.seo.freeze:manage')->group(...)
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Middlewares
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class FreezeSeo
{
    /**
     * 요청 수명주기 중 SEO 실행 상태를 제어할 핸들러를 주입한다.
     */
    public function __construct(
        private SeoHandler $seoHandler,
    ) {
    }

    /**
     * 현재 요청에 한해 SEO 메타 출력 파이프라인을 동결한다.
     *
     * `manage` 모드에서는 관리자 요청일 때만 동결하고,
     * 모드를 지정하지 않으면 항상 동결한다.
     */
    public function handle(Request $request, Closure $next, ?string $mode = null): mixed
    {
        if ($mode === 'manage' && ! $request->isManageRequest()) {
            return $next($request);
        }

        $this->seoHandler->notExec();

        return $next($request);
    }
}
