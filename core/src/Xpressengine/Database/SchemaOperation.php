<?php

/**
 * Class SchemaOperation
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Database;

use Closure;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Builder;
use PDO;
use Throwable;

/**
 * Class SchemaOperation
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SchemaOperation
{
    /**
     * MySQL DDL이 호출자의 트랜잭션을 커밋하지 않도록 별도 쓰기 연결을 사용한다.
     */
    public static function run(VirtualConnectionInterface $connection, Closure $operation): void
    {
        $schema = $connection->getSchemaBuilder();

        if (
            ! $connection->transactionLevel()
            || ! $schema->getConnection() instanceof MySqlConnection
        ) {
            $operation($schema);

            return;
        }

        $writer = $schema->getConnection();
        $config = $writer->getConfig();
        $config['prefix'] = $writer->getTablePrefix();
        $config['database'] = $writer->getDatabaseName();
        $config['options'][PDO::ATTR_PERSISTENT] = false;
        $ddl = app('db.factory')->make($config);

        try {
            $operation($ddl->getSchemaBuilder());
        } finally {
            $ddl->disconnect();
        }
    }

    /**
     * 인덱스 생성까지 끝난 테이블만 공개한다. 동시 생성에 실패해도 다른 테이블은 지우지 않는다.
     */
    public static function create(Builder $schema, string $table, callable $create): void
    {
        $pending = 'pending_'.bin2hex(random_bytes(10));

        try {
            $create($schema, $pending);
            $schema->rename($pending, $table);
        } catch (Throwable $e) {
            $schema->dropIfExists($pending);

            throw $e;
        }
    }
}
