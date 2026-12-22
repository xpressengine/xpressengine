<?php

/**
 * InstanceManager
 *
 * PHP version 7
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 * @mainpage
 */

namespace Xpressengine\Document;

use Throwable;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\SchemaOperation;
use Xpressengine\Database\VirtualConnectionInterface as VirtualConnection;
use Xpressengine\Document\Exceptions\DivisionTableAlreadyExistsException;
use Xpressengine\Document\Models\Document;
use Xpressengine\Migrations\DocumentMigration;

/**
 * InstanceManager
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class InstanceManager
{
    /**
     * @var VirtualConnection
     */
    protected $connection;

    /**
     * @var ConfigHandler
     */
    protected $configHandler;

    /**
     * create instance
     *
     * @param VirtualConnection $connection database connection
     * @param ConfigHandler $configHandler config handler
     */
    public function __construct(VirtualConnection $connection, ConfigHandler $configHandler)
    {
        $this->connection = $connection;
        $this->configHandler = $configHandler;
    }

    /**
     * document instance 생성
     * ex) 게시판 생성
     * document instance 를 생성하면 instance id 로 config 를 생성하고
     * 설정에 따라 division table 을 생성한다.
     *
     * @param ConfigEntity $config config
     * @return void
     */
    public function add(ConfigEntity $config)
    {
        $division = $config->get('division') === true;

        if ($division) {
            $this->createDivisionTable($config);
        }

        try {
            $this->connection->transaction(fn () => $this->configHandler->add($config));
        } catch (Throwable $e) {
            if ($division) {
                $this->dropDivisionTable($config);
            }

            throw $e;
        }

        if ($division) {
            $this->registerDivisionRollback($config);
        }
    }

    /**
     * get division table name
     *
     * @param ConfigEntity $config document config entity
     * @return string
     */
    public function getDivisionTableName(ConfigEntity $config)
    {
        if ($config->get('division') === false) {
            return Document::TABLE_NAME;
        }

        $instanceId = $config->get('instanceId');

        if ($instanceId === null || $instanceId === '') {
            return Document::TABLE_NAME;
        }

        return sprintf('%s_%s', Document::TABLE_NAME, $instanceId);
    }

    /**
     * update instance config
     *
     * @param ConfigEntity $config config
     * @return void
     */
    public function put(ConfigEntity $config)
    {
        $this->configHandler->put($config);
    }

    /**
     * drop instance
     *
     * @param ConfigEntity $config 현재 설정 되어 있는 config
     * @return void
     */
    public function remove(ConfigEntity $config)
    {
        $this->connection->transaction(fn () => $this->configHandler->remove($config));

        if ($config->get('division') !== true) {
            return;
        }

        // 외부 트랜잭션이 참조한 테이블의 잠금이 풀린 뒤 삭제한다.
        $snapshot = clone $config;

        $drop = function () use ($snapshot) {
            try {
                $this->dropDivisionTable($snapshot);
            } catch (Throwable $e) {
                $this->configHandler->add($snapshot);

                throw $e;
            }
        };

        if ($this->connection->transactionLevel() > 0) {
            $this->connection->afterCommit($drop);
        } else {
            $drop();
        }
    }

    /**
     * create division table
     *
     * @param ConfigEntity $config document's instance config
     * @return void
     */
    protected function createDivisionTable(ConfigEntity $config)
    {
        $table = $this->getDivisionTableName($config);

        if (
            $table === Document::TABLE_NAME
            || $this->connection->getSchemaBuilder()->hasTable($table)
        ) {
            throw new DivisionTableAlreadyExistsException;
        }

        SchemaOperation::run($this->connection, static function ($schema) use ($table) {
            SchemaOperation::create($schema, $table, [
                new DocumentMigration,
                'createDivision',
            ]);
        });
    }

    /**
     * drop document instance
     *
     * @param ConfigEntity $config 현제 설정 되어 있는 config
     * @return void
     */
    protected function dropDivisionTable(ConfigEntity $config)
    {
        $table = $this->getDivisionTableName($config);

        if ($table !== Document::TABLE_NAME) {
            SchemaOperation::run($this->connection, static fn ($schema) => $schema->dropIfExists($table));
        }
    }

    private function registerDivisionRollback(ConfigEntity $config): void
    {
        $level = $this->connection->transactionLevel();

        if ($level === 0) {
            return;
        }

        // 저장점 커밋 후 상위 트랜잭션이 롤백되어도 한 번만 정리한다.
        $snapshot = clone $config;

        $cleanup = function () use (&$snapshot) {
            if ($snapshot !== null) {
                $this->dropDivisionTable($snapshot);
                $snapshot = null;
            }
        };

        $this->connection->afterRollBack($cleanup);

        if ($level <= 1) {
            return;
        }

        $name = $this->connection->getName();

        foreach (app('db.transactions')->getPendingTransactions() as $transaction) {
            if ($transaction->connection === $name && $transaction->level < $level) {
                $transaction->addCallbackForRollback($cleanup);
            }
        }
    }
}
