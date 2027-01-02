<?php

/**
 * Class SettingsMiddleware
 *
 * @category    Settings
 * @package     Xpressengine\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Settings;

use App\Facades\XeFrontend;
use Closure;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Xpressengine\Permission\Exceptions\NotSupportedException;
use Xpressengine\Permission\Instance;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\IpMatch;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Rating;

/**
 * Class SettingsMiddleware
 *
 * 이 클래스는 Xpressengine에서 route middleware로 작동한다.
 * 관리페이지에 접근하는 요청이 들어올 경우, 관리페이지용 테마를 적용시키고 권한을 검사하는 역할을 한다.
 *
 * @category    Settings
 * @package     Xpressengine\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SettingsMiddleware
{
    use IpMatch;

    /**
     * @var Application
     */
    protected $app;

    /**
     * @var GateContract
     */
    protected $gate;

    /**
     * 생성자이며, Application을 주입받는다.
     *
     * @param Application $app Application
     * @param GateContract $gate GateContract
     */
    public function __construct(Application $app, GateContract $gate)
    {
        $this->app = $app;
        $this->gate = $gate;
    }

    /**
     * route middleware에서 호출되는 메소드이며, 현재 Request가 관리페이지에 접근하는 요청인지 판단한다.
     * 관리페이지의 요청일 경우 관리페이지 테마를 적용하고, 접근권한이 있는지 체크한다.
     *
     * @param Request $request current request
     * @param Closure $next next middleware
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = $request->user();

        if (($user === null || $user instanceof Guest) && ! $request->expectsJson()) {
            return $this->app->make('redirect')->guest(route('login'))->with('alert', [
                'type' => 'warning',
                'message' => xe_trans('xe::tryAfterLogin'),
            ]);
        }

        // check permission
        $this->checkPermission($request);

        $this->checkTrustClient($request);

        // apply theme
        $this->applySettingsTheme();

        if (filled($errors = $this->app->make(PluginHandler::class)->getErrors())) {
            $request->session()->flash('bootfail', $errors);
        }

        XeFrontend::title(sprintf(
            '%s %s',
            xe_trans(XeFrontend::output('title')),
            xe_trans('xe::manage'),
        ));

        // The settings theme uses Bootstrap 3. Keep the site's paginator views intact.
        $view = Paginator::$defaultView;
        $simpleView = Paginator::$defaultSimpleView;
        Paginator::useBootstrapThree();

        try {
            return $next($request);
        } finally {
            Paginator::defaultView($view);
            Paginator::defaultSimpleView($simpleView);
        }
    }

    /**
     * 현재 요청에 대한 권한이 있는지 검사한다. Guest일 경우 무조건 권한없음으로 처리하며, 최고관리자인 경우 무조건 통과시킨다.
     *
     * @param Request $request current request
     *
     * @throws NotSupportedException
     * @return void
     */
    protected function checkPermission(Request $request)
    {
        $user = $request->user();

        if ($user === null || $user instanceof Guest) {
            throw new AccessDeniedHttpException;
        }

        if ($user->getRating() === Rating::SUPER) {
            return;
        }

        $route = $request->route();

        if (
            (
                $route->getName() === 'settings'
                || $route->getName() === 'settings.dashboard'
            )
            && $user->getRating() === Rating::MANAGER
        ) {
            return;
        }

        $permissionId = array_get($route->getAction(), 'permission');

        // A menu entry cannot substitute for an explicit route permission.
        if (
            (! is_string($permissionId) && ! is_int($permissionId))
            || trim((string) $permissionId) === ''
            || $this->gate->denies('access', new Instance('settings.'.$permissionId))
        ) {
            throw new AccessDeniedHttpException;
        }
    }

    /**
     * 클라이언트 주소가 설정페이지에 접근할수 있도록 허가되었는지 확인합니다.
     *
     * @return void
     */
    protected function checkTrustClient(Request $request)
    {
        $trusts = $this->app->make('config')['xe.settings.trusts'];

        if (! $this->match($request->ip(), $trusts)) {
            throw new AccessDeniedHttpException;
        }
    }

    /**
     * 관리페이지 테마를 지정한다.
     *
     * @return void
     */
    protected function applySettingsTheme()
    {
        $config = $this->app->make('config');

        /** @var ThemeHandler $themeHandler */
        $themeHandler = $this->app->make(ThemeHandler::class);

        $themeHandler->selectTheme($config->string('xe.settings.theme'));
    }
}
