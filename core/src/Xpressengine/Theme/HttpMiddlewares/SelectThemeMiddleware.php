<?php

/**
 * Class SelectThemeMiddleware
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
 * Class SelectThemeMiddleware
 *
 * 라우트 미들웨어 파라미터로 전달된 테마 id를 현재 요청 테마로 선택한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\HttpMiddlewares
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SelectThemeMiddleware
{
    public function __construct(
        private ThemeHandler $themeHandler,
    ) {
    }

    /**
     * 요청 처리 전에 지정된 theme 식별자를 선택하고 다음 미들웨어로 전달한다.
     */
    public function handle(Request $request, Closure $next, string $themeIdentifier): mixed
    {
        $this->themeHandler->selectThemeIdentifier($themeIdentifier);

        return $next($request);
    }
}
