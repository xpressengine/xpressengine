<?php

/**
 * Class PluginOperationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Console\Commands\Plugin\PluginOperationCommand;
use App\Console\Commands\Plugin\PluginUninstall;
use App\Console\Commands\Plugin\Scaffolds\PluginMake;
use App\Console\Commands\Plugin\Scaffolds\SkinMake;
use App\Console\Commands\Plugin\Scaffolds\ThemeMake;
use App\Console\Kernel as ConsoleKernel;
use App\Http\Controllers\ArtisanBackgroundHelper;
use App\Http\Controllers\Plugin\PluginManageController;
use App\Http\Requests\Plugin\MakeSkinRequest;
use App\Http\Requests\Plugin\MakeThemeRequest;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Assert;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\PluginSandboxTestCase;
use Xpressengine\Foundation\Operations\PluginOperation;
use Xpressengine\Foundation\Operator;
use Xpressengine\Http\Request;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginScanner;

/**
 * Class PluginOperationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginOperationTest extends PluginSandboxTestCase
{
    private CommandTester $command;

    public function test_worker_keeps_lease_and_masks_failure(): void
    {
        $command = new class(
            $this->operator,
            $this->handler,
            app(PluginProvider::class),
        ) extends PluginOperationCommand
        {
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

        Carbon::withTestNow('2026-04-01 12:00:00', function () use ($tester) {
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
        $this->assertStringContainsString(
            'private-plugin-token',
            file_get_contents(storage_path($status['log_path'])),
        );
        $this->assertStringNotContainsString(
            'private-plugin-token',
            $this->operator->readLog($status['id'])['text'],
        );
    }

    public function test_failed_theme_and_skin_commands_report_danger(): void
    {
        /** @var ConsoleKernel $kernel */
        $kernel = $this->app->make(Kernel::class);
        $controller = new PluginManageController($this->operator);
        $session = $this->app->make('session.store');

        foreach ([
            'makeTheme' => [
                ThemeMake::class,
                MakeThemeRequest::class,
            ],
            'makeSkin' => [
                SkinMake::class,
                MakeSkinRequest::class,
            ],
        ] as $action => [$class, $requestClass]) {
            $kernel->registerCommand(
                new $class(
                    app('files'),
                    $this->operator,
                    $this->handler,
                    app(PluginProvider::class),
                ),
            );

            $session->forget('alert');

            $request = $requestClass::createFrom(Request::create(
                '/settings/plugins/make',
                'POST',
                [
                    'plugin' => 'missing',
                    'name' => 'Example',
                    'target' => 'widget/test',
                ],
            ));

            $request->setContainer(app())->validateResolved();

            $response = $controller->$action($request);

            $this->assertSame(302, $response->getStatusCode());
            $this->assertStringContainsString('Plugin[missing] not found.', $kernel->output());

            $this->assertSame(
                [
                    'type' => 'danger',
                    'message' => xe_trans('xe::failed'),
                ],
                $session->get('alert'),
            );

            $this->assertDirectoryDoesNotExist(plugins_path('missing'));
        }
    }

    public function test_slow_or_failed_launch_blocks_replacement(): void
    {
        $launcher = new class
        {
            use ArtisanBackgroundHelper {
                runArtisanOperation as public queue;
            }

            public array $parameters;

            public Closure $callback;

            public function runArtisan(
                string $command,
                array $parameters = [],
                ?callable $callback = null,
            ): void {
                $this->parameters = $parameters;
                $this->callback = $callback;
            }
        };

        $launcher->queue(
            $this->operator->setPluginMode(false),
            'test:plugin-operation',
            ['action' => 'apply'],
        );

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

        $launcher->queue(
            $other->setPluginMode(false),
            'test:plugin-operation',
            ['action' => 'apply'],
        );

        ($launcher->callback)(124);

        $other->load();

        $this->assertTrue($other->isFailed());
        $this->assertFalse($other->isLocked());
        $this->assertStringContainsString(
            'exit 124',
            file_get_contents(storage_path($other->getLogFile())),
        );
    }

    public function test_make_cleanup_respects_success_and_ownership(): void
    {
        $command = new class(app('files'), $this->operator, $this->handler, app(
            PluginProvider::class,
        )) extends PluginMake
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
                $writer = new ComposerFileWriter(
                    $this->resolveComposerFileWriter()->getPath(),
                    app(PluginScanner::class),
                );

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

            $this->assertSame(
                '*',
                $this->writer->get('require.xpressengine-plugin/boundary'),
            );

            $this->assertSame(1, $tester->execute($input));
            $this->assertStringContainsString('already exists', $tester->getDisplay());
            $this->assertFileExists($link.'/plugin.php');

            $command->stage = 'takeover';

            $this->assertNotSame(0, $tester->execute([
                'name' => 'takeover',
                'vendor' => 'Example',
            ]));
            $this->assertSame(
                $command->nextState,
                file_get_contents(storage_path('operations.json')),
            );
            $this->assertSame(
                $command->nextConfig,
                file_get_contents($this->writer->getPath()),
            );
            $this->assertFileExists(storage_path('privates/takeover/plugin.php'));
        });
    }

    public function test_production_updates_exclude_dev_packages(): void
    {
        $command = new class($this->operator, $this->handler, app(PluginProvider::class)) extends PluginOperationCommand
        {
            protected $signature = 'test:plugin-composer {action} {version}';

            public function handle(): void
            {
                $this->startPlugin(fn () => $this->updateComposerPackages(
                    $this->argument('action'),
                    [
                        [
                            'name' => 'vendor/plugin',
                            'version' => $this->argument('version'),
                        ],
                    ],
                ));
            }

            protected function clearCache(bool $exceptProxy = false): int
            {
                return app('cache')->store('array')->flush() ? self::SUCCESS : self::FAILURE;
            }

            public function prepareComposer(): void
            {
                // 격리된 프로젝트에서는 플러그인 요구사항 파일을 루트 매니페스트로 사용한다.
                copy(
                    $this->resolveComposerFileWriter()
                        ->getPath(),
                    storage_path('composer.json'),
                );
            }

            public function runComposer($inputs, $skipPlugin = false, $output = null): int
            {
                $inputs['--working-dir'] = storage_path();

                return parent::runComposer($inputs, $skipPlugin, $output);
            }
        };

        $command->setLaravel($this->app);
        $tester = new CommandTester($command);

        file_put_contents($this->writer->getPath(), json_encode(
            [
                'name' => 'xe/plugin-test',
                'repositories' => [
                    [
                        'packagist.org' => false,
                    ],
                    [
                        'type' => 'package',
                        'package' => [
                            [
                                'name' => 'vendor/plugin',
                                'version' => '1.0',
                                'type' => 'metapackage',
                            ],
                            [
                                'name' => 'vendor/plugin',
                                'version' => '2.0',
                                'type' => 'metapackage',
                            ],
                            [
                                'name' => 'vendor/dev-only',
                                'version' => '1.0',
                                'type' => 'metapackage',
                            ],
                        ],
                    ],
                ],
                'require-dev' => [
                    'vendor/dev-only' => '1.0',
                ],
            ],
            JSON_THROW_ON_ERROR,
        ));

        $command->prepareComposer();

        $this->assertSame(
            0,
            $command->runComposer(['command' => 'install', '--no-dev' => true]),
        );

        foreach ([
            [
                'production',
                'install',
                '1.0',
            ],
            [
                'production',
                'update',
                '2.0',
            ],
            [
                'production',
                'uninstall',
                '*',
            ],
            [
                'local',
                'install',
                '1.0',
            ],
            [
                'testing',
                'update',
                '2.0',
            ],
        ] as [$environment, $action, $version]) {
            $this->app['env'] = $environment;
            $code = $tester->execute(['action' => $action, 'version' => $version]);

            $this->assertSame(0, $code, $tester->getDisplay());

            $installed = json_decode(
                file_get_contents(storage_path('vendor/composer/installed.json')),
                true,
                flags: JSON_THROW_ON_ERROR,
            );

            $versions = array_column($installed['packages'], 'version', 'name');

            $this->assertSame(
                $action === 'uninstall' ? null : $version,
                $versions['vendor/plugin'] ?? null,
            );
            $this->assertSame(
                $environment !== 'production',
                isset($versions['vendor/dev-only']),
            );
            $this->assertSame(
                $environment === 'production',
                str_contains($tester->getDisplay(), '--no-dev'),
            );
        }
    }

    public function test_uninstall_must_remove_all_packages(): void
    {
        $this->createPluginFixture('retained');
        $this->createPluginFixture('removed');

        $command = new class($this->operator, $this->handler, app(
            PluginProvider::class,
        ), app(Filesystem::class)) extends PluginUninstall
        {
            public array $removed = [];

            protected function clearCache(bool $exceptProxy = false): int
            {
                return app('cache')->store('array')->flush() ? self::SUCCESS : self::FAILURE;
            }

            protected function updateComposerPackages(string $action, array $data): void
            {
                $this->writeRequire($action, $data);
                $this->operator->setResult(['uninstalled' => $this->removed], []);
            }
        };

        $command->setLaravel($this->app);
        $tester = new CommandTester($command);
        $options = ['interactive' => false];

        $this->assertSame(1, $tester->execute(
            [
                'plugin' => [
                    'retained',
                ],
            ],
            $options,
        ));
        $this->assertStringContainsString('Uninstall failed.', $tester->getDisplay());

        $this->operator->load();

        $this->assertTrue($this->operator->isFailed());
        $this->assertFalse($this->operator->isLocked());

        $command->removed = ['vendor/removed' => '1.0'];

        $this->assertSame(1, $tester->execute(
            [
                'plugin' => [
                    'retained',
                    'removed',
                ],
            ],
            $options,
        ));
        $this->assertStringContainsString(
            'Could not remove vendor/retained',
            $tester->getDisplay(),
        );

        $this->operator->load();

        $this->assertTrue($this->operator->isFailed());
        $this->assertSame($command->removed, $this->operator->getChanged()['uninstalled']);

        $this->assertSame(
            0,
            $tester->execute(
                [
                    'plugin' => [
                        'removed',
                    ],
                ],
                $options,
            ),
            $tester->getDisplay(),
        );

        $this->operator->load();

        $this->assertTrue($this->operator->isSucceed());
        $this->assertFalse($this->operator->isLocked());
    }

    public function test_invalid_jobs_cannot_undo_other_commands(): void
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

    public function test_replacement_lock_allows_retry_after_failure(): void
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

        $this->assertSame(
            [
                'vendor/updated' => '2.0',
                'vendor/retained' => '>=3.0',
                'vendor/added' => '1.0',
            ],
            $this->writer->get('require'),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $command = new class(
            $this->operator,
            $this->handler,
            app(PluginProvider::class),
        ) extends PluginOperationCommand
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
                        $this->updateComposerPackages(
                            'install',
                            [
                                [
                                    'name' => 'vendor/added',
                                    'version' => '1.0',
                                ],
                            ],
                        );

                        return;
                    }

                    $this->writeRequire(
                        'install',
                        [
                            [
                                'name' => 'vendor/added',
                                'version' => '1.0',
                            ],
                        ],
                    );

                    $this->writeRequire(
                        'update',
                        [
                            [
                                'name' => 'vendor/updated',
                                'version' => '2.0',
                            ],
                        ],
                    );

                    $this->writeRequire(
                        'uninstall',
                        [
                            [
                                'name' => 'vendor/removed',
                            ],
                        ],
                    );

                    $operation = $operator->getOperation();

                    Assert::assertInstanceOf(PluginOperation::class, $operation);

                    $this->applyRequire($operation);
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
}
