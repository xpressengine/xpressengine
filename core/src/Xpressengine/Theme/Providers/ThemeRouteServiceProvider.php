<?php

/**
 * Class ThemeRouteServiceProvider
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Theme\HttpMiddlewares\SelectBlankThemeMiddleware;
use Xpressengine\Theme\HttpMiddlewares\SelectThemeMiddleware;

/**
 * Class ThemeRouteServiceProvider
 *
 * Theme 라우트 미들웨어 별칭을 등록한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeRouteServiceProvider extends ServiceProvider
{
    /**
     * Router에 등록할 Theme 미들웨어 alias 매핑이다.
     *
     * @var array<string, class-string>
     */
    private const array MIDDLEWARE_ALIAS_MAP = [
        'theme' => SelectThemeMiddleware::class,
        'theme.blank' => SelectBlankThemeMiddleware::class,
    ];

    /**
     * Theme 라우트 미들웨어 alias를 부팅 단계에서 등록한다.
     */
    public function boot(): void
    {
        /** @var Router $router */
        $router = $this->app->make('router');

        foreach (self::MIDDLEWARE_ALIAS_MAP as $alias => $middlewareClass) {
            $router->aliasMiddleware($alias, $middlewareClass);
        }
    }
}
