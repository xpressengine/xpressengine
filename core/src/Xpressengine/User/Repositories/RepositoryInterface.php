<?php

/**
 * Interface RepositoryInterface
 *
 * @category    User
 * @package     Xpressengine\User\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Repositories;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Interface RepositoryInterface
 *
 * Repository Interface for User
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface RepositoryInterface
{
    /**
     * update
     *
     * @return Model
     */
    public function update(Model $item, array $data = []);

    /**
     * delete
     *
     * @param Model $item item
     *
     * @return bool|null
     *
     * @throws Exception
     */
    public function delete($item);

    /**
     * The name of Category model class
     *
     * @return string
     */
    public function getModel();

    /**
     * Set the name of Category model
     *
     * @param string $model model class
     *
     * @return void
     */
    public function setModel($model);

    /**
     * Create model instance
     *
     * @return Model
     */
    public function createModel();

    /**
     * query
     *
     * @return Builder
     */
    public function query();
}
