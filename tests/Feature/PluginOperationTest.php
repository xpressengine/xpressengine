<?php

namespace Tests\Feature;

use App\Console\Commands\Plugin\Make\PluginMakeCommand;
use App\Console\Commands\Plugin\Make\SkinMakeCommand;
use App\Console\Commands\Plugin\Make\ThemeMakeCommand;
use App\Console\Commands\Plugin\PluginCommand;
use App\Console\Commands\Plugin\PluginUninstallCommand;
use App\Http\Controllers\ArtisanBackgroundHelper;
use App\Http\Controllers\Plugin\PluginManageController;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Foundation\Operator;
use Xpressengine\Http\Request;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginRepository;
use Xpressengine\Plugin\PluginScanner;

class PluginOperationTest extends TestCase
{
    use DatabaseTransactions;

    private PluginHandler $handler;

    private string $storage;

    private string $directory;

    private Operator $operator;

    private ComposerFileWriter $writer;

    private CommandTester $command;

    public function testPluginWorkerLeaseSurvivesExpiryAndPublishesMaskedFailureAfterExit(): void
    {
        $command = new class($this->operator, $this->handler, app(PluginProvider::class)) extends PluginCommand {
            protected $signature = 'test:plugin-recovery';

            public array $running;
            public array $expired;
            public string $beforePoll;
            public string $afterPoll;

            public function handle(): void
            {
                $this->startPlugin(function () {
                    $observer = new Operator(storage_path('operations.json'));
                    $this->running = $observer->status();
                    Carbon::setTestNow(Carbon::now()->addMinute());
                    $this->beforePoll = file_get_contents(storage_path('operations.json'));
                    $this->expired = $observer->status();
                    $this->afterPoll = file_get_contents(storage_path('operations.json'));

                    throw new RuntimeException('Plugin failed: token=private-plugin-token', 19);
                });
            }

            protected function clearCache(bool $exceptProxy = false): int
            {
                return self::SUCCESS;
            }
        };
        $command->setLaravel($this->app);
        $tester = new CommandTester($command);
        config(['xe.plugin.operation.time_limit' => 30]);

        Carbon::withTestNow('2026-04-01 12:00:00', function () use ($tester, $command) {
            $this->assertSame(19, $tester->execute([]));
        });
        $this->assertSame('running', $command->running['status']);
        $this->assertSame('running', $command->running['process']);
        $this->assertSame('expired', $command->expired['status']);
        $this->assertSame('running', $command->expired['process']);
        $this->assertFalse($command->expired['recoverable']);
        $this->assertSame($command->beforePoll, $command->afterPoll);
        $status = $this->operator->status();
        $this->assertSame('expired', $status['status']);
        $this->assertSame('ended', $status['process']);
        $this->assertFalse($status['locked']);
        $this->assertStringNotContainsString('private-plugin-token', $status['last_error']);
        $this->assertStringContainsString('private-plugin-token', file_get_contents(storage_path($status['log_path'])));
        $this->assertStringNotContainsString('private-plugin-token', $this->operator->readLog($status['id'])['text']);
    }

    public function testFailedThemeAndSkinCommandsReturnDangerInsteadOfCreationNotice(): void
    {
        $kernel = $this->app->make(Kernel::class);
        $controller = new PluginManageController;
        $session = $this->app->make('session.store');

        foreach ([
            'makeTheme' => ThemeMakeCommand::class,
            'makeSkin' => SkinMakeCommand::class,
        ] as $action => $class) {
            $kernel->registerCommand(
                new $class(app('files'), $this->operator, $this->handler, app(PluginProvider::class)),
            );
            $session->forget('alert');

            $request = Request::create('/settings/plugins/make', 'POST', [
                'plugin' => 'missing',
                'name' => 'Example',
                'target' => 'widget/test',
            ]);

            $response = $controller->$action($request);

            $this->assertSame(302, $response->getStatusCode());
            $this->assertStringContainsString('plugin[missing] is not found', $kernel->output());
            $this->assertSame([
                'type' => 'danger',
                'message' => xe_trans('xe::failed'),
            ], $session->get('alert'));
            $this->assertDirectoryDoesNotExist(plugins_path('missing'));
        }
    }

    public function testDelayedCommandAndLaunchFailureCannotClaimAReplacementRequest(): void
    {
        $launcher = new class
        {
            use ArtisanBackgroundHelper {
                runArtisanOperation as public queue;
            }

            public array $parameters;

            public Closure $callback;

            public function runArtisan(string $command, array $parameters = [], ?callable $callback = null): void
            {
                $this->parameters = $parameters;
                $this->callback = $callback;
            }
        };

        $launcher->queue($this->operator->setPluginMode(false), 'test:plugin-operation', ['action' => 'apply']);
        $other = new Operator(storage_path('operations.json'));
        $other->setPluginMode(false)->save();
        $saved = file_get_contents(storage_path('operations.json'));
        $settings = file_get_contents($this->writer->getPath());

        $this->assertSame(1, $this->command->execute($launcher->parameters));
        $logs = glob(storage_path('logs/operation-*.log'));
        ($launcher->callback)(124);
        $this->assertSame($logs, glob(storage_path('logs/operation-*.log')));
        $this->assertSame($saved, file_get_contents(storage_path('operations.json')));
        $this->assertSame($settings, file_get_contents($this->writer->getPath()));

        $launcher->queue($other->setPluginMode(false), 'test:plugin-operation', ['action' => 'apply']);
        ($launcher->callback)(124);
        $other->load();
        $this->assertTrue($other->isFailed());
        $this->assertFalse($other->isLocked());
        $this->assertStringContainsString('exit 124', file_get_contents(storage_path($other->getLogFile())));
    }

    public function testMakeCleanupStopsAtComposerSuccessOrOwnershipChange(): void
    {
        $command = new class(app('files'), $this->operator, $this->handler, app(
            PluginProvider::class,
        )) extends PluginMakeCommand
        {
            public string $stage = 'prepare';

            public string $nextState;

            public string $nextConfig;

            protected function clearCache(bool $exceptProxy = false): int
            {
                return app('cache')->store('array')->flush() ? self::SUCCESS : self::FAILURE;
            }

            protected function prepareComposer(): void
            {
                if ($this->stage === 'prepare') {
                    throw new RuntimeException('Preparation failed.', 17);
                }
            }

            protected function runComposer($inputs, $skipPlugin = false, $output = null): int
            {
                if ($this->stage === 'failure') {
                    return 23;
                }

                $name = $this->argument('name');
                $writer = new ComposerFileWriter($this->getWriter()->getPath(), app(PluginScanner::class));
                Carbon::setTestNow(Carbon::now()->addMinute());

                if ($this->stage === 'takeover') {
                    // 새 프로세스는 이전 명령의 메모리를 갱신하지 않는다.
                    $next = new Operator(storage_path('operations.json'));
                    $next->unlock();
                    $next->setPrivateMode()->log('logs/next.log');
                    $next->lock();
                    $writer->addRequire('vendor/next', '3.0')->write(true);
                    $this->nextState = file_get_contents(storage_path('operations.json'));
                    $this->nextConfig = file_get_contents($writer->getPath());

                    return 23;
                }

                symlink(app('path.privates').'/'.$name, plugins_path($name));

                return self::SUCCESS;
            }
        };

        $command->setLaravel($this->app);
        $tester = new CommandTester($command);
        $settings = file_get_contents($this->writer->getPath());
        config(['xe.plugin.operation.time_limit' => 30]);

        Carbon::withTestNow('2026-04-01 12:00:00', function () use ($tester, $command, $settings) {
            $input = [
                'name' => 'boundary',
                'vendor' => 'Example',
            ];

            $path = storage_path('privates/boundary');
            $link = plugins_path('boundary');

            foreach ([
                'prepare' => 17,
                'failure' => 23,
            ] as $stage => $exit) {
                $command->stage = $stage;
                $this->assertSame($exit, $tester->execute($input), $tester->getDisplay());
                $this->assertDirectoryDoesNotExist($path);
                $this->assertFalse(is_link($link));
                $this->assertSame($settings, file_get_contents($this->writer->getPath()));
                $this->operator->load();
                $this->assertTrue($this->operator->isFailed());
                $this->assertFalse($this->operator->isLocked());
            }

            $command->stage = 'success';
            $this->assertSame(1, $tester->execute($input), $tester->getDisplay());
            $this->assertStringContainsString('timed out', $tester->getDisplay());
            $this->operator->load();
            $this->assertTrue($this->operator->isExpired());
            $this->assertFalse($this->operator->isLocked());
            $this->assertFileExists($path.'/plugin.php');
            $this->assertTrue(is_link($link));
            $this->assertSame(realpath($path), realpath($link));
            $this->writer->load(true);
            $this->assertSame('*', $this->writer->get('require.xpressengine-plugin/boundary'));

            $this->assertSame(1, $tester->execute($input));
            $this->assertStringContainsString('already exists', $tester->getDisplay());
            $this->assertFileExists($link.'/plugin.php');

            $command->stage = 'takeover';
            $this->assertNotSame(0, $tester->execute([
                'name' => 'takeover',
                'vendor' => 'Example',
            ]));
            $this->assertSame($command->nextState, file_get_contents(storage_path('operations.json')));
            $this->assertSame($command->nextConfig, file_get_contents($this->writer->getPath()));
            $this->assertFileExists(storage_path('privates/takeover/plugin.php'));
        });
    }

    public function testUninstallRequiresEveryRequestedPackageToBeRemoved(): void
    {
        $this->createUninstallFixture('retained');
        $this->createUninstallFixture('removed');

        $command = new class($this->operator, $this->handler, app(
            PluginProvider::class,
        )) extends PluginUninstallCommand
        {
            public array $removed = [];

            protected function clearCache(bool $exceptProxy = false): int
            {
                return app('cache')->store('array')->flush() ? self::SUCCESS : self::FAILURE;
            }

            protected function updatePackages(string $action, array $data): void
            {
                $this->writeRequire($action, $data);
                $this->operator->setResult(['uninstalled' => $this->removed], []);
            }
        };

        $command->setLaravel($this->app);
        $tester = new CommandTester($command);
        $options = ['interactive' => false];

        $this->assertSame(1, $tester->execute(['plugin' => ['retained']], $options));
        $this->assertStringContainsString('Uninstall failed.', $tester->getDisplay());
        $this->operator->load();
        $this->assertTrue($this->operator->isFailed());
        $this->assertFalse($this->operator->isLocked());

        $command->removed = ['vendor/removed' => '1.0'];
        $this->assertSame(1, $tester->execute([
            'plugin' => [
                'retained',
                'removed',
            ],
        ], $options));
        $this->assertStringContainsString('Could not remove vendor/retained', $tester->getDisplay());
        $this->operator->load();
        $this->assertTrue($this->operator->isFailed());
        $this->assertSame($command->removed, $this->operator->getChanged()['uninstalled']);

        $this->assertSame(0, $tester->execute(['plugin' => ['removed']], $options), $tester->getDisplay());
        $this->operator->load();
        $this->assertTrue($this->operator->isSucceed());
        $this->assertFalse($this->operator->isLocked());
    }

    public function testMissingOrWrongOperationCannotRollBackAnotherCommandsConfiguration(): void
    {
        $original = file_get_contents($this->writer->getPath());
        $this->assertSame(1, $this->command->execute(['action' => 'compose']));
        $this->assertFileDoesNotExist(storage_path('operations.json'));
        $this->assertSame($original, file_get_contents($this->writer->getPath()));

        foreach ([
            'setCoreMode',
            'setPrivateMode',
        ] as $mode) {
            $this->operator->$mode(false)->save();
            $queued = file_get_contents(storage_path('operations.json'));
            $this->assertSame(1, $this->command->execute(['action' => 'compose']));
            $this->assertSame($queued, file_get_contents(storage_path('operations.json')));
            $this->assertSame($original, file_get_contents($this->writer->getPath()));
        }

        $this->operator->setPluginMode()->install('vendor/added', '1.0');
        $this->operator->save();
        $this->assertSame(1, $this->command->execute(['action' => 'compose']));
        $this->assertSame($original, file_get_contents($this->writer->getPath()));
        $this->assertSame(17, $this->command->execute(['action' => 'prepare']));
        $this->assertSame($original, file_get_contents($this->writer->getPath()));
    }

    public function testReplacedLockSurvivesFailureAndSameCommandCanRunAgain(): void
    {
        $original = file_get_contents($this->writer->getPath());
        $this->assertSame(1, $this->command->execute(['action' => 'replace']));
        $this->operator->load();
        $this->assertTrue($this->operator->isCore());
        $this->assertTrue($this->operator->isRunning());
        $this->assertTrue($this->operator->isLocked());
        $this->assertSame('logs/core.log', $this->operator->getLogFile());
        $this->assertSame($original, file_get_contents($this->writer->getPath()));

        $this->operator->succeed();
        $this->operator->unlock();
        $this->assertSame(0, $this->command->execute(['action' => 'apply']));
        $this->operator->load();
        $this->assertFalse($this->operator->isLocked());
        $this->assertTrue($this->operator->isSucceed());
        $this->assertSame(['vendor/added' => '1.0'], $this->operator->getInstall());
        $this->assertSame(['vendor/updated' => '2.0'], $this->operator->getUpdate());
        $this->assertSame(['vendor/removed'], $this->operator->getUninstall());
        $this->writer->load();
        $this->assertSame([
            'vendor/updated' => '2.0',
            'vendor/retained' => '>=3.0',
            'vendor/added' => '1.0',
        ], $this->writer->get('require'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = $this->app->storagePath();
        $this->directory = sys_get_temp_dir().'/xe-plugin-command-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/logs', 0700, true);
        $this->app->useStoragePath($this->directory);
        mkdir(storage_path('privates'));
        mkdir(storage_path('plugins'));
        $this->app->instance('path.privates', storage_path('privates'));
        $this->app->instance('path.plugins', storage_path('plugins'));

        $scanner = new PluginScanner(new MetaFileReader('composer.json'), plugins_path(), base_path());

        $this->handler = new PluginHandler(
            new PluginRepository(app('files'), $scanner, storage_path('plugins.php')),
            app(PluginProvider::class),
            app('view'),
            app('xe.pluginRegister'),
            $this->app,
        );

        $this->handler->setConfig(app('xe.config'));
        $this->operator = new Operator(storage_path('operations.json'));
        $this->writer = new ComposerFileWriter(storage_path('composer.plugins.json'), $scanner);
        $this->app->instance(ComposerFileWriter::class, $this->writer);
        $this->writer->addRequire('vendor/updated', '1.0')->addRequire('vendor/removed', '1.0')->write(true);
        $this->writer->addRequire('vendor/retained', '3.0')->write();

        $command = new class($this->operator, $this->handler, app(PluginProvider::class)) extends PluginCommand
        {
            protected $signature = 'test:plugin-operation {action}';

            public function handle(): void
            {
                if ($this->argument('action') === 'compose') {
                    $this->composerUpdate(['vendor/added']);

                    return;
                }

                $this->startPlugin(function (Operator $operator) {
                    if ($this->argument('action') === 'replace') {
                        // 작업 만료 후 다른 명령이 잠금을 획득하고 공유 객체가 다시 로드된다.
                        $other = new Operator(storage_path('operations.json'));
                        $other->expiresAt('2000-01-01 00:00:00');
                        $other->unlock();
                        $other->setCoreMode()->log('logs/core.log');
                        $other->lock();
                        $operator->load();
                        $this->composerUpdate(['vendor/added']);

                        return;
                    }

                    if ($this->argument('action') === 'prepare') {
                        $this->updatePackages('install', [
                            [
                                'name' => 'vendor/added',
                                'version' => '1.0',
                            ],
                        ]);

                        return;
                    }

                    $this->writeRequire('install', [
                        [
                            'name' => 'vendor/added',
                            'version' => '1.0',
                        ],
                    ]);
                    $this->writeRequire('update', [
                        [
                            'name' => 'vendor/updated',
                            'version' => '2.0',
                        ],
                    ]);
                    $this->writeRequire('uninstall', [['name' => 'vendor/removed']]);
                    $this->applyRequire($operator->getOperation());
                });
            }

            protected function clearCache(bool $exceptProxy = false): int
            {
                return app('cache')->store('array')->flush() ? self::SUCCESS : self::FAILURE;
            }

            protected function prepareComposer(): void
            {
                // 실제 패키지 변경 직전에 실패시켜 종료 코드와 설정 복구를 확인한다.
                throw new RuntimeException('Composer preparation failed.', 17);
            }
        };
        $command->setLaravel($this->app);
        $this->command = new CommandTester($command);
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->storage);
        (new Filesystem)->deleteDirectory($this->directory);
        parent::tearDown();
    }

    private function createUninstallFixture(string $id): void
    {
        $path = plugins_path($id);
        mkdir($path);
        file_put_contents($path.'/composer.json', json_encode([
            'name' => 'vendor/'.$id,
            'version' => '1.0',
        ], JSON_THROW_ON_ERROR));
        file_put_contents(
            $path.'/plugin.php',
            '<?php class XeUninstall'.ucfirst(
                $id,
            ).' extends \\Xpressengine\\Plugin\\AbstractPlugin { public function boot() {} }',
        );
    }
}
