<?php

/**
 * Class XeRedirect
 *
 * @category    Presenter
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Routing\Redirector as RoutingRedirector;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Presenter\Redirector;
use Xpressengine\Presenter\RedirectResponse as PresenterRedirectResponse;

/**
 * Class XeRedirect
 *
 * 리다이렉트(Redirect) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static PresenterRedirectResponse createRedirect(string $path, int $status, array $headers) 커스텀 RedirectResponse 생성
 * @method static PresenterRedirectResponse to(string $path, int $status = 302, array $headers = [], bool|null $secure = null) 지정 URL로 리다이렉트
 * @method static PresenterRedirectResponse route(string $route, mixed $parameters = [], int $status = 302, array $headers = []) 라우트 이름으로 리다이렉트
 * @method static PresenterRedirectResponse action(string|array $action, mixed $parameters = [], int $status = 302, array $headers = []) 컨트롤러 액션으로 리다이렉트
 * @method static PresenterRedirectResponse back(int $status = 302, array $headers = [], mixed $fallback = false) 이전 페이지로 리다이렉트
 * @method static PresenterRedirectResponse away(string $path, int $status = 302, array $headers = []) 외부 URL로 리다이렉트
 * @method static PresenterRedirectResponse guest(string $path, int $status = 302, array $headers = [], bool|null $secure = null) 게스트 리다이렉트
 * @method static PresenterRedirectResponse intended(string $default = '/', int $status = 302, array $headers = [], bool|null $secure = null) 의도된 URL로 리다이렉트
 * @method static string|null getIntendedUrl() 의도된 URL 조회
 * @method static RoutingRedirector setIntendedUrl(string $url) 의도된 URL 설정
 *
 * @see Redirector
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeRedirect extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Redirector::class;
    }
}
