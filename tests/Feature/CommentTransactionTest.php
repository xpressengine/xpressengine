<?php

/**
 * Class CommentTransactionTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Plugin\PluginHandler;

/**
 * Class CommentTransactionTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CommentTransactionTest extends TestCase
{
    private $db;

    private $plugin;

    public function testImplicitCommitCompletesOnlyOwnedCallbacks()
    {
        $commits = 0;

        $result = $this->db->transaction((function ($db) use (&$commits) {
            $db->afterCommit(function () use (&$commits) {
                ++$commits;
            });

            $db->getSchemaBuilder()->create('comment_target', function ($table) {
                $table->increments('id');
            });

            return 'created';
        })->bindTo($this->plugin));

        $this->assertSame('created', $result);
        $this->assertSame(1, $commits);
        $this->assertSame(0, $this->db->transactionLevel());

        $this->assertSame(2, $this->db->transaction((function ($db) {
            return $db->transaction(function ($inner) {
                return $inner->transactionLevel();
            });
        })->bindTo($this->plugin)));

        $this->assertSame(1, $commits);
    }

    public function testDdlRollbackPreservesCallbackException(): void
    {
        $error = new PDOException('There is no active transaction');

        try {
            $this->db->transaction((function ($db) use ($error) {
                $db->getSchemaBuilder()->create('comment_target', function ($table) {
                    $table->increments('id');
                });

                throw $error;
            })->bindTo($this->plugin));

            $this->fail('Callback failure was swallowed');
        } catch (PDOException $e) {
            $this->assertSame($error, $e);
        }

        $this->assertSame(0, $this->db->transactionLevel());
    }

    public function testMissingTransactionWithoutDdlFails()
    {
        $called = false;

        try {
            $this->db->transaction((function ($db) use (&$called) {
                $db->afterCommit(function () use (&$called) {
                    $called = true;
                });

                $db->getPdo()->rollBack();
            })->bindTo($this->plugin));

            $this->fail('An explicit rollback was mistaken for DDL');
        } catch (PDOException $e) {
            $this->assertSame('There is no active transaction', $e->getMessage());
        }

        $this->db->transaction(function ($db) {
            return $db->selectOne('select 1');
        });

        $this->assertFalse($called);
    }

    public function testRetryPropagatesSecondCallbackFailure(): void
    {
        $attempt = 0;
        $error = new PDOException('There is no active transaction');

        try {
            $this->db->transaction((function () use (&$attempt, $error) {
                if (++$attempt === 1) {
                    throw new PDOException('Deadlock found when trying to get lock');
                }

                throw $error;
            })->bindTo($this->plugin), 2);

            $this->fail('Retry failure was swallowed');
        } catch (PDOException $e) {
            $this->assertSame($error, $e);
        }

        $this->assertSame(2, $attempt);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $connection = DB::connection();

        if (! $connection instanceof MySqlConnection) {
            $this->markTestSkipped('Requires MySQL or MariaDB.');
        }

        $config = $connection->getConfig();
        unset($config['name']);
        $config['prefix'] = 'xe_test_'.bin2hex(random_bytes(6)).'_';
        config(['database.connections.comment_test' => $config]);
        $this->db = app(DatabaseHandler::class)->connection('comment_test');
        $this->plugin = app(PluginHandler::class)->getPlugin('comment')->getObject();
    }

    protected function tearDown(): void
    {
        if ($this->db) {
            $this->db->getSchemaBuilder()->dropIfExists('comment_target');
            DB::purge('comment_test');
        }

        parent::tearDown();
    }
}
