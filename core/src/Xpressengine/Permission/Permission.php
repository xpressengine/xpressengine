<?php
/**
 * This file is a registered information.
 *
 * PHP version 7
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Permission;

use ArrayIterator;
use IteratorAggregate;
use Traversable;
use Xpressengine\Support\Entity;

/**
 * Class Permission
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 *
 * @property int $id
 * @property string $site_key
 * @property string $name
 */
class Permission extends Entity implements IteratorAggregate
{
    /**
     * Parent Registered instance
     *
     * @var Permission
     */
    protected $parent;

    /**
     * Grant object
     *
     * @var Grant
     */
    protected $grant;

    /**
     * constructor
     *
     * @param array $attributes attributes array
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $grantInfo = isset($attributes['grants']) ? json_decode($attributes['grants'], true) : [];
        $this->grant = new Grant($grantInfo);
    }

    /**
     * Add parent to ancestor
     *
     * @param Permission $parent parent instance
     * @return void
     */
    public function addParent(Permission $parent)
    {
        if ($this->isParent($parent) === true) {
            $this->parent = $parent;
        } elseif ($this->parent !== null) {
            $this->parent->addParent($parent);
        }
    }

    /**
     * Check parent of current at a given.
     *
     * @param Permission $parent parent instance
     * @return bool
     */
    protected function isParent(Permission $parent)
    {
        $aLen = count(explode('.', $this->name));
        $bLen = count(explode('.', $parent->name));

        return $aLen - 1 == $bLen ?: false;
    }

    /**
     * Returns parent registered
     *
     * @return Permission
     */
    public function getParent()
    {
        return $this->parent;
    }

    /**
     * Get value of without inherit
     *
     * @param string $key grant action name
     * @return mixed|null
     */
    public function pure($key)
    {
        return isset($this->grant->{$key}) ? $this->grant->{$key} : null;
    }

    /**
     * Set the grant
     *
     * @param Grant $grant grant object
     * @return void
     */
    public function setGrant(Grant $grant)
    {
        $this->grant = $grant;
    }

    /**
     * Set the item at a given offset.
     *
     * @param mixed $offset array offset
     * @param mixed $value  array value
     * @return void
     */
    public function offsetSet($offset, $value): void
    {
        // nothing to do
    }

    /**
     * Unset the item at a given offset.
     *
     * @param string $offset array offset
     * @return void
     */
    public function offsetUnset($offset): void
    {
        // nothing to do
    }

    /**
     * Determine if an item exists at an offset.
     *
     * @param mixed $offset array offset
     * @return bool
     */
    public function offsetExists($offset): bool
    {
        return isset($this->grant->{$offset});
    }

    /**
     * Get an item at a given offset.
     *
     * @param mixed $offset array offset
     * @return mixed
     */
    public function offsetGet($offset): mixed
    {
        return isset($this->grant->{$offset}) ? $this->grant->{$offset}
                                            : ($this->parent !== null ? $this->parent[$offset] : null);
    }

    /**
     * Get an iterator for the items.
     *
     * @return ArrayIterator
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->grant->getAttributes());
    }

    /**
     * returns current attributes
     *
     * @return array
     */
    public function getAttributes()
    {
        $this->attributes['grants'] = json_encode($this->grant->getAttributes());

        return $this->attributes;
    }

    /**
     * Returns depth
     *
     * @return int
     */
    public function getDepth()
    {
        return count(explode('.', $this->name));
    }

    /**
     * Dynamically set attributes on the object.
     *
     * override. Fluent::__set call offsetGet
     *
     * @param string $key   key
     * @param mixed  $value value
     * @return void
     */
    public function __set($key, $value)
    {
        $this->attributes[$key] = $value;
    }
}
