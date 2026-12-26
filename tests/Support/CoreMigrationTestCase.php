<?php

/**
 * Class CoreMigrationTestCase
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Support;

use App\Facades\XeSite;
use Dotenv\Dotenv;
use Illuminate\Config\Repository as Configuration;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Mockery;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Register\Container as Registry;
use Xpressengine\Site\SiteHandler;

/**
 * Class CoreMigrationTestCase
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class CoreMigrationTestCase extends TestCase
{
    private const array TABLES = [
        'media_library_folder_closure',
        'media_library_files',
        'media_library_folders',
        'widgetbox_history',
        'widgetbox',
        'user_term_agrees',
        'user_login_log',
        'user_terms',
        'user_register_token',
        'user_password_resets',
        'user_pending_email',
        'user_email',
        'user_account',
        'user_group_user',
        'user_group',
        'user',
        'category_closure',
        'category_item',
        'category',
        'files_image',
        'files_video',
        'files_audio',
        'fileables',
        'files',
        'documents_revision',
        'documents',
        'counter_log',
        'menu_closure',
        'menu_item',
        'menu',
        'admin_log',
        'site',
        'permissions',
        'config',
    ];

    protected Application $app;

    private Capsule $capsule;

    private DatabaseHandler $database;

    protected $connection;

    protected string $siteKey = 'default';

    private bool $externalDatabase = false;

    private ?Process $localServer = null;

    private ?string $localDirectory = null;

    public static function engines(): array
    {
        return [
            'sqlite' => [
                'sqlite',
            ],
            'disposable mysql or mariadb' => [
                'mysql',
            ],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->app = new Application;

        $this->app->instance('config', new Configuration([
            'app' => [
                'url' => 'https://example.test',
            ],
        ]));

        $this->app->instance('db.transactions', new DatabaseTransactionsManager);

        $this->capsule = new Capsule($this->app);

        $this->capsule->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $manager = $this->capsule->getDatabaseManager();
        $this->database = new DatabaseHandler(
            $manager,
            ProxyManager::instance(new Registry),
        );

        $this->connection = $this->database->connection();

        $this->app->instance('db', $manager);
        $this->app->instance(DatabaseHandler::class, $this->database);
        $this->app->bind(
            'db.schema',
            static fn ($app) => $app['db']->connection()->getSchemaBuilder(),
        );

        $events = new Dispatcher($this->app);
        $this->app->instance('events', $events);

        Model::setConnectionResolver($manager);
        DynamicModel::setConnectionResolver($this->database);
        Model::setEventDispatcher($events);

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        foreach (
            [
                'DB' => DB::class,
                'Schema' => Schema::class,
                'Config' => Config::class,
                'XeSite' => XeSite::class,
            ] as $alias => $class
        ) {
            if (! class_exists($alias, false)) {
                class_alias($class, $alias);
            }
        }

        $site = Mockery::mock(SiteHandler::class);
        $site->shouldReceive('getCurrentSiteKey')
            ->andReturnUsing(fn () => $this->siteKey);
        $this->app->instance(SiteHandler::class, $site);

        DynamicModel::setKeyGen(new Keygen);
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->connection)) {
                while ($this->connection->transactionLevel() > 0) {
                    $this->connection->rollBack();
                }

                if ($this->externalDatabase) {
                    foreach (self::TABLES as $table) {
                        $this->connection->getSchemaBuilder()
                            ->dropIfExists($table);
                    }
                }

                $this->capsule->getDatabaseManager()->disconnect();
            }
        } finally {
            $this->localServer?->stop();

            if ($this->localDirectory !== null) {
                (new Filesystem)->deleteDirectory($this->localDirectory);
            }

            Facade::clearResolvedInstances();
            Facade::setFacadeApplication(null);
            ProxyManager::destruct();

            Mockery::close();

            parent::tearDown();
        }
    }

    protected function column(string $table, string $name): array
    {
        foreach (Schema::getColumns($table) as $column) {
            if ($column['name'] === $name) {
                return $column;
            }
        }

        $this->fail('Missing column '.$table.'.'.$name);
    }

    protected function rows(array $tables): array
    {
        $rows = [];

        foreach ($tables as $table) {
            $rows[$table] = DB::table($table)
                ->get()
                ->map(static fn ($row) => (array) $row)
                ->all();

            usort(
                $rows[$table],
                static fn ($a, $b) => strcmp(json_encode($a), json_encode($b)),
            );
        }

        return $rows;
    }

    protected function useEngine(string $engine): void
    {
        if ($engine === 'sqlite') {
            return;
        }

        $manifest = getenv('XE_LOCAL_INTEGRATION_CONFIG');

        $connection = $manifest
            ? $this->manifestConnection($manifest)
            : $this->localMariaDbConnection();

        $this->capsule->addConnection($connection + [
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'strict' => true,
            'prefix' => 'xm'.bin2hex(random_bytes(6)).'_',
        ], 'owned_migrations');

        $this->capsule->getDatabaseManager()
            ->setDefaultConnection('owned_migrations');

        $this->connection = $this->database->connection();
        Facade::clearResolvedInstance('db.schema');
        $this->externalDatabase = (bool) $manifest;
    }

    /**
     * @return array<string, string|int>
     */
    private function manifestConnection(string $manifest): array
    {
        $settings = json_decode(
            file_get_contents($manifest),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $site = realpath($settings['site']);
        $work = realpath(dirname($manifest));

        if (
            ! $site
            || ! $work
            || ! str_starts_with($site, $work.DIRECTORY_SEPARATOR)
            || ! is_file($site.'/.xe-local-validation')
        ) {
            throw new RuntimeException('Refusing a non-disposable migration database.');
        }

        $env = Dotenv::parse(file_get_contents($site.'/.env'));

        if (
            ! in_array($env['DB_CONNECTION'] ?? '', ['mysql', 'mariadb'], true)
            || ! in_array($env['DB_HOST'] ?? '', ['127.0.0.1', '::1'], true)
            || empty($env['DB_DATABASE'])
        ) {
            throw new RuntimeException(
                'Disposable migrations require an explicit loopback MySQL/MariaDB connection.',
            );
        }

        return [
            'driver' => $env['DB_CONNECTION'],
            'host' => $env['DB_HOST'],
            'port' => $env['DB_PORT'] ?? 3_306,
            'database' => $env['DB_DATABASE'],
            'username' => $env['DB_USERNAME'] ?? '',
            'password' => $env['DB_PASSWORD'] ?? '',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function localMariaDbConnection(): array
    {
        $finder = new ExecutableFinder;
        $install = $finder->find('mariadb-install-db');
        $server = $finder->find('mariadbd');

        if (! $install || ! $server || ! extension_loaded('pdo_mysql') || ! extension_loaded('posix')) {
            $this->markTestSkipped(
                'Provide XE_LOCAL_INTEGRATION_CONFIG or install MariaDB, pdo_mysql and posix.',
            );
        }

        $user = posix_getpwuid(posix_geteuid())['name'];
        $directory = sys_get_temp_dir().'/xe-db-'.bin2hex(random_bytes(8));

        if (! mkdir($directory, 0700)) {
            throw new RuntimeException('Cannot create a private MariaDB directory.');
        }

        $this->localDirectory = $directory;
        $socket = $directory.'/db.sock';

        (new Process([
            $install,
            '--no-defaults',
            '--datadir='.$directory,
            '--auth-root-authentication-method=socket',
            '--auth-root-socket-user='.$user,
            '--skip-test-db',
        ]))->mustRun();

        $this->localServer = new Process([
            $server,
            '--no-defaults',
            '--datadir='.$directory,
            '--skip-networking',
            '--socket='.$socket,
            '--pid-file='.$directory.'/db.pid',
        ]);

        $this->localServer->start();

        if (! $this->localServer->waitUntil(
            static fn (string $type, string $output): bool => str_contains($output, 'ready for connections'),
        )) {
            throw new RuntimeException($this->localServer->getErrorOutput());
        }

        $pdo = new PDO('mysql:unix_socket='.$socket, $user);
        $pdo->exec('CREATE DATABASE migrations');

        return [
            'driver' => 'mysql',
            'unix_socket' => $socket,
            'database' => 'migrations',
            'username' => $user,
        ];
    }
}
