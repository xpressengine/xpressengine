<?php

/**
 * Class DatabaseProxy
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\DynamicField;

use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\ProxyInterface;
use Xpressengine\Database\VirtualConnectionInterface;

/**
 * Class DatabaseProxy
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DatabaseProxy implements ProxyInterface
{
    protected $handler;

    protected $options;

    protected $group;

    protected $revision = false;

    public function __construct(DynamicFieldHandler $handler)
    {
        $this->handler = $handler;
    }

    public function set(VirtualConnectionInterface $conn, array $options)
    {
        $this->handler->setConnection($conn);
        $this->options = $options;

        if (isset($this->options['table']) == false) {
            throw new Exceptions\InvalidOptionException();
        }

        $this->group = $this->options['table'];

        if (isset($this->options['id'])) {
            $this->group = $this->options['table'].'_'.$this->options['id'];
        }

        if (isset($this->options['group'])) {
            $this->group = $this->options['group'];
        }

        if (isset($this->options['revision'])) {
            $this->revision = $this->options['revision'];
        } else {
            $this->revision = false;
        }
    }

    public function insert(array $args)
    {
        foreach ($this->getConfigs() as $config) {
            if ($config->get('use') === true) {
                $type = $this->getType($config->get('typeId'));
                $type->setConfig($config);

                if ($this->revision == true) {
                    $type->insertRevision($args);
                } else {
                    $type->insert($args);
                }
            }
        }
    }

    public function update(array $args, array $wheres = [])
    {
        foreach ($this->getConfigs() as $config) {
            if ($config->get('use') === true) {
                $type = $this->getType($config->get('typeId'));
                $type->setConfig($config);
                $type->update($args, $wheres);
            }
        }
    }

    public function delete(?array $wheres = null)
    {
        foreach ($this->getConfigs() as $config) {
            $type = $this->getType($config->get('typeId'));
            $type->setConfig($config);
            $type->delete($wheres);
        }
    }

    public function get(DynamicQuery $query)
    {
        foreach ($this->getConfigs() as $config) {
            if ($this->isTableMethodCreate($config)) {
                $type = $this->getType($config->get('typeId'));
                $type->setConfig($config);

                if ($this->revision == true) {
                    $query = $type->joinRevision($query);
                } else {
                    $type->get($query);
                }
            }
        }

        return $query;
    }

    public function first(DynamicQuery $query)
    {
        foreach ($this->getConfigs() as $config) {
            if ($this->isTableMethodCreate($config)) {
                $type = $this->getType($config->get('typeId'));
                $type->setConfig($config);

                if ($this->revision == true) {
                    $query = $type->joinRevision($query);
                } else {
                    $query = $type->first($query);
                }
            }
        }

        return $query;
    }

    public function wheres(DynamicQuery $query, array $wheres)
    {
        foreach ($this->getConfigs() as $config) {
            $type = $this->getType($config->get('typeId'));
            $type->setConfig($config);
            $query = $type->wheres($query, $wheres);
        }

        return $query;
    }

    public function orders(DynamicQuery $query, array $orders)
    {
        foreach ($this->getConfigs() as $config) {
            $type = $this->getType($config->get('typeId'));
            $type->setConfig($config);
            $query = $type->orders($query, $orders);
        }

        return $query;
    }

    private function getConfigs()
    {
        return $this->handler->getConfigHandler()->gets($this->group);
    }

    private function isTableMethodCreate(ConfigEntity $config)
    {
        return $this->handler->getConfigHandler()->isTableMethodCreate($config);
    }

    private function getType($id)
    {
        return $this->handler->getRegisterHandler()->getType($this->handler, $id);
    }
}
