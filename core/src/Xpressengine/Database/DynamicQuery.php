<?php

/**
 * DynamicQuery
 *
 * PHP version 7
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Database;

use Illuminate\Database\Query\Builder;
use LogicException;

/**
 * DynamicQuery
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class DynamicQuery extends Builder
{
    /**
     * @var VirtualConnectionInterface
     */
    public $connection;

    /**
     * @var string
     */
    protected $table;

    /**
     * ProxyManager 의 Proxy 에서 사용하기 위한 key
     * A table 에 쿼리후 B, C 테이블에 쿼리하기 위해서 특정 이름을 부여함.
     * A table 의 이름으로 처리하지 못하는 이유는
     * 게시판 처럼 instanceId 로 처리하는 경우가 있기 때문
     * DynamicField 의 config targetName attribute value
     *
     * @var string
     */
    protected $targetName;

    /**
     * ProxyManager 로 전달될 값
     * dynamic() 메소드를 이용할 경우 options 를 지정할 수 있음
     *
     * @var array
     */
    protected $options = [];

    /**
     * proxyManager 동작 여부 설정
     *
     * @var bool
     */
    protected $proxy = false;

    /**
     * dynamic query
     *
     * @var bool
     */
    protected $dynamic = false;

    /**
     * schema() 메소드를 통해 가져온 스키마 데이터
     *
     * @var array
     */
    protected $schemas = [];

    /**
     * dynamic query 사용하면서 join 된 테이블 정보
     *
     * @var array
     */
    protected $dynamicTables = [];

    /**
     * dynamic filter 처리 유무
     *
     * @param bool $use use dynamic flag
     * @return $this
     */
    public function useDynamic($use = true)
    {
        $this->dynamic = $use;

        return $this;
    }

    /**
     * 프록시 처리 유무 설정
     *
     * @param bool $use proxy use
     * @return $this
     */
    public function useProxy($use = true)
    {
        $this->proxy = $use;

        return $this;
    }

    /**
     * proxy 를 위한 options 설정
     *
     * @param array $options proxy option
     * @param bool $merge merge options or not
     * @return $this
     */
    public function setProxyOption(array $options, $merge = true)
    {
        if ($merge === true) {
            $this->options = array_merge($this->options, $options);
        } else {
            $this->options = $options;
        }

        return $this;
    }

    /**
     * set dynamic join table information
     *
     * @param string $table table name
     * @return $this
     */
    public function setDynamicTable($table)
    {
        if ($this->hasDynamicTable($table) === false) {
            $this->dynamicTables[] = $table;
        }

        return $this;
    }

    /**
     * has dynamic join table
     *
     * @param string $table table name
     * @return bool
     */
    public function hasDynamicTable($table)
    {
        return in_array($table, $this->dynamicTables);
    }

    /**
     * get dynamic join table
     *
     * @return array
     */
    public function getDynamicTables()
    {
        return $this->dynamicTables;
    }

    /**
     * get proxy manager
     *
     * @return ProxyManager|null
     */
    public function getProxyManager()
    {
        if ($this->dynamic === false) {
            return null;
        }

        $proxyManager = $this->connection->getProxyManager();
        $proxyManager->set($this->connection, $this->options);

        return $proxyManager;
    }

    /**
     * insert data
     *
     * @param array $args insert data
     * @return bool
     */
    public function insert(array $args)
    {
        if ($this->dynamic === false) {
            return parent::insert($args);
        }

        $insert = $this->filter($args, $this->schema());
        $result = count($insert) > 0 ? parent::insert($insert) : true;

        if ($this->proxy === true) {
            // autoincrement 가 primary key 일 경우 처리 할 것은?
            $this->getProxyManager()->insert($args);
        }

        return $result;
    }

    /**
     * insert data and get id
     *
     * @param array $args insert data
     * @param string $sequence sequence
     * @return int
     */
    public function insertGetId(array $args, $sequence = null)
    {
        if ($this->dynamic === false) {
            return parent::insertGetId($args, $sequence);
        }

        $insert = $this->filter($args, $this->schema());
        $result = count($insert) > 0 ? parent::insertGetId($args, $sequence) : 0;

        if ($this->proxy === true) {
            // autoincrement 가 primary key 일 경우 처리 할 것은?
            $this->getProxyManager()->insert($args);
        }

        return $result;
    }

    /**
     * update data
     *
     * @param array $args update data
     * @return int
     */
    public function update(array $args)
    {
        if ($this->dynamic === false) {
            return parent::update($args);
        }

        $update = $this->filter($args, $this->schema());
        $result = count($update) > 0 ? parent::update($update) : 0;

        if ($this->proxy === true) {
            $wheres = $this->wheres ?? [];
            $this->getProxyManager()->update($args, $wheres);
        }

        return $result;
    }

    /**
     * Delete a record from the database.
     *
     * @param mixed $id ID
     * @return int
     * @throws LogicException If the proxy cannot identify a single row in a joined delete.
     */
    public function delete($id = null)
    {
        if (! $this->dynamic || ! $this->proxy) {
            return parent::delete($id);
        }

        // Resolve the ID and any late-added joins before validating the delete.
        if ($this->joins || $this->beforeQueryCallbacks) {
            if ($id !== null) {
                $this->where($this->from.'.id', '=', $id);
                $id = null;
            }

            $this->applyBeforeQueryCallbacks();
        }

        $target = $this->joins ? $this->joinedDeleteTarget() : null;
        $result = parent::delete($id);

        if ($target === null || $result > 0) {
            $this->getProxyManager()->delete($target === null ? ($this->wheres ?? []) : [$target]);
        }

        return $result;
    }

    /**
     * A proxy cannot replay a join. Only forward the base row's ID, never a joined table's ID.
     */
    private function joinedDeleteTarget(): array
    {
        $target = null;

        foreach ($this->wheres as $where) {
            if (
                $where['boolean'] !== 'and' || $where['type'] !== 'Basic'
                || ! is_string($where['column']) || ! is_scalar($where['value'])
            ) {
                throw new LogicException('Joined proxy deletes require simple AND conditions and a single base table ID.');
            }

            if ($where['operator'] === '=' && ($where['column'] === 'id' || $where['column'] === $this->from.'.id')) {
                $target = $where;
            }
        }

        if ($target === null) {
            throw new LogicException('Joined proxy deletes require a single base table ID.');
        }

        // The proxy receives the base column, not a schema-qualified SQL identifier.
        $target['column'] = 'id';

        return $target;
    }

    /**
     * get list
     *
     * @param string $columns get columns list
     * @return array|static[]
     */
    public function count($columns = '*')
    {
        if ($this->dynamic === false) {
            return parent::count($columns);
        }

        if ($this->proxy === true) {
            $this->getProxyManager()->get($this);
        }

        return parent::count($columns);
    }

    /**
     * get list
     *
     * @param array $columns get columns list
     * @return array|static[]
     */
    public function get($columns = ['*'])
    {
        if ($this->dynamic === false) {
            return parent::get($columns);
        }

        if ($this->proxy === true) {
            $this->getProxyManager()->get($this);
        }

        return parent::get($columns);
    }

    /**
     * get first row
     *
     * @param array $columns get columns list
     * @return mixed|static
     */
    public function first($columns = ['*'])
    {
        if ($this->dynamic === false) {
            return parent::first($columns);
        }

        if ($this->proxy === true) {
            $this->getProxyManager()->first($this);
        }

        return parent::first($columns);
    }

    /**
     * Execute a query for a single record by ID.
     *
     * @param int $id ID
     * @param array $columns get columns
     * @return mixed|static
     */
    public function find($id, $columns = ['*'])
    {
        if ($this->dynamic === false) {
            return parent::find($id, $columns);
        }

        if ($this->proxy === true) {
            $this->getProxyManager()->first($this);
        }

        return parent::find($id, $columns);
    }

    /**
     * {@inheritdoc}
     */
    public function paginate(
        $perPage = 15,
        $columns = ['*'],
        $pageName = 'page',
        $page = null,
        $total = null,
    ) {
        if (! $this->dynamic || ! $this->proxy) {
            return parent::paginate($perPage, $columns, $pageName, $page, $total);
        }

        // 건수와 목록에 같은 조인을 쓰되 각 쿼리의 get()에서 다시 추가하지 않는다.
        $this->getProxyManager()->get($this);
        $this->proxy = false;

        try {
            return parent::paginate($perPage, $columns, $pageName, $page, $total);
        } finally {
            $this->proxy = true;
        }
    }

    /**
     * get table schema
     *
     * @return array
     */
    private function schema()
    {
        $schema = $this->connection->getSchema($this->from);

        return array_reduce($schema, function ($carry, $column) {
            $carry[] = $this->from.'.'.$column;

            return $carry;
        }, $schema);
    }

    /**
     * $args 로 넘어온 데이터와 $columns 를 비교해서 $args 값을 거른다.
     * 처리중인 $columns 와 같은 이름을 데이터만 리턴됨
     * 이 처리는 dynamic 을 통해 proxy 를 처리 할 경우에 대해서 동작됨
     *
     * @param array $args insert, update data
     * @param array $columns table columns
     * @return array
     */
    private function filter(array $args, array $columns)
    {
        $pure = [];

        foreach ($args as $column => $value) {
            // 컬럼 이름은 문자열만 가능.
            if (is_string($column) && in_array($column, $columns)) {
                $pure[$column] = $args[$column];
            }
        }

        return $pure;
    }
}
