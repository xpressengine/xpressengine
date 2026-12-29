<?php

/**
 * Class MenuRepository
 *
 * @category    Menu
 * @package     Xpressengine\Menu\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Menu\Repositories;

use Illuminate\Database\QueryException;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Support\EloquentRepositoryTrait;

/**
 * Class MenuRepository
 *
 * @method Menu|null find(string|int $id, array $columns = ["*"])
 * @method Menu findOrFail(string|int $id, array $columns = ["*"])
 * @method \Illuminate\Database\Eloquent\Collection<int, Menu> all(array $columns = ["*"])
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MenuRepository
{
    /** @use EloquentRepositoryTrait<Menu> */
    use EloquentRepositoryTrait;

    /**
     * Limit count of retry for ID duplicated
     *
     * @var int
     */
    public const int DUPLICATE_RETRY_CNT = 2;

    /**
     * IdentifierGenerator instance
     *
     * @var IdentifierGenerator
     */
    protected $generator;

    /**
     * MenuRepository constructor.
     *
     * @param IdentifierGenerator $generator IdentifierGenerator instance
     */
    public function __construct(IdentifierGenerator $generator)
    {
        $this->generator = $generator;
    }

    /**
     * Create menu
     *
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function create(array $attributes = [])
    {
        $model = $this->createModel();
        $model->fill($attributes);

        $retryCount = 0;

        while (true) {
            try {
                $model->{$model->getKeyName()} = $this->generator->generateId();
                $model->save();

                break;
            } catch (QueryException $e) {
                if (++$retryCount >= static::DUPLICATE_RETRY_CNT || $e->getCode() != '23000') {
                    throw $e;
                }
            }
        }

        return $model;
    }

    /**
     * Find a menu by its primary key. and with relations
     *
     * @param string $id identifier
     * @param string|array $with relation name
     *
     * @return Menu|null
     */
    public function findWith($id, $with = [])
    {
        return $this->query()->with($with)->find($id);
    }

    /**
     * Get menu list by site keyword. and with relations
     *
     * @param string $siteKey site key
     * @param string|array $with relation name
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Menu>
     */
    public function fetchBySiteKey($siteKey, $with = [])
    {
        return $this->query()->with($with)->where('site_key', $siteKey)->get();
    }
}
