<?php

/**
 * This file is abstract class for entity.
 *
 * PHP version 7
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Fluent;

/**
 * Abstract class Entity
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
abstract class Entity extends Fluent
{
    /**
     * The entity attribute's original state.
     *
     * @var array
     */
    protected $original = [];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [];

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['*'];

    /**
     * Indicates if the entity exists.
     *
     * @var bool
     */
    public $exists = false;

    /**
     * Constructor
     *
     * @param iterable $attributes attributes
     */
    public function __construct($attributes = [])
    {
        // 초기 속성은 XE의 대량 할당 제한을 거치지 않고 복원한다.
        parent::fill($attributes);

        $this->syncOriginal();
    }

    // 기존 XE 엔티티는 속성을 읽을 때 재정의한 get()을 거친다.
    public function __get($key)
    {
        return $this->get($key);
    }

    /**
     * Sync the original attributes with the current.
     *
     * @return $this
     */
    public function syncOriginal()
    {
        $this->original = $this->attributes;

        return $this;
    }

    /**
     * Get the entity's original attribute values.
     *
     * @param string|null $key key name
     * @param mixed $default default value when not exists
     * @return array
     */
    public function getOriginal($key = null, $default = null)
    {
        return Arr::get($this->original, $key, $default);
    }

    /**
     * @param iterable $attributes attributes
     * @return $this
     */
    public function fill($attributes)
    {
        foreach ($attributes as $key => $val) {
            if ($this->isFillable($key)) {
                $this->attributes[$key] = $val;
            }
        }

        return $this;
    }

    /**
     * Determine if the given attribute may be mass assigned.
     *
     * @param string $key key name
     * @return bool
     */
    public function isFillable($key)
    {
        if (in_array($key, $this->fillable)) {
            return true;
        }

        if ($this->isGuarded($key)) {
            return false;
        }

        return empty($this->fillable);
    }

    /**
     * Determine if the given key is guarded.
     *
     * @param string $key key name
     * @return bool
     */
    public function isGuarded($key)
    {
        return in_array($key, $this->guarded) || $this->guarded == ['*'];
    }

    /**
     * Get the attributes that have been changed since last sync.
     *
     * @return array
     */
    public function getDirty()
    {
        return array_diff_assoc($this->getAttributes(), $this->getOriginal());
    }

    /**
     * Convert the entity instance to an array.
     *
     * @return array
     */
    public function toArray()
    {
        return array_diff_key($this->getAttributes(), array_flip($this->hidden));
    }
}
