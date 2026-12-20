<?php

/**
 * Class ModuleValidator
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Routing;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Matching\ValidatorInterface;
use Illuminate\Routing\Route;
use Xpressengine\Site\SiteHandler;

/**
 * Class ModuleValidator
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ModuleValidator implements ValidatorInterface
{
    use InstanceRouteChecker;

    /**
     * this is not instance route
     */
    const bool THIS_IS_NOT_INSTANCE_ROUTE = true;

    /**
     * route not match
     */
    const bool NOT_MATCH_INSTANCE_ROUTE_SOURCE = false;

    /**
     * route match
     */
    const bool INSTANCE_ROUTE_MATCHED = true;

    /**
     * @var RouteRepository
     */
    private $routeRepo;

    /**
     * @var SiteHandler
     */
    private $siteHandler;

    /**
     * boot
     *
     * @param RouteRepository $routeRepo route handler
     * @param SiteHandler $siteHandler site handler
     *
     * @return void
     */
    public function boot(RouteRepository $routeRepo, SiteHandler $siteHandler)
    {
        $this->routeRepo = $routeRepo;
        $this->siteHandler = $siteHandler;
    }

    /**
     * Validate a given rule against a route and request.
     *
     * @param Route $route laravel route
     * @param Request $request laravel request
     *
     * @return bool
     */
    public function matches(Route $route, Request $request)
    {
        if (! $this->canReview($route)) {
            return static::THIS_IS_NOT_INSTANCE_ROUTE;
        }

        try {
            $instanceRoute = $this->getInstanceRoute($request);
            $routeSource = $this->getRouteModule($route);

            if ($instanceRoute === null || $instanceRoute->module !== $routeSource) {
                return static::NOT_MATCH_INSTANCE_ROUTE_SOURCE;
            } else {
                return static::INSTANCE_ROUTE_MATCHED;
            }
        } catch (Exception) {
            return false;
        }
    }

    /**
     * 라우트 검증과 테마 선택에 같은 사이트의 인스턴스를 사용한다.
     */
    public function getInstanceRoute(Request $request): ?InstanceRoute
    {
        $firstSegment = $request->segment(1);
        $siteKey = $this->siteHandler->getCurrentSiteKey();

        if ($firstSegment === null) {
            $instanceRoute = $this->getHomeInstanceRoute();
        } else {
            $instanceRoute = $this->routeRepo->findByUrlAndSiteKey($firstSegment, $siteKey);
        }

        return $instanceRoute?->site_key === $siteKey ? $instanceRoute : null;
    }

    /**
     * canReview
     *
     * @param Route $route laravel route
     *
     * @return bool
     */
    private function canReview(Route $route)
    {
        if (! is_null($route->getCompiled()->getHostRegex())) {
            return false;
        }

        if (! $this->isInstance($route)) {
            return false;
        }

        $actions = $route->getAction();

        if (isset($actions['module'])) {
            return true;
        }

        return false;
    }

    /**
     * getRouteModule
     *
     * @param Route $route route
     *
     * @return mixed
     */
    private function getRouteModule(Route $route)
    {
        $actions = $route->getAction();

        return $actions['module'];
    }

    private function getHomeInstanceRoute(): ?InstanceRoute
    {
        $homeInstanceId = $this->siteHandler->getHomeInstanceId();

        return $homeInstanceId === null ? null : $this->routeRepo->findByInstanceId($homeInstanceId);
    }
}
