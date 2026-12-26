<?php

/**
 * Class CoreUpdateLockTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Console\Commands\Cache\ClearCacheCommand;
use App\Console\Commands\Operation\OperationResetCommand;
use App\Console\Commands\XeUpdateCommand;
use Illuminate\Console\Application as Artisan;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Foundation\CoreUpdateRecovery;
use Xpressengine\Foundation\Operator;

/**
 * Class CoreUpdateLockTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CoreUpdateLockTest extends TestCase
{
    private string $originalStoragePath;

    private string $projectPath;

    private string $operationDirectory;

    private Operator $operator;

    private CoreUpdateRecovery $recovery;

    /** @var resource|null */
    private $workerLease;

    /** @var resource|null */
    private $updateLock;

    /**
     * 실행 중인 업데이트의 vendor 교체에 복구 절차가 개입하지 않는지 확인한다.
     */
    public function test_active_update_prevents_vendor_restoration(): void
    {
        $this->startVendorSwap();

        $this->recovery->restoreMissingVendor();

        self::assertDirectoryDoesNotExist($this->projectPath.'/vendor');
        self::assertFalse($this->operator->status()['recoverable']);
    }

    /**
     * 잠금 소유자가 다르면 백업과 작업 잠금이 유지되어야 한다.
     */
    public function test_foreign_lock_blocks_vendor_restore(): void
    {
        $this->interruptVendorSwap();

        file_put_contents($this->updateLockPath(), str_repeat('0', 32));

        $this->recovery->restoreMissingVendor();

        self::assertDirectoryDoesNotExist($this->projectPath.'/vendor');
        self::assertFileExists($this->projectPath.'/vendor-old/autoload.php');
        self::assertTrue($this->operator->isLocked());
    }

    /**
     * 부팅에 필요한 자동 로더만 복원하고 작업 잠금은 유지한다.
     */
    public function test_swap_recovery_restores_boot_and_keeps_lock(): void
    {
        $this->interruptVendorSwap();

        $this->recovery->restoreMissingVendor();

        self::assertStringEqualsFile(
            $this->projectPath.'/vendor/autoload.php',
            'original loader',
        );

        $status = $this->operator->status();

        self::assertSame('interrupted', $status['status']);
        self::assertSame('ended', $status['process']);
        self::assertTrue($status['locked']);
        self::assertTrue($status['recoverable']);
    }

    /**
     * 명시적 복구가 원래 잠금 파일을 복원하고 다른 작업 공간은 보존하는지 확인한다.
     */
    public function test_restores_lock_and_cleans_only_own_workspace(): void
    {
        $this->interruptVendorSwap();
        $this->recovery->restoreMissingVendor();

        $ownerId = $this->operator->getId();
        $unrelatedWorkspace = $this->operationDirectory.'/update-unrelated';
        mkdir($unrelatedWorkspace);

        $this->operator->recover($ownerId);

        self::assertFalse($this->operator->isLocked());
        self::assertStringEqualsFile($this->projectPath.'/composer.lock', 'original lock');
        self::assertDirectoryDoesNotExist($this->projectPath.'/vendor-new');

        self::assertDirectoryDoesNotExist($this->operationDirectory.'/update-'.$ownerId);
        self::assertDirectoryExists($unrelatedWorkspace);
    }

    /**
     * 작업이 만료되어도 업데이트 잠금이 남아 있으면 중복 실행을 차단한다.
     */
    public function test_active_update_lock_blocks_a_second_update(): void
    {
        $this->startExpiredUpdate();
        $this->acquireUpdateLock();

        $this->assertUpdateRejected('Another core update');

        self::assertTrue($this->operator->isLocked());
    }

    /**
     * 만료된 작업을 복구한 뒤에만 새 업데이트의 버전 검증을 진행한다.
     */
    public function test_expired_update_needs_recovery_before_retry(): void
    {
        $this->startExpiredUpdate();

        $this->assertUpdateRejected('xe:operation:status');
        self::assertTrue($this->operator->isLocked());

        $this->resetCurrentOperation();

        self::assertFalse($this->operator->isLocked());

        $this->assertUpdateRejected(
            '--skip-download requires',
            version: '99.0.0',
        );
        $this->assertUpdateRejected('Cannot update without a recorded installed version.');
        self::assertFalse($this->operator->isLocked());
    }

    public function test_migrations_only_rejects_release_options_and_uninstalled_sites(): void
    {
        $tester = $this->command(XeUpdateCommand::class);
        $options = ['--migrations-only' => true];

        foreach ([['version' => '99.0.0'], ['--skip-download' => true], ['--skip-composer' => true]] as $extra) {
            self::assertSame(2, $tester->execute($options + $extra));
            self::assertStringContainsString('cannot be combined', $tester->getDisplay());
        }

        self::assertSame(1, $tester->execute($options));
        self::assertStringContainsString('without a recorded installed version', $tester->getDisplay());
        self::assertFalse($this->operator->isLocked());
    }

    public function test_migrations_only_leaves_queued_and_active_updates_alone(): void
    {
        $this->operator->setCoreMode(false)->save();
        $id = $this->operator->getId();
        $tester = $this->command(XeUpdateCommand::class);
        $options = ['--migrations-only' => true];
        self::assertSame(1, $tester->execute($options));
        self::assertStringContainsString('queued', $tester->getDisplay());
        $this->operator->load();
        self::assertSame($id, $this->operator->getId());
        self::assertTrue($this->operator->isReady());

        $this->acquireUpdateLock();
        self::assertSame(1, $tester->execute($options));
        self::assertStringContainsString('Another core update', $tester->getDisplay());
    }

    public function test_migrations_only_releases_failed_lock_and_skips_completed_changes(): void
    {
        $base = base_path();
        $files = $this->app['files'];

        foreach (['migrations', 'vendor', 'bootstrap/cache', 'config/testing'] as $path) {
            $files->ensureDirectoryExists($this->projectPath.'/'.$path);
        }
        copy(base_path('migrations/RoutingMigration.php'), $this->projectPath.'/migrations/RoutingMigration.php');
        symlink(base_path('vendor/autoload.php'), $this->projectPath.'/vendor/autoload.php');
        file_put_contents($this->operationDirectory.'/installed', '3.1.3');
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.stores.file.driver' => 'array',
            'cache.stores.schema.driver' => 'array',
        ]);
        Schema::clearResolvedInstance('db.schema');
        $command = $this->app->make(XeUpdateCommand::class);
        $console = new Artisan($this->app, $this->app['events'], 'test');
        $console->addCommand($this->app->make(ClearCacheCommand::class));
        $console->addCommand($command);
        $tester = new CommandTester($command);
        $options = ['--migrations-only' => true];
        $this->app->setBasePath($this->projectPath);

        try {
            // The index cannot be created until the missing table has been restored.
            self::assertNotSame(0, $tester->execute($options));
            self::assertStringContainsString('instance_route', $tester->getDisplay());
            self::assertFalse($this->operator->isLocked());
            Schema::create('instance_route', static fn ($table) => $table->string('url'));

            self::assertSame(0, $tester->execute($options), $tester->getDisplay());
            self::assertTrue(Schema::hasIndex('instance_route', ['url']));
            self::assertSame(0, $tester->execute($options), $tester->getDisplay());
            self::assertStringContainsString('[skipped]', $tester->getDisplay());
            self::assertFalse($this->operator->isLocked());
            self::assertStringEqualsFile($this->operationDirectory.'/installed', '3.1.3');
            self::assertFileDoesNotExist($this->projectPath.'/composer.lock');
        } finally {
            $this->app->setBasePath($base);
        }
    }

    /**
     * 테스트마다 프로젝트와 저장 경로를 격리하고 복구 서비스를 연결한다.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->originalStoragePath = $this->app->storagePath();
        $this->projectPath = sys_get_temp_dir().'/xe-core-lock-'.bin2hex(random_bytes(8));
        $storagePath = $this->projectPath.'/storage';
        $this->operationDirectory = $storagePath.'/app';

        mkdir(
            $this->operationDirectory,
            permissions: 0700,
            recursive: true,
        );

        mkdir(
            $storagePath.'/logs',
            permissions: 0700,
        );

        $this->app->useStoragePath($storagePath);

        $this->recovery = new CoreUpdateRecovery($this->projectPath, $this->operationDirectory);
        $this->operator = new Operator(
            $this->operationDirectory.'/operations.json',
            $this->recovery,
        );

        $this->app->instance(Operator::class, $this->operator);
    }

    /**
     * 파일 잠금을 해제하고 원래 저장 경로를 복원한다.
     */
    protected function tearDown(): void
    {
        $this->stopWorker();
        $this->app->useStoragePath($this->originalStoragePath);
        app('files')->deleteDirectory($this->projectPath);

        parent::tearDown();
    }

    /**
     * vendor 교체 도중 작업자가 종료된 상태를 만든다.
     */
    private function interruptVendorSwap(): void
    {
        $this->startVendorSwap();
        $this->stopWorker();
    }

    /**
     * 기존 vendor를 백업하고 새 vendor를 적용하기 직전의 파일 배치를 만든다.
     */
    private function startVendorSwap(): void
    {
        $this->operator->setCoreMode();
        $this->startWorker();
        $this->acquireUpdateLock();

        // 기존 vendor를 옮긴 직후, 새 vendor를 적용하기 전의 상태다.
        $workspace = $this->operationDirectory.'/update-'.$this->operator->getId();

        mkdir($workspace);
        mkdir($this->projectPath.'/vendor-old');
        mkdir($this->projectPath.'/vendor-new');

        file_put_contents($this->projectPath.'/vendor-old/autoload.php', 'original loader');
        file_put_contents($this->projectPath.'/composer.lock', 'new lock');
        file_put_contents($workspace.'/previous.lock', 'original lock');
    }

    /**
     * 만료된 작업 기록만 남기고 작업자 잠금을 해제한다.
     */
    private function startExpiredUpdate(): void
    {
        $this->operator->setCoreMode()->expiresAt('2000-01-01 00:00:00');
        $this->startWorker();
        $this->stopWorker();
    }

    /**
     * 프로세스 잠금을 유지한 채 작업 상태를 잠근다.
     */
    private function startWorker(): void
    {
        $this->workerLease = $this->operator->startProcess();
        $this->operator->lock();
    }

    /**
     * 격리된 테스트 프로젝트의 코어 업데이트 잠금 경로를 반환한다.
     */
    private function updateLockPath(): string
    {
        return $this->operationDirectory.'/core-update.lock';
    }

    /**
     * 현재 작업 ID를 기록하고 배타적 업데이트 잠금을 유지한다.
     */
    private function acquireUpdateLock(): void
    {
        $this->updateLock = fopen($this->updateLockPath(), 'w+');

        self::assertTrue(flock($this->updateLock, LOCK_EX | LOCK_NB));

        fwrite($this->updateLock, $this->operator->getId());
        fflush($this->updateLock);
    }

    /**
     * 작업 기록은 그대로 두고 작업자가 보유한 파일 잠금만 해제한다.
     */
    private function stopWorker(): void
    {
        foreach ([$this->workerLease, $this->updateLock] as $handle) {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        $this->workerLease = null;
        $this->updateLock = null;
    }

    /**
     * @param class-string<\Illuminate\Console\Command> $class
     */
    private function command(string $class): CommandTester
    {
        $command = $this->app->make($class);
        $command->setLaravel($this->app);

        return new CommandTester($command);
    }

    /**
     * 현재 소유자 ID로 확인 질문을 생략하고 복구 명령을 실행한다.
     */
    private function resetCurrentOperation(): void
    {
        $tester = $this->command(OperationResetCommand::class);

        $exitCode = $tester->execute([
            'id' => $this->operator->getId(),
            '--force' => true,
        ]);

        self::assertSame(0, $exitCode, $tester->getDisplay());
    }

    /**
     * 실제 파일 교체 전에 업데이트가 지정한 사유로 거부되는지 확인한다.
     */
    private function assertUpdateRejected(string $message, ?string $version = null): void
    {
        $tester = $this->command(XeUpdateCommand::class);

        // 버전 검증에서 중단해 실제 프로젝트와 DB를 변경하지 않는다.
        $exitCode = $tester->execute([
            'version' => $version,
            '--skip-download' => true,
        ]);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString($message, $tester->getDisplay());
    }
}
