<?php

/**
 * Class CategoryRepository
 *
 * @category    Category
 * @package     Xpressengine\Category\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Category\Repositories;

use Xpressengine\Support\EloquentRepositoryTrait;

/**
 * Class CategoryRepository
 *
 * @method \Xpressengine\Category\Models\Category|null find(string|int $id, array $columns = ["*"])
 * @method \Xpressengine\Category\Models\Category findOrFail(string|int $id, array $columns = ["*"])
 * @method \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\Category\Models\Category> all(array $columns = ["*"])
 * @method \Xpressengine\Category\Models\Category create(array $attributes = [])
 *
 * @category    Category
 * @package     Xpressengine\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CategoryRepository
{
    /** @use EloquentRepositoryTrait<\Xpressengine\Category\Models\Category> */
    use EloquentRepositoryTrait;
}
