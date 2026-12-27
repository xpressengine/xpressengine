<?php

/**
 * Trait EloquentRepositoryTrait
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Trait EloquentRepositoryTrait
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @template TModel of Model = Model
 */
trait EloquentRepositoryTrait
{
    /**
     * model class name
     *
     * repository 를 상속받아 사용할 경우를 위해 배열형태로 저장함
     *
     * @var array model names.
     */
    protected static $models = [];

    /**
     * __call
     *
     * @param string $name method name
     * @param array $arguments arguments
     *
     * @return mixed
     */
    public function __call($name, $arguments)
    {
        $model = $this->createModel();

        return call_user_func_array([
            $model,
            $name,
        ], $arguments);
    }

    /**
     * update
     *
     * @return Model
     */
    public function update(Model $item, array $data = [])
    {
        $item->update($data);

        return $item;
    }

    /**
     * delete
     *
     * @return bool|null
     *
     * @throws Exception
     */
    public function delete(Model $item)
    {
        return $item->delete();
    }

    /**
     * Increment a column's value by a given amount.
     *
     * @param string $column column
     * @param int $amount amount
     *
     * @return int
     */
    public function increment(Model $item, $column, $amount = 1)
    {
        return $item->increment($column, $amount);
    }

    /**
     * Decrement a column's value by a given amount.
     *
     * @param string $column column
     * @param int $amount amount
     *
     * @return int
     */
    public function decrement(Model $item, $column, $amount = 1)
    {
        return $item->decrement($column, $amount);
    }

    /**
     * The name of model class
     *
     * @return class-string<TModel>|null
     */
    public static function getModel()
    {
        return static::$models[get_called_class()] ?? null;
    }

    /**
     * Set the name of model
     *
     * @param class-string<TModel> $model model class
     *
     * @return void
     */
    public static function setModel($model)
    {
        static::$models[get_called_class()] = '\\'.ltrim($model, '\\');
    }

    /**
     * Create model instance
     *
     * @return TModel
     */
    public function createModel()
    {
        $class = $this->getModel();

        if ($class === null) {
            throw new LogicException('No model configured for '.static::class);
        }

        return new $class;
    }

    /**
     * query
     *
     * @return Builder<TModel>
     */
    public function query()
    {
        return $this->createModel()->newQuery();
    }
}
