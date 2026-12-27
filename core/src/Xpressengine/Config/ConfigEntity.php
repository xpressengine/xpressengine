<?php

/**
 * Class ConfigEntity
 *
 * @category    Config
 * @package     Xpressengine\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Config;

use ArrayIterator;
use Illuminate\Support\Arr;
use IteratorAggregate;
use Traversable;
use Xpressengine\Config\Exceptions\NoParentException;
use Xpressengine\Support\Caster;
use Xpressengine\Support\Entity;

/**
 * Class ConfigEntity
 *
 * 대상의 설정을 가지고 제공해주는 클래스
 *
 * @category    Config
 * @package     Xpressengine\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @property string $name
 * @property string $site_key
 */
class ConfigEntity extends Entity implements IteratorAggregate
{
    /**
     * config value object
     *
     * @var ConfigVO
     */
    protected $vo;

    /**
     * parent by this config object
     *
     * @var ConfigEntity|null
     */
    protected $parent;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['name'];

    /**
     * constructor
     *
     * @param array $attributes name and variables
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setValueObject($attributes);
    }

    // name, site_key 등 엔티티 속성은 설정값과 별도로 읽는다.
    public function __get($key)
    {
        return parent::value($key);
    }

    /**
     * Dynamically set attributes on the object.
     *
     * override. Fluent::__set call offsetGet
     *
     * @param string $key key
     * @param mixed $value value
     *
     * @return void
     */
    public function __set($key, $value)
    {
        $this->attributes[$key] = $value;
    }

    /**
     * Fill all attributes
     *
     * @param iterable $attributes attributes in object
     *
     * @return $this
     */
    public function fill($attributes)
    {
        if ($attributes instanceof Traversable) {
            $attributes = iterator_to_array($attributes);
        }

        parent::fill($attributes);

        if (isset($attributes['vars'])) {
            $this->setValueObject($attributes);
        }

        return $this;
    }

    /**
     * get value, chain of responsibility
     *
     * @param string|null $name variable name
     * @param mixed $default default value
     *
     * @return mixed
     */
    public function get($name, $default = null)
    {
        if ($name === null) {
            return array_merge($this->parent?->all() ?? [], $this->vo->getAttributes());
        }

        $var = $this->getPure($name);

        if ($var !== null) {
            return value($var, $this);
        } elseif ($this->parent !== null) {
            return $this->parent->get($name, $default);
        }

        return $default;
    }

    /**
     * get pure object to array
     *
     * @return array
     */
    public function getPureAll()
    {
        return $this->vo->getAttributes();
    }

    /**
     * get pure value
     *
     * @param string $name variable name
     * @param mixed $default default value
     *
     * @return mixed
     */
    public function getPure($name, $default = null)
    {
        $segments = explode('.', $name);
        $key = array_shift($segments);

        if ($this->vo->{$key} !== null) {
            $value = $this->vo->{$key};

            if (blank($segments) || ! is_array($value)) {
                return $value;
            }

            return array_get($value, implode('.', $segments));
        }

        return $default;
    }

    /**
     * set entity value
     *
     * @param string $name variable name
     * @param mixed $value variable value
     *
     * @return $this
     */
    public function set($name, $value)
    {
        if ($value === null) {
            unset($this->vo->{$name});
        } else {
            $this->vo->{$name} = Caster::cast($value);
        }

        return $this;
    }

    /**
     * entities clear
     *
     * @return void
     */
    public function clear()
    {
        $this->vo = new ConfigVO;
    }

    /**
     * make hierarchy to upper
     *
     * @param ConfigEntity $ancestor config object
     *
     * @return void
     *
     * @throws NoParentException
     */
    public function setParent(ConfigEntity $ancestor)
    {
        if ($this->isAdjacency($ancestor->name, $this->name)) {
            $this->parent = $ancestor;
        } else {
            if (is_null($this->parent)) {
                throw new NoParentException;
            }

            $this->parent->setParent($ancestor);
        }
    }

    /**
     * get adjacency parent
     *
     * @return ConfigEntity|null
     */
    public function getParent()
    {
        return $this->parent;
    }

    /**
     * depth level
     *
     * @return int
     */
    public function getDepth()
    {
        return count(explode('.', $this->name));
    }

    /**
     * Determine if a given offset exists.
     *
     * @param string $offset array key name
     */
    public function offsetExists($offset): bool
    {
        return $this->get($offset) !== null;
    }

    /**
     * Get the value at a given offset.
     *
     * @param string $offset array key name
     */
    public function offsetGet($offset): mixed
    {
        return $this->get($offset);
    }

    /**
     * Set the value at a given offset.
     *
     * @param string $offset array key name
     * @param mixed $value array value
     */
    public function offsetSet($offset, $value): void
    {
        $this->set($offset, $value);
    }

    /**
     * Unset the value at a given offset.
     *
     * @param string $offset array key name
     */
    public function offsetUnset($offset): void
    {
        unset($this->vo->{$offset});
    }

    /**
     * Get an iterator for the items.
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->all());
    }

    /**
     * returns current attributes
     *
     * @return array
     */
    public function getAttributes()
    {
        $this->attributes['vars'] = json_encode($this->vo);

        return $this->attributes;
    }

    public function all($keys = null)
    {
        $parentAttributes = $this->parent !== null ? $this->parent->all() : [];
        $attributes = array_merge($parentAttributes, $this->vo->getAttributes());

        if (! $keys) {
            return $attributes;
        }

        $results = [];

        foreach (is_array($keys) ? $keys : func_get_args() as $key) {
            Arr::set($results, $key, Arr::get($attributes, $key));
        }

        return $results;
    }

    /**
     * Set value object
     *
     * @param array $attributes name and variables
     *
     * @return void
     */
    private function setValueObject(array $attributes)
    {
        $info = isset($attributes['vars'])
            && empty($attributes['vars']) === false ? json_decode($attributes['vars'], true) : [];

        $this->vo = new ConfigVO($info);
    }

    /**
     * check adjacency
     *
     * @param string $ancestorName higher level target name
     * @param string $descendantName lower level target name
     *
     * @return boolean
     */
    private function isAdjacency($ancestorName, $descendantName)
    {
        return count(explode('.', $descendantName)) - count(explode('.', $ancestorName)) === 1;
    }
}
