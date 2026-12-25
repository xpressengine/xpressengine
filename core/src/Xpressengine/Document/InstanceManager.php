<?php

/**
 * Class InstanceManager
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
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
 * Class InstanceManager
 *
 * @category    Document
 * @package     Xpressengine\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InstanceManager
{
    protected $connection;

    protected $configHandler;

    public function __construct(VirtualConnection $connection, ConfigHandler $configHandler)
    {
        $this->connection = $connection;
        $this->configHandler = $configHandler;
    }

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

    public function put(ConfigEntity $config)
    {
        $this->configHandler->put($config);
    }

    public function remove(ConfigEntity $config)
    {
        $this->connection->transaction(fn () => $this->configHandler->remove($config));

        if ($config->get('division') !== true) {
            return;
        }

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

    protected function createDivisionTable(ConfigEntity $config)
    {
        $table = $this->getDivisionTableName($config);

        if ($table === Document::TABLE_NAME || $this->connection->getSchemaBuilder()->hasTable($table)) {
            throw new DivisionTableAlreadyExistsException();
        }

        SchemaOperation::run(
            $this->connection,
            static function ($schema) use ($table) {
                SchemaOperation::create($schema, $table, [
                    new DocumentMigration(),
                    'createDivision',
                ]);
            }
        );
    }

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
