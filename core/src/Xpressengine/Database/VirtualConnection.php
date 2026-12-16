<?php
/**
 * VirtualConnection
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

use Closure;
use Illuminate\Contracts\Cache\Repository as CacheContract;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DetectsLostConnections;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\MySqlConnection;
use PDOException;
use ReflectionFunction;
use Throwable;
use Xpressengine\Plugins\Comment\Plugin as CommentPlugin;

/**
 * VirtualConnection
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class VirtualConnection implements VirtualConnectionInterface
{
    use DetectsLostConnections;

    /**
     * @var ConnectionInterface
     */
    protected $connection;

    /**
     * @var ProxyManager
     */
    protected $proxy;

    /**
     * Cache store instance
     *
     * @var CacheContract
     */
    protected static $cache;

    /**
     * The number of seconds to store cache items.
     *
     * @var int
     */
    protected $seconds = 3600;

    /**
     * The database table schemas
     *
     * @var array
     */
    private static $schemas = [];

    /**
     * Create instance
     *
     * @param ConnectionInterface $connection connection instance
     * @param ProxyManager        $proxy      proxy manager instance
     */
    public function __construct(ConnectionInterface $connection, ProxyManager $proxy)
    {
        $this->connection = $connection;
        $this->proxy = $proxy;
    }

    /**
     * get ProxyManager.
     * DynamicQuery 에서 VirtualConnection 를 주입 받아 사용.
     *
     * @return ProxyManager
     */
    public function getProxyManager()
    {
        return $this->proxy;
    }

    /**
     * Begin a fluent query against a database table.
     * ProxyManager 를 통한 처리를 하지 않음.
     *
     * @param string $table table name
     * @param string|null $as
     * @return DynamicQuery
     */
    public function table($table, $as = null)
    {
        return $this->query()->from($table, $as);
    }

    /**
     * DynamicField 를 이용해 처리.
     * ProxyManager 에 register 된 Proxy 들을 처리.
     *
     * @param string $table   table name
     * @param array  $options proxy options
     * @param bool   $proxy   use proxy
     * @return DynamicQuery
     */
    public function dynamic($table, array $options = [], $proxy = true)
    {
        if (empty($options['table'])) {
            $options['table'] = $table;
        }
        $query = $this->query();
        $query->setProxyOption($options);
        $query->useDynamic(true);
        $query->useProxy($proxy);
        return $query->from($table);
    }


    /**
     * Get a new query builder instance.
     *
     * @return DynamicQuery
     */
    public function query()
    {
        return new DynamicQuery($this, $this->connection->getQueryGrammar(), $this->connection->getPostProcessor());
    }

    /**
     * Get a new raw query expression.
     *
     * @param mixed $value value
     * @return \Illuminate\Database\Query\Expression
     */
    public function raw($value)
    {
        return $this->connection->raw($value);
    }

    /**
     * Run a select statement and return a single result.
     *
     * @param string $query    query
     * @param array  $bindings bindings
     * @param bool   $useReadPdo use read PDO
     * @return mixed
     */
    public function selectOne($query, $bindings = array(), $useReadPdo = true)
    {
        return $this->connection->selectOne($query, $bindings, $useReadPdo);
    }

    /**
     * {@inheritdoc}
     */
    public function scalar($query, $bindings = [], $useReadPdo = true)
    {
        return $this->connection->scalar($query, $bindings, $useReadPdo);
    }

    /**
     * Run a select statement against the database.
     *
     * @param string $query      query
     * @param array  $bindings   bindings
     * @param bool   $useReadPdo use read PDO
     * @return array
     */
    public function select($query, $bindings = array(), $useReadPdo = true)
    {
        return $this->connection->select($query, $bindings, $useReadPdo);
    }

    /**
     * Run a select statement against the database and returns a generator.
     *
     * @param string $query      query
     * @param array  $bindings   bindings
     * @param bool   $useReadPdo use read PDO
     * @return \Generator
     */
    public function cursor($query, $bindings = [], $useReadPdo = true)
    {
        return $this->connection->cursor($query, $bindings, $useReadPdo);
    }

    /**
     * Run an insert statement against the database.
     *
     * @param string $query    query
     * @param array  $bindings bindings
     * @return bool
     */
    public function insert($query, $bindings = array())
    {
        return $this->connection->insert($query, $bindings);
    }

    /**
     * Run an update statement against the database.
     *
     * @param string $query    query
     * @param array  $bindings bindings
     * @return int
     */
    public function update($query, $bindings = array())
    {
        return $this->connection->update($query, $bindings);
    }

    /**
     * Run a delete statement against the database.
     *
     * @param string $query    query
     * @param array  $bindings bindings
     * @return int
     */
    public function delete($query, $bindings = array())
    {
        return $this->connection->delete($query, $bindings);
    }

    /**
     * Execute an SQL statement and return the boolean result.
     *
     * @param string $query    query
     * @param array  $bindings bindings
     * @return bool
     */
    public function statement($query, $bindings = array())
    {
        return $this->connection->statement($query, $bindings);
    }

    /**
     * Run an SQL statement and get the number of rows affected.
     *
     * @param string $query    query
     * @param array  $bindings bindings
     * @return int
     */
    public function affectingStatement($query, $bindings = array())
    {
        return $this->connection->affectingStatement($query, $bindings);
    }

    /**
     * Run a raw, unprepared query against the PDO connection.
     *
     * @param string $query query
     * @return bool
     */
    public function unprepared($query)
    {
        return $this->connection->unprepared($query);
    }

    /**
     * Prepare the query bindings for execution.
     *
     * @param array $bindings bindings
     * @return array
     */
    public function prepareBindings(array $bindings)
    {
        return $this->connection->prepareBindings($bindings);
    }

    /**
     * Execute a Closure within a transaction.
     *
     * @param \Closure $callback callback
     * @param int      $attempts number of attempts
     * @return mixed
     *
     * @throws \Exception|\Throwable
     */
    public function transaction(Closure $callback, $attempts = 1)
    {
        $connection = $this->connection;

        // Temporary (#30): remove in #38 once the bundled comment plugin runs its DDL
        // outside install/uninstall transactions. DDL cannot be rolled back.
        if (
            PHP_VERSION_ID < 80000
            || ! $connection instanceof MySqlConnection
            || $connection->transactionLevel() !== 0
            || ! ((new ReflectionFunction($callback))->getClosureThis() instanceof CommentPlugin)
        ) {
            return $connection->transaction($callback, $attempts);
        }

        return $this->commentTransaction($connection, $callback, $attempts);
    }

    /**
     * Start a new database transaction.
     * DatabaseHandler 를 통해서 transaction 관리.
     *
     * @return void
     */
    public function beginTransaction()
    {
        $this->connection->beginTransaction();
    }

    /**
     * Commit the active database transaction.
     * DatabaseHandler 를 통해서 commit.
     *
     * @return void
     */
    public function commit()
    {
        $this->connection->commit();
    }

    /**
     * Rollback the active database transaction.
     *
     * @return void
     */
    public function rollBack()
    {
        $this->connection->rollBack();
    }

    /**
     * Get the number of active transactions.
     *
     * @return int
     */
    public function transactionLevel()
    {
        return $this->connection->transactionLevel();
    }

    /**
     * Execute the given callback in "dry run" mode.
     *
     * @param Closure $callback closure
     * @return array
     */
    public function pretend(Closure $callback)
    {
        return $this->connection->pretend($callback);
    }

    /**
     * Get the name of the connected database.
     *
     * @return string
     */
    public function getDatabaseName()
    {
        return $this->connection->getDatabaseName();
    }

    /**
     * return database table schema
     *
     * @param string $table table name
     * @return array
     */
    public function getSchema($table)
    {
        if (!isset(static::$schemas[$table])) {
            $cache = static::getCache();

            if ($cache->has($table) === false) {
                $this->setSchemaCache($table);
            }

            static::$schemas[$table] = $cache->get($table);
        }

        return static::$schemas[$table];
    }

    /**
     * set database table schema
     *
     * @param string $table table name
     * @param bool   $force force
     * @return bool
     */
    public function setSchemaCache($table, $force = false)
    {
        $cache = static::getCache();

        if ($force === true) {
            $cache->forget($table);
        }

        $schema = $this->connection->getSchemaBuilder()->getColumnListing($table);
        if (count($schema) === 0) {
            return false;
        }

        $cache->put($table, $schema, $this->seconds);
        return true;
    }

    /**
     * Set the cache store.
     *
     * @param CacheContract $cache cache instance
     * @return void
     */
    public static function setCache(CacheContract $cache)
    {
        static::$cache = $cache;
    }

    /**
     * Get the cache store.
     *
     * @return CacheContract|null
     */
    public static function getCache()
    {
        return static::$cache;
    }

    /**
     * Set the number of seconds to store cache items.
     *
     * @param int $seconds number of seconds
     * @return void
     */
    public function setCacheExpire($seconds)
    {
        $this->seconds = $seconds;
    }

    /**
     * 인터페이스에 정의되지 않은 기능을 수행 하기 위함.
     * Illuminate\Database\Connection 의 method 실행.
     *
     * @param string $method     method name
     * @param array  $parameters parameters
     * @return mixed
     */
    public function __call($method, $parameters)
    {
        return call_user_func_array([$this->connection, $method], $parameters);
    }

    private function commentTransaction(MySqlConnection $connection, Closure $callback, $attempts)
    {
        $result = null;
        $implicitCommit = false;
        $failure = null;

        try {
            return $connection->transaction(function ($db) use (
                $callback,
                &$result,
                &$implicitCommit,
                &$failure
            ) {
                $implicitCommit = false;
                $failure = null;
                $pdo = $db->getPdo();
                $schema = $db->getSchemaBuilder();
                $existed = $schema->hasTable('comment_target');

                try {
                    $result = $callback($db);

                    $implicitCommit = $db->transactionLevel() === 1
                        && $db->getRawPdo() === $pdo
                        && ! $pdo->inTransaction()
                        && $schema->hasTable('comment_target') !== $existed;
                } catch (Throwable $e) {
                    // A rollback after DDL would mask the original exception.
                    if (
                        $pdo->inTransaction()
                        || $db->transactionLevel() !== 1
                        || $db->getRawPdo() !== $pdo
                    ) {
                        throw $e;
                    }

                    $failure = $e;

                    return null;
                }

                return $result;
            }, $attempts);
        } catch (PDOException $e) {
            if (! $implicitCommit || $e->getMessage() !== 'There is no active transaction') {
                if ($connection->transactionLevel() === 0) {
                    app('db.transactions')->rollback($connection->getName(), 0);
                }

                throw $failure ?? $e;
            }

            // 최상위 트랜잭션은 이미 끝났으므로 1단계에서 0단계로 넘어갈 때의 콜백만 처리한다.
            app('db.transactions')->commit($connection->getName(), 1, 0);

            if ($events = $connection->getEventDispatcher()) {
                $events->dispatch(new TransactionCommitted($connection));
            }

            return $result;
        }
    }
}
