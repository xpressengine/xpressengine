<?php

/**
 * Class SelectBlankThemeMiddleware
 *
 * @category    Theme
 * @package     Xpressengine\Theme\HttpMiddlewares
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\HttpMiddlewares;

use Closure;
use Illuminate\Http\Request;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class SelectBlankThemeMiddleware
 *
 * 현재 요청을 빈 테마 렌더링 상태로 강제 전환한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\HttpMiddlewares
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SelectBlankThemeMiddleware
{
    public function __construct(
        private ThemeHandler $themeHandler,
    ) {
    }

    /**
     * 요청 처리 전에 blank theme를 선택하고 다음 미들웨어로 전달한다.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $this->themeHandler->selectBlankTheme();

        return $next($request);
    }
}
