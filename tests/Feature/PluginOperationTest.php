<?php

namespace Tests\Feature;

use App\Console\Commands\Plugin\PluginCommand;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginScanner;

class PluginOperationTest extends TestCase
{
    private string $storage;
    private string $directory;
    private Operator $operator;
    private ComposerFileWriter $writer;
    private CommandTester $command;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = $this->app->storagePath();
        $this->directory = sys_get_temp_dir().'/xe-plugin-command-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/logs', 0700, true);
        $this->app->useStoragePath($this->directory);
        $this->operator = new Operator(storage_path('operations.json'));
        $this->writer = new ComposerFileWriter(storage_path('composer.plugins.json'), app(PluginScanner::class));
        $this->app->instance(ComposerFileWriter::class, $this->writer);
        $this->writer->addRequire('vendor/updated', '1.0')->addRequire('vendor/removed', '1.0')->write(true);
        $this->writer->addRequire('vendor/retained', '3.0')->write();

        $command = new class($this->operator, app(PluginHandler::class), app(PluginProvider::class)) extends PluginCommand {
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

                    $this->writeRequire('install', [['name' => 'vendor/added', 'version' => '1.0']]);
                    $this->writeRequire('update', [['name' => 'vendor/updated', 'version' => '2.0']]);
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
        (new Filesystem())->deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function testMissingOrWrongOperationCannotRollBackAnotherCommandsConfiguration(): void
    {
        $original = file_get_contents($this->writer->getPath());
        $this->assertSame(1, $this->command->execute(['action' => 'compose']));
        $this->assertFileDoesNotExist(storage_path('operations.json'));
        $this->assertSame($original, file_get_contents($this->writer->getPath()));

        foreach (['setCoreMode', 'setPrivateMode'] as $mode) {
            $this->operator->$mode(false)->save();
            $queued = file_get_contents(storage_path('operations.json'));
            $this->assertSame(1, $this->command->execute(['action' => 'compose']));
            $this->assertSame($queued, file_get_contents(storage_path('operations.json')));
            $this->assertSame($original, file_get_contents($this->writer->getPath()));
        }

        $this->operator->setPluginMode()->install('vendor/added', '1.0');
        $this->operator->save();
        $this->assertSame(17, $this->command->execute(['action' => 'compose']));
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
            'vendor/updated' => '2.0', 'vendor/retained' => '>=3.0', 'vendor/added' => '1.0',
        ], $this->writer->get('require'));
    }
}
