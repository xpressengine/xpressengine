<?php

/**
 * Class PluginGeneratorTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\Console;

use App\Console\Commands\Plugin\Make\PluginGeneratorMakeCommand;
use App\Console\Commands\Plugin\Make\PluginMakeContext;
use App\Console\Commands\Plugin\Scaffolds\DynamicFieldMake;
use App\Console\Commands\Plugin\Scaffolds\ThemeMake;
use Closure;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Mockery\MockInterface;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase as FrameworkTestCase;
use RuntimeException;
use stdClass;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class PluginGeneratorTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginGeneratorTest extends TestCase
{
    private static int $sequence = 0;

    private string $root;

    private string $namespace;

    private Filesystem $files;

    private Closure $loader;

    private PluginMakeContext $context;

    private PluginEntity $plugin;

    #[DataProvider('scaffoldNames')]
    public function test_scaffold_dispatch_validates_identifiers(
        string $command,
        bool $plugin,
    ): void {
        $manifest = $this->files->get($this->root.'/composer.json');
        $storage = $this->app->storagePath();

        $this->files->makeDirectory($this->root.'/storage/logs', 0700, true);

        $this->app->useStoragePath($this->root.'/storage');
        $this->app->instance(
            Operator::class,
            new Operator($this->root.'/storage/operations.json'),
        );
        /** @var PluginHandler&MockInterface $handler */
        $handler = $this->app->make(PluginHandler::class);
        $handler->shouldReceive('getAllPlugins')
            ->once()
            ->with(true);

        $arguments = $plugin
            ? [
                'name' => '../escape',
                'vendor' => 'Fixture',
            ]
            : [
                'plugin' => 'fixture',
                'name' => 'Example',
                '--class' => '../escape',
            ];

        if (str_ends_with($command, ':skin')) {
            $arguments['target'] = 'widget/fixture@example';
        } elseif (str_ends_with($command, ':field-skin') || str_ends_with($command, ':fieldSkin')) {
            $arguments['dynamic_field_id'] = 'fieldType/fixture@example';
        }

        try {
            $this->artisan($command, $arguments + ['--no-interaction' => true])
                ->expectsOutputToContain($plugin ? 'Invalid plugin name' : 'Invalid PHP identifier')
                ->assertExitCode(1);
        } finally {
            $this->app->useStoragePath($storage);
        }

        $this->assertSame($manifest, $this->files->get($this->root.'/composer.json'));

        $this->assertDirectoryDoesNotExist($this->root.'/src/Themes');
        $this->assertDirectoryDoesNotExist($this->root.'/src/Skins');
        $this->assertDirectoryDoesNotExist($this->root.'/src/DynamicFields');
        $this->assertDirectoryDoesNotExist($this->root.'/src/DynamicFieldSkins');
    }

    public static function scaffoldNames(): array
    {
        return [
            [
                'plugin:make:plugin',
                true,
            ],
            [
                'make:plugin',
                true,
            ],
            [
                'plugin:make:theme',
                false,
            ],
            [
                'make:theme',
                false,
            ],
            [
                'plugin:make:skin',
                false,
            ],
            [
                'make:skin',
                false,
            ],
            [
                'plugin:make:field',
                false,
            ],
            [
                'make:field',
                false,
            ],
            [
                'plugin:make:field-skin',
                false,
            ],
            [
                'make:fieldSkin',
                false,
            ],
        ];
    }

    public function test_generated_field_accepts_optional_settings_without_deprecations(): void
    {
        $handler = $this->app->make(PluginHandler::class);
        $handler->shouldReceive('getAllPlugins')->with(true);
        $command = new class(
            $this->files,
            new Operator($this->root.'/operations.json'),
            $handler,
            Mockery::mock(PluginProvider::class),
        ) extends DynamicFieldMake
        {
            protected function refreshPluginAutoload(PluginEntity $plugin): int
            {
                return 0;
            }
        };
        $command->setDefinition($this->app->make(DynamicFieldMake::class)->getDefinition());
        $command->setLaravel($this->app);
        $tester = new CommandTester($command);
        $tester->setInputs(['yes']);
        $result = $tester->execute(['plugin' => 'fixture', 'name' => 'Example']);
        self::assertSame(0, $result, $tester->getDisplay());

        $class = $this->namespace.'DynamicFields\\Example\\ExampleField';
        $this->app['view']->addNamespace('fixture', $this->root);
        set_error_handler(static function (int $level, string $message): never {
            throw new RuntimeException($message);
        }, E_DEPRECATED);

        try {
            $field = $this->app->make($class);
        } finally {
            restore_error_handler();
        }

        foreach ([[], [null], [new \Xpressengine\Config\ConfigEntity]] as $arguments) {
            self::assertSame('fixture::src.DynamicFields.Example.views.setting', $field->getSettingsView(...$arguments)->name());
        }
    }

    #[DataProvider('scaffoldRefreshOutcomes')]
    public function test_scaffold_restores_cwd_on_failure(bool $fail): void
    {
        $manifest = $this->files->get($this->root.'/composer.json');
        $directory = $this->root.'/src/Themes/Example';
        $this->files->makeDirectory($directory, 0700, true);

        $storage = $this->app->storagePath();

        $this->files->makeDirectory($this->root.'/storage/logs', 0700, true);

        $this->app->useStoragePath($this->root.'/storage');
        /** @var PluginHandler&MockInterface $handler */
        $handler = $this->app->make(PluginHandler::class);
        $handler->shouldReceive('getAllPlugins')
            ->once()
            ->with(true);

        $command = new class(
            $this->files,
            new Operator($this->root.'/storage/operations.json'),
            $handler,
            Mockery::mock(PluginProvider::class),
        ) extends ThemeMake
        {
            public bool $failRefresh = false;

            protected function getThemeId(): string
            {
                return 'theme/fixture@regression';
            }

            protected function confirmInfo($attr): ?bool
            {
                return true;
            }

            protected function refreshPluginAutoload(PluginEntity $plugin): int
            {
                if ($this->failRefresh) {
                    throw new RuntimeException('Fixture autoload refresh failed.');
                }

                return 0;
            }
        };

        $command->failRefresh = $fail;
        $command->setLaravel($this->app);
        $tester = new CommandTester($command);

        try {
            $this->assertSame($fail ? 1 : 0, $tester->execute([
                'plugin' => 'fixture',
                'name' => 'Example',
            ]));
        } finally {
            $this->app->useStoragePath($storage);
        }

        $this->assertDirectoryExists($directory);

        if ($fail) {
            $this->assertSame($manifest, $this->files->get($this->root.'/composer.json'));
            $this->assertSame([], $this->files->allFiles($directory));
        } else {
            $class = $this->namespace.'Themes\\Example\\ExampleTheme';
            $metadata = json_decode(
                $this->files->get($this->root.'/composer.json'),
                true,
                flags: JSON_THROW_ON_ERROR,
            );

            $this->assertSame(
                $class,
                $metadata['extra']['xpressengine']['component']['theme/fixture@regression']['class'],
            );

            $this->assertTrue(class_exists($class));
            $this->assertFileExists($directory.'/views/theme.blade.php');
        }
    }

    public static function scaffoldRefreshOutcomes(): array
    {
        return [
            'success' => [
                false,
            ],
            'failure' => [
                true,
            ],
        ];
    }

    public function test_fluent_generator_uses_plugin_autoload_root(): void
    {
        $this->files->put(
            $this->root.'/class.stub',
            '<?php namespace DummyNamespace; class DummyClass {}',
        );

        $command = new class($this->files, $this->context) extends PluginGeneratorMakeCommand
        {
            protected $signature = 'plugin:make:fixture {name}';

            protected function getStub(): string
            {
                return $this->resolvePluginEntity()->getPath('class.stub');
            }
        };

        $command->setLaravel($this->app);
        $tester = new CommandTester($command);

        $this->assertSame(0, $tester->execute([
            'plugin' => 'fixture',
            'name' => 'Nested/Example',
        ]));

        $this->assertTrue(class_exists($this->namespace.'Nested\\Example'));
    }

    #[DataProvider('classGenerators')]
    public function test_generated_plugin_classes_autoload(string $kind): void
    {
        $this->artisan(
            'plugin:make:'.$kind,
            [
                'plugin' => 'fixture',
                'name' => 'Example',
                '--no-interaction' => true,
            ],
        )->assertExitCode(0);

        $generated = $this->files->allFiles($this->root.'/src');

        $this->assertNotEmpty($generated);

        foreach ($generated as $file) {
            $relative = substr($file->getPathname(), strlen($this->root.'/src/'), -4);
            $class = $this->namespace.str_replace('/', '\\', $relative);

            $this->assertTrue(
                class_exists($class) || interface_exists($class) || trait_exists($class),
                $class,
            );
        }

        $this->assertDirectoryDoesNotExist($this->root.'/legacy');
    }

    public static function classGenerators(): array
    {
        return array_combine(
            $kinds = [
                'cast',
                'channel',
                'class',
                'command',
                'component',
                'controller',
                'enum',
                'event',
                'exception',
                'factory',
                'interface',
                'job',
                'job-middleware',
                'listener',
                'mail',
                'middleware',
                'model',
                'notification',
                'observer',
                'policy',
                'provider',
                'request',
                'resource',
                'rule',
                'scope',
                'test',
                'trait',
            ],
            array_map(static fn (string $kind): array => [$kind], $kinds),
        );
    }

    #[DataProvider('matchingTestGenerators')]
    public function test_matching_tests_stay_in_the_plugin(
        string $kind,
        string $directory,
        string $flag,
    ): void {
        $basePath = $this->app->basePath();
        $host = $this->root.'/host';
        $this->files->makeDirectory($host.'/tests', 0700, true);
        $this->files->put($host.'/tests/sentinel.php', 'host test');

        $this->app->setBasePath($host);

        try {
            $arguments = [
                'plugin' => 'fixture',
                'name' => 'Nested/Example',
                $flag => true,
                '--no-interaction' => true,
            ];

            $this->artisan('plugin:make:'.$kind, $arguments)
                ->assertExitCode(0);

            $path = $this->root.'/src/Feature/'.$directory.'/Nested/ExampleTest.php';

            $this->assertFileExists($path);

            if ($flag !== '--pest') {
                $class = $this->namespace.'Feature\\'.str_replace(
                    '/',
                    '\\',
                    $directory,
                ).'\\Nested\\ExampleTest';

                $this->assertTrue(is_subclass_of($class, FrameworkTestCase::class));
            } else {
                $this->assertStringContainsString("test('example'", $this->files->get($path));
            }

            $this->files->put($path, '<?php // existing plugin test');

            $this->artisan(
                'plugin:make:'.$kind,
                $arguments + ['--force' => true],
            )
                ->assertExitCode(0);

            $this->assertStringNotContainsString(
                'existing plugin test',
                $this->files->get($path),
            );
            $this->assertCount(1, $this->files->allFiles($host.'/tests'));
            $this->assertSame('host test', $this->files->get($host.'/tests/sentinel.php'));
        } finally {
            $this->app->setBasePath($basePath);
        }
    }

    public static function matchingTestGenerators(): array
    {
        $cases = [];

        foreach (
            [
                'model' => 'Models',
                'controller' => 'Http/Controllers',
            ] as $kind => $directory
        ) {
            foreach (
                [
                    '--test',
                    '--pest',
                    '--phpunit',
                ] as $flag
            ) {
                $cases[] = [
                    $kind,
                    $directory,
                    $flag,
                ];
            }
        }

        return $cases;
    }

    #[DataProvider('mailViewGenerators')]
    public function test_generated_mail_consumers_render_plugin_views(
        string $kind,
        string $option,
        string $directory,
    ): void {
        $hostViews = $this->root.'/host/views';
        $this->files->makeDirectory($hostViews.'/mail', 0700, true);
        $this->files->put($hostViews.'/mail/notice.blade.php', 'host view');

        config([
            'view.paths' => [
                $hostViews,
            ],
        ]);

        $arguments = [
            'plugin' => 'fixture',
            'name' => 'Notice',
            $option => 'mail.notice',
        ];

        $this->artisan('plugin:make:'.$kind, $arguments)
            ->assertExitCode(0);

        $this->assertFileExists($this->root.'/views/mail/notice.blade.php');

        $this->app['view']->addNamespace('fixture', $this->root.'/views');
        $class = $this->namespace.$directory.'\\Notice';
        $consumer = new $class;
        $message = $kind === 'notification' ? $consumer->toMail(new stdClass) : $consumer;

        $rendered = $message->render();

        $this->assertStringNotContainsString('host view', $rendered);
        $this->assertStringContainsString(
            $option === '--view' ? '<div>' : 'Introduction',
            $rendered,
        );

        if ($kind === 'notification') {
            $this->assertSame('fixture::mail.notice', $message->markdown);
        } else {
            $content = $consumer->content();

            $this->assertSame(
                'fixture::mail.notice',
                $option === '--view' ? $content->view : $content->markdown,
            );
        }

        // Force replaces the PHP class, never an existing mail template.
        $this->files->put($this->root.'/views/mail/notice.blade.php', 'existing plugin view');

        $this->artisan(
            'plugin:make:'.$kind,
            $arguments + ['--force' => true],
        )->assertExitCode(0);

        $this->assertSame(
            'existing plugin view',
            $this->files->get($this->root.'/views/mail/notice.blade.php'),
        );
        $this->assertSame(
            'host view',
            $this->files->get($hostViews.'/mail/notice.blade.php'),
        );
        $this->assertCount(1, $this->files->allFiles($hostViews));
    }

    public static function mailViewGenerators(): array
    {
        return [
            [
                'mail',
                '--markdown',
                'Mail',
            ],
            [
                'mail',
                '--view',
                'Mail',
            ],
            [
                'notification',
                '--markdown',
                'Notifications',
            ],
        ];
    }

    public function test_same_name_mail_views_stay_plugin_scoped(): void
    {
        $otherRoot = $this->root.'/other';
        $otherNamespace = $this->namespace.'Other\\';

        $this->files->makeDirectory($otherRoot, 0700, true);
        $this->files->put(
            $otherRoot.'/composer.json',
            json_encode([
                'autoload' => [
                    'psr-4' => [
                        $otherNamespace => 'src/',
                    ],
                ],
            ]),
        );

        $this->writePluginEntry($otherRoot, $otherNamespace);

        $other = new PluginEntity(
            'other',
            $otherRoot.'/plugin.php',
            $otherNamespace.'Plugin',
            [],
        );
        /** @var PluginHandler&MockInterface $handler */
        $handler = Mockery::mock(PluginHandler::class);
        $handler->shouldReceive('getPlugin')
            ->with('fixture')
            ->andReturn($this->plugin);
        $handler->shouldReceive('getPlugin')
            ->with('other')
            ->andReturn($other);

        $this->app->instance(
            PluginMakeContext::class,
            new PluginMakeContext($handler, $this->files),
        );

        foreach (
            [
                'fixture' => $this->root,
                'other' => $otherRoot,
            ] as $id => $root
        ) {
            $this->artisan(
                'plugin:make:mail',
                [
                    'plugin' => $id,
                    'name' => 'Notice',
                    '--view' => 'mail.notice',
                ],
            )->assertExitCode(0);

            $this->files->put($root.'/views/mail/notice.blade.php', $id.' message');

            $this->app['view']->addNamespace($id, $root.'/views');
        }

        require_once $otherRoot.'/src/Mail/Notice.php';

        $first = $this->namespace.'Mail\\Notice';
        $second = $otherNamespace.'Mail\\Notice';

        $this->assertSame('fixture message', (new $first)->render());
        $this->assertSame('other message', (new $second)->render());
    }

    public function test_mail_views_reject_symlinks_outside_plugin(): void
    {
        $host = sys_get_temp_dir().'/xe-generator-host-'.bin2hex(random_bytes(8));
        $this->files->makeDirectory($host, 0700, true);
        $this->files->put($host.'/notice.blade.php', 'host view');

        symlink($host, $this->root.'/views');

        try {
            try {
                Artisan::call(
                    'plugin:make:notification',
                    [
                        'plugin' => 'fixture',
                        'name' => 'Notice',
                        '--markdown' => 'notice',
                    ],
                );

                $this->fail('Escaping view path was accepted.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString(
                    'escapes the plugin',
                    $exception->getMessage(),
                );
            }

            $this->assertSame('host view', $this->files->get($host.'/notice.blade.php'));

            $this->assertFileDoesNotExist($this->root.'/src/Notifications/Notice.php');
        } finally {
            unlink($this->root.'/views');

            $this->files->deleteDirectory($host);
        }
    }

    public function test_duplicate_seeder_fails_without_overwriting_plugin_code(): void
    {
        $arguments = ['plugin' => 'fixture', 'name' => 'ArticleSeeder'];
        $this->artisan('plugin:make:seeder', $arguments)->assertSuccessful();

        $path = $this->root.'/database/seeds/ArticleSeeder.php';
        $this->files->append($path, "\n// Custom seeding logic\n");

        $this->artisan('plugin:make:seeder', $arguments)->assertFailed();
        self::assertStringEndsWith("// Custom seeding logic\n", $this->files->get($path));
    }

    public function test_generates_plugin_models_and_factories(): void
    {
        $this->artisan(
            'plugin:make:model',
            [
                'plugin' => 'fixture',
                'name' => 'Nested/Article',
                '--all' => true,
                '--no-interaction' => true,
            ],
        )->assertExitCode(0);

        $model = $this->namespace.'Models\\Nested\\Article';
        $factory = $this->namespace.'Database\\Factories\\Nested\\ArticleFactory';

        $this->assertInstanceOf($factory, $model::factory());
        $this->assertInstanceOf($model, $model::factory()->make());
        $this->assertInstanceOf($model, $factory::new()->make());
        $this->assertFileExists($this->root.'/database/seeds/ArticleSeeder.php');
        $this->assertFileExists($this->root.'/src/Http/Controllers/ArticleController.php');
        $this->assertFileExists($this->root.'/src/Http/Requests/StoreArticleRequest.php');
        $this->assertFileExists($this->root.'/src/Policies/ArticlePolicy.php');
        $this->assertNotEmpty(
            $this->files->glob($this->root.'/migrations/*_create_articles_table.php'),
        );
    }

    public function test_config_and_view_names_stay_inside_the_plugin(): void
    {
        $this->artisan(
            'plugin:make:config',
            [
                'plugin' => 'fixture',
                'name' => 'feature/settings',
            ],
        )
            ->assertExitCode(0);

        $this->artisan(
            'plugin:make:view',
            [
                'plugin' => 'fixture',
                'name' => 'reports.summary',
            ],
        )
            ->assertExitCode(0);

        $this->assertIsArray(require $this->root.'/config/feature/settings.php');

        $this->app['view']->addNamespace('fixture', $this->root.'/views');

        $this->assertStringContainsString(
            '<div>',
            $this->app['view']->make('fixture::reports.summary')->render(),
        );
    }

    public function test_component_renders_plugin_view(): void
    {
        $this->artisan(
            'plugin:make:component',
            [
                'plugin' => 'fixture',
                'name' => 'StatusCard',
            ],
        )
            ->assertExitCode(0);

        $this->app['view']->addNamespace('fixture', $this->root.'/views');
        $component = $this->namespace.'View\\Components\\StatusCard';
        $view = (new $component)->render();

        $this->assertSame('fixture::components.status-card', $view->name());
        $this->assertStringContainsString('<div>', $view->render());
    }

    #[DataProvider('tableGenerators')]
    public function test_generated_migrations_run_on_sqlite(
        string $kind,
        string $table,
    ): void {
        $this->artisan('plugin:make:'.$kind, ['plugin' => 'fixture'])
            ->assertExitCode(0);

        $paths = $this->files->glob($this->root.'/migrations/*_create_'.$table.'_table.php');

        $this->assertCount(1, $paths);
        $this->assertSame(
            $paths,
            array_values($this->app['migrator']->getMigrationFiles([$this->root.'/migrations'])),
        );

        $migration = require $paths[0];
        $schema = (new SQLiteConnection(new PDO('sqlite::memory:')))->getSchemaBuilder();
        $previous = Schema::getFacadeRoot();

        Schema::swap($schema);

        try {
            $migration->up();

            $this->assertTrue($schema->hasTable($table));

            $migration->down();

            $this->assertFalse($schema->hasTable($table));
        } finally {
            Schema::swap($previous);
        }

        $this->artisan('plugin:make:'.$kind, ['plugin' => 'fixture'])
            ->assertExitCode(1);

        $this->assertSame(
            $paths,
            $this->files->glob($this->root.'/migrations/*_create_'.$table.'_table.php'),
        );
    }

    public static function tableGenerators(): array
    {
        return [
            [
                'cache-table',
                'cache',
            ],
            [
                'queue-table',
                'jobs',
            ],
            [
                'queue-failed-table',
                'failed_jobs',
            ],
            [
                'queue-batches-table',
                'job_batches',
            ],
            [
                'notifications-table',
                'notifications',
            ],
            [
                'session-table',
                'sessions',
            ],
        ];
    }

    public function test_supports_external_plugin_migrations(): void
    {
        $this->artisan(
            'plugin:make:migration',
            [
                'plugin' => 'fixture',
                'name' => 'create_notes_table',
                '--create' => 'notes',
            ],
        )->assertExitCode(0);

        $paths = $this->files->glob($this->root.'/migrations/*_create_notes_table.php');

        $this->assertCount(1, $paths);
        $this->assertSame(
            $paths,
            array_values($this->app['migrator']->getMigrationFiles([$this->root.'/migrations'])),
        );

        $schema = (new SQLiteConnection(new PDO('sqlite::memory:')))->getSchemaBuilder();
        $previous = Schema::getFacadeRoot();

        Schema::swap($schema);

        try {
            $migration = require $paths[0];
            $migration->up();

            $this->assertTrue($schema->hasTable('notes'));

            $migration->down();

            $this->assertFalse($schema->hasTable('notes'));
        } finally {
            Schema::swap($previous);
        }
    }

    public function test_rejects_migration_paths_outside_plugin(): void
    {
        $outside = $this->root.'-outside';
        $this->files->makeDirectory($outside, 0700);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Plugin migration path escapes the plugin.');

        try {
            $this->artisan(
                'plugin:make:migration',
                [
                    'plugin' => 'fixture',
                    'name' => 'create_escape_table',
                    '--path' => $outside,
                    '--realpath' => true,
                ],
            )->run();
        } finally {
            $this->assertSame([], $this->files->allFiles($outside));

            $this->files->deleteDirectory($outside);
        }
    }

    public function test_missing_migrations_skip_db_setup(): void
    {
        $database = $this->app['db'];
        $previous = $database->getDefaultConnection();
        $connection = 'missing_plugin_path';

        config([
            "database.connections.{$connection}" => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ]);

        $path = $this->root.'/missing';

        $this->files->makeDirectory($this->root.'/database/migrations', 0700, true);

        try {
            Artisan::call(
                'plugin:migrate',
                [
                    'plugin' => 'fixture',
                    '--database' => $connection,
                    '--realpath' => true,
                    '--path' => [
                        $path,
                    ],
                    '--force' => true,
                ],
            );

            $this->fail('A missing explicit path was treated as an empty migration directory.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString($path, $exception->getMessage());
            $this->assertSame($previous, $database->getDefaultConnection());
            $this->assertFalse(
                $database
                    ->connection($connection)
                    ->getSchemaBuilder()
                    ->hasTable('migrations'),
            );
        } finally {
            $database->purge($connection);
        }
    }

    public function test_reused_command_resolves_each_plugin_again(): void
    {
        $otherRoot = $this->root.'/other';
        $this->files->makeDirectory($otherRoot, 0700, true);

        $otherNamespace = $this->namespace.'Other\\';

        $this->files->put(
            $otherRoot.'/composer.json',
            json_encode([
                'autoload' => [
                    'psr-4' => [
                        $otherNamespace => 'src/',
                    ],
                ],
            ]),
        );

        $this->writePluginEntry($otherRoot, $otherNamespace);

        $other = new PluginEntity(
            'other',
            $otherRoot.'/plugin.php',
            $otherNamespace.'Plugin',
            [],
        );
        /** @var PluginHandler&MockInterface $handler */
        $handler = Mockery::mock(PluginHandler::class);
        $handler->shouldReceive('getPlugin')
            ->with('fixture')
            ->andReturn($this->plugin);
        $handler->shouldReceive('getPlugin')
            ->with('other')
            ->andReturn($other);

        $this->app->instance(
            PluginMakeContext::class,
            new PluginMakeContext($handler, $this->files),
        );

        $this->artisan(
            'plugin:make:class',
            [
                'plugin' => 'fixture',
                'name' => 'First',
            ],
        )->assertExitCode(0);

        $this->artisan(
            'plugin:make:class',
            [
                'plugin' => 'other',
                'name' => 'Second',
            ],
        )->assertExitCode(0);

        $this->assertFileExists($otherRoot.'/src/Second.php');
        $this->assertFileDoesNotExist($this->root.'/src/Second.php');
    }

    #[DataProvider('escapingPaths')]
    public function test_rejects_autoload_paths_outside_plugin(string $path): void
    {
        $this->writeComposer($path);

        $this->expectException(RuntimeException::class);

        $this->context->classFilePath($this->plugin, $this->namespace.'Escape');
    }

    public static function escapingPaths(): array
    {
        return [
            [
                '../outside/',
            ],
            [
                '/tmp/outside/',
            ],
            [
                'C:\\outside\\',
            ],
            [
                'php://filter/',
            ],
        ];
    }

    public function test_supports_root_and_array_autoload_paths(): void
    {
        $this->assertSame(
            $this->root.'/src/Item.php',
            $this->context->classFilePath(
                $this->plugin,
                $this->namespace.'Item',
            ),
        );

        $this->writeComposer('./');

        $this->assertSame(
            $this->root.'/Item.php',
            $this->context->classFilePath(
                $this->plugin,
                $this->namespace.'Item',
            ),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->root = sys_get_temp_dir().'/xe-generator-'.bin2hex(random_bytes(8));
        $this->namespace = 'Acme\\Generator'.(++self::$sequence).'\\';

        $this->files->makeDirectory($this->root.'/src', 0700, true);

        $this->root = realpath($this->root);

        $this->writeComposer([
            'src/',
            'legacy/',
        ]);

        $this->writePluginEntry($this->root, $this->namespace);
        $this->plugin = new PluginEntity(
            'fixture',
            $this->root.'/plugin.php',
            $this->namespace.'Plugin',
            [],
        );

        /** @var PluginHandler&MockInterface $handler */
        $handler = Mockery::mock(PluginHandler::class);
        $handler->shouldReceive('getPlugin')
            ->with('fixture')
            ->andReturn($this->plugin);

        $this->context = new PluginMakeContext($handler, $this->files);

        $this->app->instance(PluginHandler::class, $handler);
        $this->app->instance(PluginMakeContext::class, $this->context);

        $this->loader = function (string $class): void {
            if (str_starts_with($class, $this->namespace)) {
                $path = $this->root.'/src/'.str_replace(
                    '\\',
                    '/',
                    substr($class, strlen($this->namespace)),
                ).'.php';

                if (is_file($path)) {
                    require_once $path;
                }
            }
        };

        spl_autoload_register($this->loader, true, true);
    }

    protected function tearDown(): void
    {
        spl_autoload_unregister($this->loader);

        $this->files->deleteDirectory($this->root);

        parent::tearDown();
    }

    private function writePluginEntry(string $root, string $namespace): void
    {
        $namespace = rtrim($namespace, '\\');
        $this->files->put(
            $root.'/plugin.php',
            "<?php\nnamespace {$namespace};\n".
            "class Plugin extends \\Xpressengine\\Plugin\\AbstractPlugin\n{\n".
            "    public function boot() {}\n".
            "    public static function path(\$path = '')\n    {\n".
            "        return __DIR__.(\$path === '' ? '' : DIRECTORY_SEPARATOR.\$path);\n    }\n}\n",
        );
    }

    private function writeComposer(string|array $path): void
    {
        $this->files->put($this->root.'/composer.json', json_encode(
            [
                'autoload' => [
                    'psr-4' => [
                        $this->namespace => $path,
                    ],
                ],
            ],
            JSON_THROW_ON_ERROR,
        ));
    }
}
