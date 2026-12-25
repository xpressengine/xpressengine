<?php

/**
 * Class RouteCollection
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Routing;

use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection as LaravelRouteCollection;

/**
 * Class RouteCollection
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class RouteCollection extends LaravelRouteCollection
{
    /**
     * A look-up table of routes by xpressengine source.
     *
     * @var array
     */
    protected $moduleList = [];

    protected $settingsMenuList = [];

    private ?array $cacheableRoutes = null;

    public function refreshNameLookups()
    {
        $this->nameList = [];
        $this->moduleList = [];
        $this->settingsMenuList = [];

        foreach ($this->getRoutes() as $route) {
            $this->addNameLookup($route->getAction(), $route);
        }
    }

    /**
     * 사이트마다 활성 플러그인이 다르므로 플러그인 부팅 전 라우트만 공유 캐시에 넣는다.
     */
    public function snapshotCacheableRoutes(): void
    {
        $this->cacheableRoutes = $this->getRoutes();
    }

    public function compile()
    {
        if ($this->cacheableRoutes === null) {
            return parent::compile();
        }

        $routes = new LaravelRouteCollection();

        foreach ($this->cacheableRoutes as $route) {
            $routes->add($route);
        }

        return $routes->compile();
    }

    /**
     * Get a route instance by its source.
     *
     * @param string $module module id
     *
     * @return Route|null
     */
    public function getByModule($module)
    {
        return isset($this->moduleList[$module]) ? $this->moduleList[$module] : null;
    }

    /**
     * getSettingsMenuRoutes
     *
     * @return array
     */
    public function getSettingsMenuRoutes()
    {
        return $this->settingsMenuList;
    }

    /**
     * Add the route to any look-up tables if necessary.
     *
     * @param Route $route illuminate route
     *
     * @return void
     */
    protected function addLookups($route)
    {
        $action = $route->getAction();
        $this->addNameLookup($action, $route);

        if (isset($action['controller'])) {
            $this->addToActionList($action, $route);
        }
    }

    protected function addToActionList($action, $route)
    {
        $this->actionList[trim($action['controller'], '\\')] ??= $route;
    }

    /**
     * Add a route to the controller source dictionary.
     *
     * @param array $action action array
     * @param Route $route route
     *
     * @return void
     */
    protected function addToModuleList($action, $route)
    {
        $this->moduleList[$action['module']] = $route;
    }

    /**
     * addToSettingsMenuList
     *
     * @param Route $route route
     *
     * @return void
     */
    protected function addToSettingsMenuList($route)
    {
        $this->settingsMenuList[] = $route;
    }

    protected function getLookupName(array $action)
    {
        if (! isset($action['as'])) {
            return null;
        }

        if (isset($action['module']) && ! str_starts_with($action['as'], $action['module'].'.')) {
            return $action['module'].'.'.$action['as'];
        }

        return $action['as'];
    }

    private function addNameLookup(array $action, Route $route): void
    {
        if (($name = $this->getLookupName($action)) !== null) {
            $this->nameList[$name] ??= $route;
        }

        if (isset($action['module'])) {
            $this->addToModuleList($action, $route);
        }

        if (isset($action['settings_menu'])) {
            $this->addToSettingsMenuList($route);
        }
    }
}
