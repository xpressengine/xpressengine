<?php

/**
 * Class AbstractSkin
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
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;

/**
 * Class AbstractSkin
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractSkin implements ComponentInterface
{
    use ComponentTrait;

    protected $handler;

    protected $name;

    protected $config;

    protected $settingsRules;

    protected $path;

    protected $delimiter = '/';

    protected $glue = ' ';

    protected $mergeData = [];

    public function __construct(DynamicFieldHandler $handler)
    {
        $this->handler = $handler;
        $this->name = $this->name();
        $this->settingsRules = $this->getSettingsRules();
        $this->path = $this->getPath();
    }

    abstract public function name();

    abstract public function getPath();

    abstract public function getSettingsRules();

    public static function boot()
    {
    }

    public function setConfig(ConfigEntity $config)
    {
        $this->config = $config;
    }

    public function getViewPath($name, $path = null)
    {
        $name = $this->delimiter.ltrim($name, $this->delimiter);

        if ($path === null) {
            $path = $this->path;
        }

        return $path.$name;
    }

    public function addMergeData(array $data)
    {
        $this->mergeData = array_merge($data, $this->mergeData);
    }

    public function setMergeData(array $data)
    {
        $this->mergeData = $data;
    }

    public function create(array $args)
    {
        $viewFactory = $this->handler->getViewFactory();
        list($fieldValues, $key) = $this->filter($args);

        return $viewFactory->make($this->getViewPath('create'), [
            'args' => $args, 'config' => $this->config,
            'data' => array_merge($fieldValues, $this->mergeData), 'key' => $key,
        ])->render();
    }

    public function edit(array $args)
    {
        list($fieldValues, $key) = $this->filter($args);
        $viewFactory = $this->handler->getViewFactory();

        return $viewFactory->make($this->getViewPath('edit'), [
            'args' => $args, 'config' => $this->config,
            'data' => array_merge($fieldValues, $this->mergeData), 'key' => $key,
        ])->render();
    }

    public function show(array $args)
    {
        list($fieldValues, $key) = $this->filter($args);
        $viewFactory = $this->handler->getViewFactory();

        return $viewFactory->make($this->getViewPath('show'), [
            'args' => $args, 'config' => $this->config,
            'data' => array_merge($fieldValues, $this->mergeData), 'key' => $key,
        ])->render();
    }

    public function search(array $args)
    {
        if ($this->config->get('searchable') !== true) {
            return '';
        }

        list($fieldValues, $key) = $this->filter($args);
        $viewFactory = $this->handler->getViewFactory();

        return $viewFactory->make($this->getViewPath('search'), [
            'args' => $args, 'config' => $this->config,
            'data' => array_merge($fieldValues, $this->mergeData), 'key' => $key,
        ])->render();
    }

    public function output($id, array $args)
    {
        $data = [];

        foreach ($this->getType()->getColumns() as $columnName => $columns) {
            $dataName = snake_case($id.'_'.$columnName);

            if (isset($args[$dataName])) {
                $data[$dataName] = $args[$dataName];
            } else {
                $data[$dataName] = '';
            }
        }

        if (blank($data)) {
            return null;
        }

        $output = implode($this->glue, $data);

        if (blank($output)) {
            return null;
        }

        return $output;
    }

    public function settings(?ConfigEntity $config = null)
    {
        $viewFactory = $this->handler->getViewFactory();

        return $viewFactory->make($this->getViewPath('settings'), ['config' => $config])->render();
    }

    public function insert(array $args)
    {
    }

    public function update(array $args, array $wheres)
    {
    }

    public function delete(array $wheres)
    {
    }

    protected function getType()
    {
        return $this->handler->getRegisterHandler()->getType(
            $this->handler,
            $this->config->get('typeId'),
        );
    }

    protected function filter(array $args)
    {
        $data = [];
        $key = [];

        foreach ($this->getType()->getColumns() as $columnName => $columns) {
            $dataName = $this->config->get('id').'_'.$columnName;
            $key[$columnName] = $dataName;

            if (isset($args[$dataName])) {
                $data[$columnName] = $args[$dataName];
            } else {
                $data[$columnName] = '';
            }
        }

        return [
            $data,
            $key,
        ];
    }
}
