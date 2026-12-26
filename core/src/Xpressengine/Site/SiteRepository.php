<?php

/**
 * Class SiteRepository
 *
 * @category    Site
 * @package     Xpressengine\Site
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Site;

use Illuminate\Support\Arr;
use Xpressengine\Site\Exceptions\CanNotUseDomainException;
use Xpressengine\Support\EloquentRepositoryTrait;

/**
 * Class SiteRepository
 *
 * @category    Site
 * @package     Xpressengine\Site
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @method Site|null find(string|int $id, array $columns = ['*'])
 */
class SiteRepository
{
    /** @use EloquentRepositoryTrait<Site> */
    use EloquentRepositoryTrait;

    /**
     * Create a new site model object
     *
     * @return Site
     */
    public function create(array $attributes)
    {
        $host = Arr::get($attributes, 'host');

        if (! $host || $this->query()->where('host', $host)->exists()) {
            throw new CanNotUseDomainException(['host' => $host]);
        }

        return $this->createModel()->create($attributes);
    }

    /**
     * Delete object by host name
     *
     * @param string $host host
     *
     * @return bool|int
     */
    public function deleteByHost($host)
    {
        if ($site = $this->query()->where('host', $host)->first()) {
            return $this->delete($site);
        }

        return false;
    }

    /**
     * Find a object by given column and value
     *
     * @param string $column column name
     * @param string $value value
     *
     * @return Site|null
     */
    public function findBy($column, $value)
    {
        return $this->query()->where($column, $value)->first();
    }
}
