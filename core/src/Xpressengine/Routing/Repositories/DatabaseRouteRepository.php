<?php

/**
 * Class DatabaseRouteRepository
 *
 * @category    Routing
 * @package     Xpressengine\Routing\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Routing\Repositories;

use Illuminate\Contracts\Config\Repository as IlluminateConfig;
use Xpressengine\Routing\Exceptions\UnusableUrlException;
use Xpressengine\Routing\InstanceRoute;
use Xpressengine\Routing\RouteRepository;

/**
 * Class DatabaseRouteRepository
 *
 * @category  Routing
 * @package   Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DatabaseRouteRepository implements RouteRepository
{
    /**
     * Protected keyword for url first segment
     *
     * @var array
     */
    public $protectedUrl = [
        'locale',
        'auth',
        'user',
        'file',
        'tag',
        'fieldType',
        'temporary',
    ];

    /**
     * Laravel config instance
     *
     * @var IlluminateConfig
     */
    protected $configs;

    /**
     * The route model
     *
     * @var class-string<InstanceRoute>
     */
    protected $model;

    /**
     * DatabaseRouteRepository constructor.
     *
     * @param IlluminateConfig $configs Laravel config instance
     * @param class-string<InstanceRoute> $model The route model
     */
    public function __construct(IlluminateConfig $configs, $model)
    {
        $this->configs = $configs;
        $this->model = $model;
    }

    /**
     * Returns all route items
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, InstanceRoute>
     */
    public function all()
    {
        return $this->createModel()->newQuery()->get();
    }

    /**
     * Retrieve a route by url segment and site key
     *
     * @param string $url first segment of url
     * @param string $siteKey site key
     *
     * @return InstanceRoute|null
     */
    public function findByUrlAndSiteKey($url, $siteKey)
    {
        $model = $this->createModel();

        return $model->newQuery()->where('url', $url)->where('site_key', $siteKey)->first();
    }

    /**
     * Retrieve a route by instance identifier
     *
     * @param string $instanceId instance identifier
     *
     * @return InstanceRoute|null
     */
    public function findByInstanceId($instanceId)
    {
        $model = $this->createModel();

        return $model->newQuery()->where('instance_id', $instanceId)->first();
    }

    /**
     * Retrieve routes by site key
     *
     * @param string $siteKey site key
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, InstanceRoute>
     */
    public function fetchBySiteKey($siteKey)
    {
        $model = $this->createModel();

        return $model->newQuery()->where('site_key', $siteKey)->get();
    }

    /**
     * Retrieve routes by module name
     *
     * @param string $module module name
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, InstanceRoute>
     */
    public function fetchByModule($module)
    {
        $model = $this->createModel();

        return $model->newQuery()->where('module', $module)->get();
    }

    /**
     * Save a new route item and return the instance
     *
     * @param array $input route item attributes
     *
     * @return InstanceRoute
     */
    public function create(array $input)
    {
        /** @var InstanceRoute $model */
        $model = $this->createModel();
        $model->fill($input);

        return $this->put($model);
    }

    /**
     * Save the route item
     *
     * @param InstanceRoute $route route instance
     *
     * @return InstanceRoute
     */
    public function put(InstanceRoute $route)
    {
        if (! $this->validateUrl($route->site_key, $route->url, $route->exists === false)) {
            throw new UnusableUrlException(['url' => $route->url]);
        }

        $route->save();

        return $route;
    }

    /**
     * Delete the route item from the repository
     *
     * @param InstanceRoute $route route instance
     *
     * @return bool|null
     */
    public function delete(InstanceRoute $route)
    {
        return $route->delete();
    }

    /**
     * Create a new instance of the model.
     *
     * @return InstanceRoute
     */
    public function createModel()
    {
        $class = '\\'.ltrim($this->model, '\\');

        return new $class;
    }

    /**
     * Gets the name of the Eloquent user model.
     *
     * @return class-string<InstanceRoute>
     */
    public function getModel()
    {
        return $this->model;
    }

    /**
     * Sets the name of the Eloquent user model.
     *
     * @param class-string<InstanceRoute> $model model class
     *
     * @return $this
     */
    public function setModel($model)
    {
        $this->model = $model;

        return $this;
    }

    /**
     * Check validate given url
     *
     * @param string $siteKey site key
     * @param string $url first segment of url
     * @param bool $isNew if create new route then given true
     *
     * @return bool
     */
    protected function validateUrl($siteKey, $url, $isNew)
    {
        $checkIncludingSlash = strpos($url, '/');

        if ($checkIncludingSlash !== false) {
            return false;
        }

        $configUrl = $this->configs->get('xe.routing');

        if ($isNew && $this->findByUrlAndSiteKey($url, $siteKey) !== null) {
            return false;
        }

        if (in_array($url, $this->protectedUrl) or in_array($url, $configUrl)) {
            return false;
        }

        return true;
    }
}
