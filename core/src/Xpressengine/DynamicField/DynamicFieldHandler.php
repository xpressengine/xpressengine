<?php

/**
 * Class DynamicFieldHandler
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mainpage    DynamicField
 * # Dynamic Field
 * 이 패키지는 database table의 column을 자유롭게 확장하여 사용하기 위한 것입니다.\n
 * XE3에서 table을 갖는 package나 plugin이 FieldType에서 지원하는
 * 형태의 column으로 table을 생성 하거나 수정합니다.\n
 * DynamicField는 이렇게 변경된 database table에
 * 데이터를 입/출력 할 수 있도록 도와주는 패키지 입니다.
 */

namespace Xpressengine\DynamicField;

use Illuminate\Support\Str;
use Illuminate\View\Factory as ViewFactory;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class DynamicFieldHandler
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DynamicFieldHandler
{
    public const string CONFIG_NAME = 'DynamicField';

    protected $register;

    protected $connection;

    protected $configHandler;

    protected $registerHandler;

    protected $viewFactory;

    protected $existsTableNames;

    public function __construct(
        VirtualConnectionInterface $connection,
        ConfigHandler $configHandler,
        RegisterHandler $registerHandler,
        ViewFactory $viewFactory,
        PluginRegister $pluginRegister,
    ) {
        $this->connection = $connection;
        $this->configHandler = $configHandler;
        $this->registerHandler = $registerHandler;
        $this->viewFactory = $viewFactory;
        $this->register = $pluginRegister;
        $this->existsTableNames = [];
    }

    public function addExistsTableName($name)
    {
        $this->existsTableNames[$this->connection->getName()][$name] = true;
    }

    public function hasExistsTableName($name)
    {
        return isset($this->existsTableNames[$this->connection->getName()][$name]);
    }

    public function getConfigHandler()
    {
        return $this->configHandler;
    }

    public function getRegisterHandler()
    {
        return $this->registerHandler;
    }

    public function getViewFactory()
    {
        return $this->viewFactory;
    }

    public function connection()
    {
        return $this->connection;
    }

    public function setConnection(VirtualConnectionInterface $connection)
    {
        $this->connection = $connection;
    }

    public function create(ConfigEntity $config, ?ColumnEntity $column = null)
    {
        $group = $config->get('group');
        $id = $config->get('id');

        if ($group == null || $id == null) {
            throw new Exceptions\InvalidConfigException([
                'group' => $group,
                'id' => $id,
            ]);
        }

        ConfigHandler::fieldId($id);

        if ($this->configHandler->get($group, $id) !== null) {
            throw new Exceptions\AlreadyExistException;
        }

        if ($column === null) {
            $column = $this->getDefaultJoinColumn();
        }
        $config->set('joinColumnName', $column->name);
        $config->set('migration', true);
        $type = $this->registerHandler->getType($this, $config->get('typeId'));
        $type->setConfig($config);

        if (! $type->checkExistTypeTables()) {
            $type->createTypeTable();
        }
        $this->configHandler->add($config);
    }

    public function put(ConfigEntity $config)
    {
        $this->configHandler->put($config);
    }

    public function drop(ConfigEntity $config)
    {
        $this->connection->transaction(function () use ($config) {
            $this->configHandler->remove($config);
            $type = $this->registerHandler->getType($this, $config->get('typeId'));
            $type->setConfig($config);
            $type->dropData();
        });
    }

    public function gets($group)
    {
        $returnArr = [];
        $configs = $this->configHandler->gets($group);

        foreach ($configs as $config) {
            $returnArr[$config->get('id')] = $this->getByConfig($config);
        }

        return $returnArr;
    }

    public function getDynamicAttributes($group)
    {
        $fieldTypes = $this->gets($group);
        $dynamicFieldsArrays = array_map(function (AbstractType $fieldType) {
            return array_keys($fieldType->getRules());
        }, $fieldTypes);

        return array_flatten($dynamicFieldsArrays);
    }

    public function get($group, $id)
    {
        $config = $this->configHandler->get($group, $id);

        if ($config == null) {
            return null;
        }

        return $this->getByConfig($config);
    }

    public function hasDynamicField($id)
    {
        return $this->register->get($id) !== null;
    }

    public function has($group, $id)
    {
        return $this->configHandler->get($group, $id) !== null;
    }

    public function getByConfig(ConfigEntity $config)
    {
        $type = $this->registerHandler->getType($this, $config->get('typeId'));
        $type->setConfig($config);
        $skin = $this->registerHandler->getSkin($this, $config->get('skinId'));
        $skin->setConfig($config);
        $type->setSkin($skin);

        return $type;
    }

    public function getType($group, $id)
    {
        $config = $this->configHandler->get($group, $id);

        if ($config == null) {
            return null;
        }

        $type = $this->registerHandler->getType($this, $config->get('typeId'));
        $type->setConfig($config);

        return $type;
    }

    public function getRules(ConfigEntity $config)
    {
        $type = $this->getByConfig($config);
        $rules = [];

        foreach ($type->getRules() as $columnName => $rule) {
            $id = snake_case($config->get('id'));

            if (Str::startsWith($columnName, $id.'_')) {
                $key = $columnName;
            } else {
                $key = snake_case($config->get('id')).'_'.$columnName;
            }
            $rules[$key] = $rule;
        }

        return $rules;
    }

    private function getDefaultJoinColumn()
    {
        $column = new ColumnEntity(ConfigHandler::DEFAULT_JOIN_COLUMN_NAME, ColumnDataType::STRING);
        $column->setParams([36]);

        return $column;
    }
}
