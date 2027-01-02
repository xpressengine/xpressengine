<?php

/**
 * Class AbstractType
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\DynamicField;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\SchemaOperation;
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;

/**
 * Class AbstractType
 *
 * @category    DynamicField
 * @package     Xpressengine\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractType implements ComponentInterface
{
    use ComponentTrait;

    protected $handler;

    protected $name;

    protected $description;

    protected $columns = [];

    protected $rules = [];

    protected $settingsRules = [];

    protected $config;

    protected $skin;

    public function __construct(DynamicFieldHandler $handler)
    {
        $this->handler = $handler;
        $this->name = $this->name();
        $this->description = $this->description();
        $this->columns = $this->getColumns();
    }

    abstract public function name();

    abstract public function description();

    abstract public function getColumns();

    public function getRules()
    {
        $required = $this->config->get('required') === true;
        $rules = [];
        $columnRules = array_map(function () {
            return '';
        }, $this->getColumns());

        foreach (array_merge($columnRules, $this->rules) as $name => $rule) {
            $key = $this->config->get('id').'_'.$name;

            if ($required == true) {
                $rules[$key] = ltrim($rule.'|required', '|');
            } else {
                $rules[$key] = 'nullable|'.$rule;
            }
        }

        return $rules;
    }

    abstract public function getSettingsRules();

    abstract public function getSettingsView(?ConfigEntity $config = null);

    public static function boot()
    {
    }

    public function setSkin(AbstractSkin $skin)
    {
        $this->skin = $skin;
    }

    public function getSkin()
    {
        return $this->skin;
    }

    public function setConfig(ConfigEntity $config)
    {
        $this->config = $config;
    }

    public function getConfig()
    {
        return $this->config;
    }

    public function getTableName()
    {
        return 'field_'.$this->getPureTableName();
    }

    public function getRevisionTableName()
    {
        return 'field_revision_'.$this->getPureTableName();
    }

    public function checkExistTypeTables()
    {
        return $this->checkExistTable($this->getTableName()) && $this->checkExistTable($this->getRevisionTableName());
    }

    public function createTypeTable()
    {
        SchemaOperation::run($this->handler->connection(), function ($schema) {
            foreach ([
                $this->getTableName(),
                $this->getRevisionTableName(),
            ] as $revision => $name) {
                if ($schema->hasTable($name)) {
                    continue;
                }

                SchemaOperation::create(
                    $schema,
                    $name,
                    function ($schema, $pending) use ($revision) {
                        $schema->create(
                            $pending,
                            fn (Blueprint $table) => $this->defineTypeTable(
                                $table,
                                (bool) $revision,
                            ),
                        );
                    },
                );
            }
        });
    }

    public function dropData()
    {
        $where = [
            [
                'field_id',
                $this->config->get('id', ''),
            ],
            [
                'group',
                $this->config->get('group', ''),
            ],
        ];
        $this->handler->connection()->table($this->getTableName())->where($where)->delete();
    }

    public function create(ColumnEntity $column)
    {
        if ($this->handler->getConfigHandler()->isTableMethodCreate($this->config)) {
            $this->createTable($column);
            $this->createRevisionTable($column);
        } else {
            $this->createField();
            $this->createFieldRevision();
        }
    }

    public function drop()
    {
        if ($this->handler->getConfigHandler()->isTableMethodCreate($this->config)) {
            $this->dropTable();
        } else {
            $this->dropField();
        }
    }

    public function insert(array $args)
    {
        $config = $this->config;

        if (isset($args[$config->get('joinColumnName')]) === false) {
            throw new Exceptions\RequiredJoinColumnException;
        }

        $insertValues = [];
        $insertValues['field_id'] = $config->get('id');
        $insertValues['target_id'] = $args[$config->get('joinColumnName')];
        $insertValues['group'] = $config->get('group');

        foreach ($this->getColumns() as $column) {
            $key = $config->get('id').'_'.$column->name;

            $value = $args[$key] ?? $column->get('default');

            if ($value !== null) {
                $insertValues[$column->name] = $value;
            }
        }
        $this->handler->getRegisterHandler()->fireEvent(sprintf(
            'dynamicField.%s.%s.before_insert',
            $config->get('group'),
            $config->get('id'),
        ));

        if (count($insertValues) > 1) {
            $this->handler->connection()->table($this->getTableName())->insert($insertValues);
        }
        $this->handler->getRegisterHandler()->fireEvent(sprintf(
            'dynamicField.%s.%s.after_insert',
            $config->get('group'),
            $config->get('id'),
        ));
    }

    public function getWhere($wheres, ConfigEntity $config)
    {
        $where = [];

        foreach ($wheres as $condition) {
            $columnSegments = explode('.', $condition['column']);

            if (count($columnSegments) === 1) {
                $column = $columnSegments[0];
            } else {
                $column = $columnSegments[1];
            }

            if ($column == 'id' && $condition['operator'] == '=') {
                $where['target_id'] = $condition['value'];
            }
        }

        if (($group = $config->get('group', null)) !== null) {
            $where['group'] = $group;
        }

        if (($fieldId = $config->get('id', null)) !== null) {
            $where['field_id'] = $fieldId;
        }

        return $where;
    }

    public function update(array $args, array $wheres)
    {
        $config = $this->config;
        $type = $this->handler->getRegisterHandler()->getType(
            $this->handler,
            $config->get('typeId'),
        );
        $where = $this->getWhere($wheres, $config);

        if (isset($where['target_id']) === false) {
            return null;
        }

        // Strict SQL validates the insert row even on conflict. Only submitted columns may replace existing values.
        $defaults = [];
        $updates = [];
        $missingRequired = false;

        foreach ($this->getColumns() as $column) {
            $key = $config->get('id').'_'.$column->name;

            if (array_key_exists($key, $args)) {
                $updates[$column->name] = $args[$key] ?? '';
            } elseif (($default = $column->get('default')) !== null) {
                $defaults[$column->name] = $default;
            } elseif (! $column->get('nullAble')) {
                $missingRequired = true;
            }
        }
        $this->handler->getRegisterHandler()->fireEvent(sprintf(
            'dynamicField.%s.%s.before_update',
            $config->get('group'),
            $config->get('id'),
        ));

        if ($updates !== []) {
            $table = $this->handler->connection()->table($type->getTableName());
            $needsInsert = true;

            if ($missingRequired) {
                // Custom fields may have mandatory columns with no safe initial value.
                $row = (clone $table)->where($where);
                $needsInsert = $row->update($updates) === 0 && ! $row->useWritePdo()->exists();
            }

            if ($needsInsert) {
                $table->upsert(
                    $where + $updates + $defaults,
                    ['group', 'field_id', 'target_id'],
                    array_keys($updates),
                );
            }
        }
        $this->handler->getRegisterHandler()->fireEvent(sprintf(
            'dynamicField.%s.%s.after_update',
            $config->get('group'),
            $config->get('id'),
        ));
    }

    public function delete(array $wheres)
    {
        $config = $this->config;
        $type = $this->handler->getRegisterHandler()->getType(
            $this->handler,
            $config->get('typeId'),
        );
        $where = $this->getWhere($wheres, $config);

        if (isset($where['target_id']) === false) {
            throw new Exceptions\RequiredDynamicFieldException;
        }

        $this->handler->getRegisterHandler()->fireEvent(sprintf(
            'dynamicField.%s.%s.before_delete',
            $config->get('group'),
            $config->get('id'),
        ));
        $this->handler->connection()->table($type->getTableName())->where($where)->delete();
        $this->handler->getRegisterHandler()->fireEvent(sprintf(
            'dynamicField.%s.%s.after_delete',
            $config->get('group'),
            $config->get('id'),
        ));
    }

    public function get(DynamicQuery $query)
    {
        if ($this->checkExistTypeTables() == false) {
            $this->createTypeTable();
        }
        $config = $this->config;

        if (
            $config->get('sortable') === false
            && $config->get('searchable') === false
            && ! (
                $config->get('group') === 'user'
                && $config->get('required') === true
            )
        ) {
            return $query;
        }

        return $this->join($query, $config);
    }

    public function first(DynamicQuery $query)
    {
        return $this->join($query, $this->config);
    }

    public function join(DynamicQuery $query, ?ConfigEntity $config = null)
    {
        if ($config === null) {
            $config = $this->config;
        }

        if ($config->get('use') === false) {
            return $query;
        }

        $fieldId = ConfigHandler::fieldId($config->get('id'));
        $baseTable = $query->from;
        $type = $this->handler->getRegisterHandler()->getType(
            $this->handler,
            $config->get('typeId'),
        );
        $createTableName = $type->getTableName();

        if ($query->hasDynamicTable($config->get('group').'_'.$config->get('id')) === true) {
            return $query;
        }

        $columns = [$baseTable.'.*'];

        foreach ($type->getColumns() as $column) {
            $columns[] = $fieldId.'.'.$column->name.' as '.$fieldId.'_'.$column->name;
        }
        $query->leftJoin(
            sprintf('%s as %s', $createTableName, $fieldId),
            function (JoinClause $join) use ($config, $baseTable) {
                $join->on(
                    sprintf(
                        '%s.%s',
                        $baseTable,
                        $config->get('joinColumnName'),
                    ),
                    '=',
                    sprintf(
                        '%s.target_id',
                        $config->get('id'),
                    ),
                )
                    ->where($config->get('id').'.field_id', $config->get('id'))
                    ->where($config->get('id').'.group', $config->get('group'));
            },
        )->addSelect($columns);
        $query->setDynamicTable($config->get('group').'_'.$config->get('id'));

        return $query;
    }

    public function wheres(DynamicQuery $query, array $params)
    {
        $config = $this->config;

        foreach ($this->getColumns() as $column) {
            $key = $config->get('id').'_'.$column->name;

            if (isset($params[$key]) && $params[$key] != '') {
                $value = $params[$key];
                $operator = '=';

                if (is_array($params[$key])) {
                    list($value, $operator) = $params[$key];
                }
                $columnName = $config->get('id').'.'.$column->name;
                $query = $query->where($columnName, $operator, $value);
            }
        }

        return $query;
    }

    public function orders(DynamicQuery $query, array $params)
    {
        $config = $this->config;

        foreach ($this->getColumns() as $column) {
            $key = $config->get('id').'_'.$column->name;

            if (isset($params[$key])) {
                $query = $query->orderBy($key, $params[$key]);
            }
        }

        return $query;
    }

    public function insertRevision(array $args)
    {
        if (isset($args['id']) === false) {
            throw new Exceptions\RequiredDynamicFieldException;
        }

        $insertValues = [];
        $insertValues['target_id'] = $args['id'];
        $insertValues['group'] = $this->config->get('group');
        $insertValues['field_id'] = $this->config->get('id');
        $insertValues['revision_id'] = $args['revision_id'];
        $insertValues['revision_no'] = $args['revision_no'];

        foreach ($this->getColumns() as $column) {
            $key = $this->config->get('id').'_'.$column->name;

            if (isset($args[$key])) {
                $insertValues[$column->name] = $args[$key];
            }
        }
        $this->handler->connection()->table($this->getRevisionTableName())->insert($insertValues);
    }

    public function joinRevision(DynamicQuery $query)
    {
        $config = $this->config;
        $tableName = $query->from;
        $table = $this->getRevisionTableName();

        if ($query->hasDynamicTable($config->get('group').'_'.$config->get('id')) == true) {
            return $query;
        }

        $query->leftJoin(
            $table,
            function (JoinClause $join) use ($tableName, $table, $config) {
                $join->on(
                    sprintf(
                        '%s.%s',
                        $tableName,
                        $config->get('joinColumnName'),
                    ),
                    '=',
                    sprintf(
                        '%s.target_id',
                        $table,
                    ),
                )
                    ->on(sprintf(
                        '%s.revision_id',
                        $tableName,
                    ), '=', sprintf(
                        '%s.revision_id',
                        $table,
                    ))
                    ->on(sprintf('%s.group', $table), '=', $config->get('group'));
            },
        );
        $query->setDynamicTable($config->get('group').'_'.$config->get('id'));

        return $query;
    }

    public static function getSettingsURI()
    {
        return null;
    }

    public function isEnabled()
    {
        return $this->getConfig()->get('use') === true;
    }

    protected function createTable(ColumnEntity $column)
    {
        $self = $this;
        $this->handler->connection()->getSchemaBuilder()->create(
            $this->handler->getConfigHandler()->getTableName($this->config),
            function (Blueprint $table) use ($column, $self) {
                $column->add($table, 'dynamic_field_target');

                foreach ($self->getColumns() as $addColumn) {
                    $addColumn->add($table, $self->config->get('id'));
                }
                $table->primary([$column->name], 'primaryKey');
            },
        );
    }

    protected function createRevisionTable(ColumnEntity $column)
    {
        if ($this->config->get('revision') === true) {
            $self = $this;
            $this->handler->connection()->getSchemaBuilder()->create(
                $this->handler->getConfigHandler()->getRevisionTableName($this->config),
                function (Blueprint $table) use ($column, $self) {
                    $table->string('revision_id', 255);
                    $table->integer('revision_no')->default(0);
                    $column->add($table);

                    foreach ($self->getColumns() as $addColumn) {
                        $addColumn->add($table, $self->config->get('id'));
                    }
                    $table->primary(['revision_id'], 'primaryKey');
                    $table->index($column->name, $column->name);
                },
            );
        }
    }

    protected function createField()
    {
        $self = $this;
        $schema = $this->handler->connection()->getSchemaBuilder();
        $tableName = $this->handler->getConfigHandler()->getTableName($this->config);

        if ($schema->hasTable($tableName) === false) {
            throw new Exceptions\NotExistRevisionTableException;
        }

        foreach ($self->getColumns() as $column) {
            if ($schema->hasColumn($tableName, $column->name) === true) {
                throw new Exceptions\AlreadyExistColumnException;
            }
        }
        $this->handler->connection()->getSchemaBuilder()->table(
            $tableName,
            function (Blueprint $table) use ($self) {
                foreach ($self->getColumns() as $column) {
                    $column->add($table, $self->config->get('id'));
                }
            },
        );
    }

    protected function createFieldRevision()
    {
        if ($this->config->get('revision') == true) {
            $self = $this;
            $schema = $this->handler->connection()->getSchemaBuilder();
            $tableName = $this->handler->getConfigHandler()->getRevisionTableName($this->config);

            if ($schema->hasTable($tableName) === false) {
                throw new Exceptions\NotExistRevisionTableException;
            }

            foreach ($self->getColumns() as $column) {
                if ($schema->hasColumn($tableName, $column->name) === true) {
                    throw new Exceptions\AlreadyExistColumnException;
                }
            }
            $this->handler->connection()->getSchemaBuilder()->table(
                $tableName,
                function (Blueprint $table) use ($self) {
                    foreach ($self->getColumns() as $column) {
                        $column->add($table, $self->config->get('id'));
                    }
                },
            );
        }
    }

    protected function dropTable()
    {
        $schema = $this->handler->connection()->getSchemaBuilder();
        $tableName = $this->handler->getConfigHandler()->getTableName($this->config);

        if ($schema->hasTable($tableName) === false) {
            throw new Exceptions\NotExistTableException;
        }

        $schema->drop($tableName);
        $tableName = $this->handler->getConfigHandler()->getRevisionTableName($this->config);

        if ($this->config->get('revision') == true) {
            if ($schema->hasTable($tableName) === false) {
                throw new Exceptions\NotExistRevisionTableException;
            }

            $schema->drop($tableName);
        }
    }

    protected function dropField()
    {
        $self = $this;
        $schema = $this->handler->connection()->getSchemaBuilder();
        $tableName = $this->handler->getConfigHandler()->getTableName($this->config);

        if ($schema->hasTable($tableName) === false) {
            throw new Exceptions\NotExistRevisionTableException;
        }

        foreach ($this->getColumns() as $column) {
            if ($schema->hasColumn($tableName, $column->name) === true) {
                throw new Exceptions\AlreadyExistColumnException;
            }
        }
        $this->handler->connection()->getSchemaBuilder()->table(
            $tableName,
            function (Blueprint $table) use ($self) {
                foreach ($self->getColumns() as $column) {
                    $column->drop($table, $self->config->get('id'));
                }
            },
        );

        if ($this->config->get('revision') == true) {
            $tableName = $this->handler->getConfigHandler()->getRevisionTableName($this->config);

            if ($schema->hasTable($tableName) === false) {
                throw new Exceptions\NotExistRevisionTableException;
            }

            foreach ($self->getColumns() as $column) {
                if ($schema->hasColumn($tableName, $column->name) === true) {
                    throw new Exceptions\AlreadyExistColumnException;
                }
            }
            $this->handler->connection()->getSchemaBuilder()->table(
                $tableName,
                function (Blueprint $table) use ($self) {
                    foreach ($self->getColumns() as $column) {
                        $column->drop($table);
                    }
                },
            );
        }
    }

    private function getPureTableName()
    {
        $tableName = $this->getId() ?? '';
        $tableName = str_replace(RegisterHandler::FIELD_TYPE.'/', '', $tableName);
        $tableName = snake_case($tableName);
        $tableName = str_replace('@_', '@', $tableName);

        $tableName = str_replace('@', '_', $tableName);

        return $tableName;
    }

    private function checkExistTable($tableName)
    {
        if ($this->handler->hasExistsTableName($tableName)) {
            return true;
        }

        $isExists = $this->handler->connection()->getSchemaBuilder()->hasTable($tableName);

        if ($isExists) {
            $this->handler->addExistsTableName($tableName);
        }

        return $isExists;
    }

    private function defineTypeTable(Blueprint $table, bool $revision): void
    {
        if ($revision) {
            $table->string('revision_id', 255);
            $table->integer('revision_no')->default(0);
        }
        $table->string('field_id', 36);
        $table->string('target_id', 36);
        $table->string('group');

        foreach ($this->getColumns() as $column) {
            $column->add($table, '');
        }

        if ($revision) {
            $table->primary([
                'revision_id',
                'field_id',
            ], 'primaryKey');
        }

        if ($revision) {
            $table->index(['field_id', 'target_id', 'group'], 'index');
        } else {
            $table->unique(['group', 'field_id', 'target_id'], $table->getTable().'_identity');
        }
    }
}
