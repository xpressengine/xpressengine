<?php

/**
 * Interface VirtualConnectionInterface
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Database;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Schema\Builder;

/**
 * Interface VirtualConnectionInterface
 *
 * ConnectionInterface 를 따르며 DynamicField 처리를 위해 dynamic 메소드 추가
 *
 * @method Builder getSchemaBuilder()
 * @method void afterCommit(callable $callback)
 * @method void afterRollBack(callable $callback)
 * @method string getName()
 * @method string getTablePrefix()
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface VirtualConnectionInterface extends ConnectionInterface
{
    /**
     * @return DynamicQuery
     */
    public function table($table, $as = null);

    /**
     * Begin a fluent query against a database table.
     *
     * @param string $table table name
     * @param array $options use by proxy fire id
     * @param bool $proxy use proxy
     *
     * @return DynamicQuery
     */
    public function dynamic($table, array $options = [], $proxy = true);

    /**
     * return database table schema
     *
     * @param string $table table name
     *
     * @return array
     */
    public function getSchema($table);

    /**
     * set database table schema
     *
     * @param string $table table name
     * @param bool $force force
     *
     * @return bool
     */
    public function setSchemaCache($table, $force = false);

    /**
     * get ProxyManager.
     * DynamicQuery 에서 VirtualConnection 를 주입 받아 사용.
     *
     * @return ProxyManager
     */
    public function getProxyManager();
}
