<?php

/**
 * Class DatabaseTestCase
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Support;

use Carbon\Carbon;
use Closure;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnection;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Register\Container as XeRegister;

/**
 * Class DatabaseTestCase
 *
 * In-memory XE database for tests that do not boot an installed site.
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class DatabaseTestCase extends TestCase
{
    protected Connection $db;

    protected Application $app;

    /** @var list<Closure(): void> */
    private array $restoreState = [];

    protected function setUp(): void
    {
        parent::setUp();

        $container = Container::getInstance();
        $this->app = new Application();
        $this->app->instance('config', new Config());

        $capsule = new Capsule($this->app);

        $capsule->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $manager = $capsule->getDatabaseManager();
        $this->db = $manager->connection();
        $transactions = new DatabaseTransactionsManager();
        $dispatcher = new Dispatcher($this->app);

        $this->db->setTransactionManager($transactions);
        $this->db->setEventDispatcher($dispatcher);

        $this->app->instance('db.transactions', $transactions);
        $this->app->instance('events', $dispatcher);

        $xeDatabase = new DatabaseHandler($manager, ProxyManager::instance(new XeRegister()));

        $this->app->instance('db', $manager);
        $this->app->instance('db.schema', $this->db->getSchemaBuilder());
        $this->app->instance(DatabaseHandler::class, $xeDatabase);

        $modelResolver = Model::getConnectionResolver();
        $dynamicResolver = DynamicModel::getConnectionResolver();
        $morphMap = Relation::morphMap();
        $testNow = Carbon::getTestNow();

        $this->restoreState[] = static function () use (
            $container,
            $modelResolver,
            $dynamicResolver,
            $morphMap,
            $testNow
        ): void {
            $modelResolver === null
                ? Model::unsetConnectionResolver()
                : Model::setConnectionResolver($modelResolver);

            $dynamicResolver === null
                ? DynamicModel::unsetConnectionResolver()
                : DynamicModel::setConnectionResolver($dynamicResolver);

            Relation::morphMap(
                $morphMap,
                merge: false,
            );

            Carbon::setTestNow($testNow);
            Container::setInstance($container);
        };

        Model::setConnectionResolver($manager);
        DynamicModel::setConnectionResolver($xeDatabase);
        Relation::morphMap(
            [],
            merge: false,
        );

        Carbon::setTestNow();

        $this->restoreState[] = DatabaseTestFacadeState::isolate($this->app);
        $this->restoreState[] = DatabaseTestModelState::isolate($dispatcher);
        $this->restoreState[] = DatabaseTestCacheState::isolate();
    }

    protected function withoutDynamicFields(): void
    {
        $handler = $this->createStub(DynamicFieldHandler::class);
        $handler->method('getDynamicAttributes')->willReturn([]);
        $this->app->instance(DynamicFieldHandler::class, $handler);
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->db)) {
                $this->db->disconnect();
            }
        } finally {
            foreach (array_reverse($this->restoreState) as $restore) {
                $restore();
            }

            parent::tearDown();
        }
    }
}

// XE's public setters cannot restore an unset key generator or previous model boot state.

/**
 * Class DatabaseTestModelState
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class DatabaseTestModelState extends DynamicModel
{
    public static function isolate(Dispatcher $dispatcher): Closure
    {
        $previous = [
            static::$keyGenerator,
            static::$macros,
            static::$booted,
            static::$bootedCallbacks,
            static::$globalScopes,
            static::getEventDispatcher(),
        ];

        static::clearBootedModels();
        static::setKeyGen(new Keygen());
        static::setEventDispatcher($dispatcher);

        return static function () use ($previous): void {
            [
                static::$keyGenerator,
                static::$macros,
                static::$booted,
                static::$bootedCallbacks,
                static::$globalScopes,
                $dispatcher,
            ] = $previous;

            if ($dispatcher === null) {
                static::unsetEventDispatcher();
            } else {
                static::setEventDispatcher($dispatcher);
            }
        };
    }
}

/**
 * Class DatabaseTestCacheState
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class DatabaseTestCacheState extends VirtualConnection
{
    public static function isolate(): Closure
    {
        $previous = static::getCache();

        static::setCache(new Repository(new ArrayStore()));

        return static function () use ($previous): void {
            static::$cache = $previous;
        };
    }
}

/**
 * Class DatabaseTestFacadeState
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class DatabaseTestFacadeState extends Facade
{
    public static function isolate(Application $app): Closure
    {
        $previous = static::$resolvedInstance;
        $application = static::getFacadeApplication();

        static::clearResolvedInstances();
        static::setFacadeApplication($app);

        return static function () use ($previous, $application): void {
            static::setFacadeApplication($application);
            static::$resolvedInstance = $previous;
        };
    }
}
