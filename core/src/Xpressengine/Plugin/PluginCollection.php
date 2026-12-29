<?php

/**
 * Class PluginCollection
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin;

use ArrayIterator;
use Countable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Support\Arr;
use IteratorAggregate;
use Xpressengine\Config\ConfigManager;

/**
 * Class PluginCollection
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginCollection implements Countable, Arrayable, IteratorAggregate, Jsonable
{
    /**
     * @var PluginEntity[]
     */
    protected $plugins;

    /**
     * @var array
     */
    protected $statusList;

    /**
     * @var ConfigManager
     */
    protected static $configManager;

    /**
     * Constructor
     *
     * @param array $plugins PluginEntity items
     */
    public function __construct(array $plugins)
    {
        $this->plugins = $plugins;

        $this->initialize();
    }

    public function initialize()
    {
        // set status of plugins
        foreach ($this->getStatusList() as $id => $info) {
            if (array_has($this->plugins, $id)) {
                $plugin = $this->get($id);
                $plugin->setStatus($info['status']);
                $plugin->setInstalledVersion($info['version']);
            }
        }
    }

    public static function setConfig($config)
    {
        static::$configManager = $config;
    }

    public function get($id)
    {
        return array_get($this->plugins, $id);
    }

    public function getList($ids = null)
    {
        if ($ids === null) {
            return $this->plugins;
        }

        return Arr::only($this->plugins, (array) $ids);
    }

    public function fetch(array $searchField)
    {
        $plugins = $this->plugins;

        $status = array_get($searchField, 'status');

        if ($status !== null) {
            $plugins = $this->fetchByStatus($status, $plugins);
        }

        $searchword = array_get($searchField, 'keyword');

        if ($searchword !== null) {
            $plugins = $this->fetchByKeyword($searchword, $plugins);
        }

        $component = array_get($searchField, 'component');

        if ($component !== null) {
            $plugins = $this->fetchByComponent($component, $plugins);
        }

        return $plugins;
    }

    public function fetchByStatus($status, $plugins = null)
    {
        // TODO: status validation

        $plugins = ($plugins === null) ? $this->plugins : $plugins;

        return array_filter(
            $plugins,
            function ($entity) use ($status) {

                /** @var PluginEntity $entity */
                return $entity->getStatus() === $status;
            },
        );
    }

    public function fetchByKeyword($searchWord, $plugins = null)
    {
        $plugins = $plugins === null ? $this->plugins : $plugins;

        $plugins = array_filter(
            $plugins,
            function ($entity) use ($searchWord) {

                /** @var PluginEntity $entity */
                $subject = implode(
                    ' ',
                    array_flatten(
                        [
                            $entity->getId(),
                            $entity->getTitle(),
                            $entity->getDescription(),
                            $entity->getKeywords(),
                            $entity->getAuthors(),
                        ],
                    ),
                );

                if (false !== stripos(strip_tags($subject), $searchWord)) {
                    return true;
                }

                return false;
            },
        );

        return $plugins;
    }

    public function fetchByComponent($component, $plugins = null)
    {
        $plugins = $plugins === null ? $this->plugins : $plugins;

        // TODO: validate $component

        $plugins = array_filter(
            $plugins,
            function ($entity) use ($component) {

                /** @var PluginEntity $entity */
                $componentList = $entity->getComponentList($component);

                return filled($componentList);
            },
        );

        return $plugins;
    }

    public function fetchByInstallType($installType = 'fetched', $plugins = null)
    {
        $plugins = $plugins === null ? $this->plugins : $plugins;

        $plugins = array_filter(
            $plugins,
            function ($entity) use ($installType) {
                /** @var PluginEntity $entity */
                return $entity->isSelfInstalled() === ($installType === 'self-installed');
            },
        );

        return $plugins;
    }

    public function has($id)
    {
        return isset($this->plugins[$id]);
    }

    /**
     * Convert the object to its JSON representation.
     *
     * @param int $options json_encode option
     *
     * @return string
     */
    public function toJson($options = 0)
    {
        return json_encode($this->toArray(), $options);
    }

    public function count(): int
    {
        return count($this->plugins);
    }

    /**
     * Retrieve an external iterator
     *
     * @return ArrayIterator An instance of an object implementing Iterator Traversable
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->plugins);
    }

    /**
     * Get the instance as an array.
     *
     * @return array
     */
    public function toArray()
    {
        return array_map(
            function ($value) {
                /** @var PluginEntity $value */
                return $value->toArray();
            },
            $this->plugins,
        );
    }

    protected function getStatusList()
    {
        if (! $this->statusList) {
            $this->statusList = static::$configManager->getVal('plugin.list', []);
        }

        return $this->statusList;
    }
}
