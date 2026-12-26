<?php

/**
 * Class OperationalCommandTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\Console;

use App\Console\Commands\Cache\ClearCacheCommand;
use App\Console\Commands\Database\CacheSchemaCommand;
use App\Console\Commands\Database\ConvertCharsetCommand;
use App\Console\Commands\Operation\ShouldOperationCommand;
use App\Console\Commands\Plugin\PluginComposerSync;
use App\Console\Commands\Storage\OptimizeStorageCommand;
use App\Facades\XeDB;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;
use Mockery;
use Mockery\MockInterface;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Doctor\Diagnostics\Doctor;
use Xpressengine\Foundation\Application;
use Xpressengine\Foundation\Operator;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginScanner;
use Xpressengine\Storage\Storage;

/**
 * Class OperationalCommandTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class OperationalCommandTest extends TestCase
{
    private string $root;

    private Filesystem $files;

    #[DataProvider('operationalCommands')]
    public function test_failed_db_preflight_prevents_changes(
        string $name,
        string $operation,
    ): void {
        $this->setDatabaseHealth(false);
        $cache = $this->app['cache']->store('array');
        $cache->put('operational-sentinel', 'preserved', 60);

        $events = [];
        $this->app['events']->listen('cache:clearing', function () use (&$events): void {
            $events[] = 'clearing';
        });

        $composerPath = $this->root.'/composer.json';
        $this->files->put($composerPath, '{"require":{"fixture/existing":"1.0.0"}}');

        $originalComposer = $this->files->get($composerPath);

        $arguments = [];

        switch ($name) {
            case 'cache':
                $command = new ClearCacheCommand(
                    $this->app['cache'],
                    $this->files,
                    Mockery::mock(InterceptionHandler::class),
                );

                $arguments = [
                    'store' => 'array',
                    '--except-proxy' => true,
                ];

                break;
            case 'schema':
                $database = Mockery::mock(DatabaseHandler::class);
                $database->shouldNotReceive('connection');
                $database->shouldNotReceive('getDefaultConnection');
                $command = new CacheSchemaCommand($database);
                $arguments = ['--tables' => 'articles'];

                break;
            case 'charset':
                XeDB::shouldReceive('unprepared')->never();
                XeDB::shouldReceive('select')->never();

                $command = new ConvertCharsetCommand(
                    XeDB::getFacadeRoot(),
                    $this->app['config'],
                );

                break;
            case 'storage':
                $storage = Mockery::mock(Storage::class);
                $storage->shouldNotReceive('whereUnusedOriginal');
                $storage->shouldNotReceive('delete');
                $command = new OptimizeStorageCommand($storage);

                break;
            case 'composer':
                // Invalid metadata must not be processed before the database preflight passes.
                $this->bindComposerWriter($composerPath, '{"name":"fixture/current"}');

                $command = new PluginComposerSync;

                break;
            default:
                self::fail("Unknown operational command: {$name}");
        }

        $tester = $this->tester($command);

        $this->assertSame(Command::FAILURE, $tester->execute($arguments));
        $this->assertStringContainsString(
            'installed database is offline',
            $tester->getDisplay(),
        );
        $this->assertStringContainsString(
            $operation.' preflight failed.',
            $tester->getDisplay(),
        );
        $this->assertSame('preserved', $cache->get('operational-sentinel'));
        $this->assertSame([], $events);
        $this->assertSame($originalComposer, $this->files->get($composerPath));
    }

    public static function operationalCommands(): array
    {
        return [
            [
                'cache',
                'Cache clear',
            ],
            [
                'schema',
                'Database schema cache',
            ],
            [
                'charset',
                'Database charset conversion',
            ],
            [
                'storage',
                'Storage optimize',
            ],
            [
                'composer',
                'Plugin composer sync',
            ],
        ];
    }

    #[DataProvider('quotedIdentifiers')]
    public function test_charset_sql_quotes_names_and_binds_database(
        string $database,
        string $table,
    ): void {
        $this->setDatabaseHealth(true);

        $connection = config('database.default');

        config(["database.connections.{$connection}.database" => $database]);

        $quote = static fn (string $name): string => '`'.str_replace('`', '``', $name).'`';

        XeDB::shouldReceive('unprepared')
            ->once()
            ->with(
                'ALTER SCHEMA '.$quote($database).' DEFAULT CHARACTER SET utf8mb4 DEFAULT COLLATE utf8mb4_unicode_ci;',
            )
            ->ordered()
            ->andReturn(true);

        XeDB::shouldReceive('select')
            ->once()
            ->with(
                'SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema = ?',
                [$database],
            )
            ->ordered()
            ->andReturn([(object) ['TABLE_NAME' => $table]]);

        XeDB::shouldReceive('unprepared')
            ->once()
            ->with(
                'ALTER TABLE '.$quote($table).' CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',
            )
            ->ordered()
            ->andReturn(true);

        $this->assertSame(
            Command::SUCCESS,
            $this->tester(new ConvertCharsetCommand(
                XeDB::getFacadeRoot(),
                $this->app['config'],
            ))->execute([]),
        );
    }

    public static function quotedIdentifiers(): array
    {
        return [
            [
                'xe-site',
                'xe-articles',
            ],
            [
                "xe`site'",
                'xe`articles',
            ],
        ];
    }

    #[DataProvider('invalidEncodings')]
    public function test_rejects_bad_encodings_before_db_access(
        string $charset,
        string $collation,
    ): void {
        $manager = Mockery::mock(DatabaseManager::class);
        $manager->shouldNotReceive('connection');
        $this->bindDoctor($manager);

        XeDB::shouldReceive('unprepared')->never();
        XeDB::shouldReceive('select')->never();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid ');

        $this->tester(new ConvertCharsetCommand(
            XeDB::getFacadeRoot(),
            $this->app['config'],
        ))->execute([
            'charset' => $charset,
            'collation' => $collation,
        ]);
    }

    public static function invalidEncodings(): array
    {
        return [
            [
                'utf8mb4; DROP SCHEMA xe',
                'utf8mb4_unicode_ci',
            ],
            [
                'utf8mb4',
                'utf8mb4_unicode_ci; SELECT 1',
            ],
            [
                "utf8mb4\n",
                'utf8mb4_unicode_ci',
            ],
            [
                'utf8mb4',
                '`utf8mb4_unicode_ci`',
            ],
            [
                '',
                'utf8mb4_unicode_ci',
            ],
        ];
    }

    public function test_cache_clears_after_preflight(): void
    {
        $this->setDatabaseHealth(true);
        $cache = $this->app['cache']->store('array');
        $cache->put('operational-sentinel', 'remove', 60);

        $tester = $this->tester(new ClearCacheCommand(
            $this->app['cache'],
            $this->files,
            Mockery::mock(InterceptionHandler::class),
        ));

        $this->assertSame(Command::SUCCESS, $tester->execute([
            'store' => 'array',
            '--except-proxy' => true,
        ]));
        $this->assertNull($cache->get('operational-sentinel'));
    }

    public function test_writes_composer_file_after_preflight(): void
    {
        $this->setDatabaseHealth(true);
        $path = $this->root.'/composer.json';
        $this->files->put($path, '{"require":{"fixture/old":"1.0.0"}}');

        $this->bindComposerWriter($path, '{"name":"fixture/current","version":"2.0.0"}');

        $this->assertSame(
            Command::SUCCESS,
            $this->tester(new PluginComposerSync)
                ->execute([]),
        );
        $this->assertSame(
            ['fixture/current' => '2.0.0'],
            json_decode($this->files->get($path), true)['require'],
        );
    }

    public function test_lock_only_clear_preserves_cached_values(): void
    {
        $this->setDatabaseHealth(true);
        $cache = $this->app['cache']->store('array');
        $cache->put('operational-sentinel', 'preserved', 60);

        $this->assertTrue($cache->lock('operational-lock', 60)->get());

        /** @var InterceptionHandler&MockInterface $proxies */
        $proxies = Mockery::mock(InterceptionHandler::class);
        $proxies->shouldNotReceive('clearProxies');

        $command = new ClearCacheCommand($this->app['cache'], $this->files, $proxies);

        $this->assertSame(Command::SUCCESS, $this->tester($command)->execute([
            'store' => 'array',
            '--locks' => true,
        ]));

        $this->assertSame('preserved', $cache->get('operational-sentinel'));
        $this->assertTrue($cache->lock('operational-lock', 60)->get());
    }

    public function test_failed_cache_flush_keeps_proxies(): void
    {
        $this->setDatabaseHealth(true);

        $manager = Mockery::mock(CacheManager::class);
        $default = Mockery::mock(CacheRepository::class);
        $file = Mockery::mock(CacheRepository::class);

        $manager->shouldReceive('store')
            ->once()
            ->with(null)
            ->andReturn($default);
        $manager->shouldReceive('store')
            ->once()
            ->with('file')
            ->andReturn($file);

        $default->shouldReceive('flush')
            ->once()
            ->andReturn(true);

        $file->shouldReceive('flush')
            ->once()
            ->andReturn(false);

        /** @var InterceptionHandler&MockInterface $proxies */
        $proxies = Mockery::mock(InterceptionHandler::class);
        $proxies->shouldNotReceive('clearProxies');

        $cleared = [];
        $this->app['events']->listen('cache:cleared', function ($store) use (&$cleared): void {
            $cleared[] = $store;
        });

        $tester = $this->tester(new ClearCacheCommand($manager, $this->files, $proxies));

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertSame([], $cleared);
        $this->assertStringNotContainsString(
            'Cache cleared successfully',
            $tester->getDisplay(),
        );
    }

    public function test_trims_and_deduplicates_schema_names(): void
    {
        $this->setDatabaseHealth(true);

        $database = Mockery::mock(DatabaseHandler::class);
        /** @var VirtualConnectionInterface&MockInterface $primary */
        $primary = Mockery::mock(VirtualConnectionInterface::class);
        /** @var VirtualConnectionInterface&MockInterface $replica */
        $replica = Mockery::mock(VirtualConnectionInterface::class);

        $database->shouldReceive('getDefaultConnection')
            ->once()
            ->andReturn('primary');
        $database->shouldReceive('getConnections')
            ->once()
            ->andReturn(['replica' => $replica]);
        $database->shouldReceive('connection')
            ->once()
            ->with('primary')
            ->andReturn($primary);
        $database->shouldReceive('connection')
            ->once()
            ->with('replica')
            ->andReturn($replica);

        $primary->shouldReceive('setSchemaCache')
            ->once()
            ->with('articles', true)
            ->andReturn(true);
        $primary->shouldReceive('setSchemaCache')
            ->once()
            ->with('comments', true)
            ->andReturn(false);

        $replica->shouldReceive('setSchemaCache')
            ->once()
            ->with('comments', true)
            ->andReturn(true);

        $tester = $this->tester(new CacheSchemaCommand($database));

        $this->assertSame(Command::SUCCESS, $tester->execute([
            '--tables' => ' articles,articles, comments ,, ',
        ]));
        $this->assertStringContainsString(
            'articles,comments database tables cached.',
            $tester->getDisplay(),
        );
    }

    #[DataProvider('operationTimeoutSettings')]
    public function test_legacy_seconds_override_source_minutes(
        ?int $seconds,
        int $minutes,
        int $expected,
    ): void {
        config([
            'xe.plugin.operation.time_limit' => $seconds,
            'xe.plugin.operation.max_minutes' => $minutes,
        ]);

        $command = new class(new Operator($this->root.'/operations.json')) extends ShouldOperationCommand
        {
            protected $signature = 'test:operation-timeout';

            public function timeoutSeconds(): int
            {
                return $this->getTimeLimit();
            }
        };

        $this->assertSame($expected, $command->timeoutSeconds());
    }

    public static function operationTimeoutSettings(): array
    {
        return [
            'seconds override minutes' => [
                90,
                30,
                90,
            ],
            'explicit unlimited seconds' => [
                0,
                30,
                0,
            ],
            'minutes fallback' => [
                null,
                3,
                180,
            ],
            'negative seconds remain clamped' => [
                -1,
                30,
                0,
            ],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->root = sys_get_temp_dir().'/xe-command-'.bin2hex(random_bytes(8));
        $this->files->makeDirectory($this->root, 0700, true);
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->root);

        parent::tearDown();
    }

    private function bindComposerWriter(string $path, string $metadata): void
    {
        $plugins = $this->root.'/plugins';
        $this->files->makeDirectory($plugins.'/current', 0700, true);
        $this->files->put($plugins.'/current/plugin.php', '<?php class CurrentPlugin {}');
        $this->files->put($plugins.'/current/composer.json', $metadata);

        $scanner = new PluginScanner(
            new MetaFileReader('composer.json'),
            $plugins,
            $this->root,
        );

        $this->app->instance(
            ComposerFileWriter::class,
            new ComposerFileWriter($path, $scanner),
        );
    }

    private function setDatabaseHealth(bool $healthy): void
    {
        $manager = Mockery::mock(DatabaseManager::class);
        $connection = Mockery::mock(Connection::class);

        $manager->shouldReceive('connection')
            ->once()
            ->with(config('database.default'))
            ->andReturn($connection);

        if ($healthy) {
            $connection->shouldReceive('getPdo')
                ->once()
                ->andReturn(new PDO('sqlite::memory:'));
        } else {
            $connection->shouldReceive('getPdo')
                ->once()
                ->andThrow(new RuntimeException('installed database is offline'));
        }

        $this->bindDoctor($manager);
    }

    private function bindDoctor(DatabaseManager $manager): void
    {
        /** @var Application $app The XE application created by Tests\CreatesApplication. */
        $app = $this->app;
        $app->instance(Doctor::class, new Doctor($app, $this->files, $manager));
    }

    private function tester(Command $command): CommandTester
    {
        $command->setLaravel($this->app);

        return new CommandTester($command);
    }
}
