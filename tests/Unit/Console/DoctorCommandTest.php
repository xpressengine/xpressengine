<?php

/**
 * Class DoctorCommandTest
 *
 * @category    Tests
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Console;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Process\Process;
use Xpressengine\Foundation\Operator;

/**
 * Class DoctorCommandTest
 *
 * @category    Tests
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DoctorCommandTest extends TestCase
{
    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = sys_get_temp_dir().'/xe-doctor-'.bin2hex(random_bytes(8));
        mkdir($this->storage.'/app', 0700, true);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->storage);

        parent::tearDown();
    }

    public function test_checks_extensions_even_when_db_is_skipped(): void
    {
        $process = $this->runPhp('artisan', 'xe:doctor', '--no-database', '--json');

        $this->assertSame(
            Command::SUCCESS,
            $process->getExitCode(),
            $process->getErrorOutput(),
        );

        $report = json_decode(
            $process->getOutput(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $statuses = array_column($report['checks'], 'status', 'name');

        $this->assertSame('skipped', $statuses['Database connection']);
        $this->assertSame('ok', $statuses['Operation']);
        $this->assertFileDoesNotExist($this->storage.'/app/operations.json');
        $this->assertSame('ok', $statuses['PHP extension: bcmath']);
        $this->assertSame('ok', $statuses['PHP extension: simplexml']);
    }

    public function test_missing_math_extension_skips_db_connection(): void
    {
        $script = <<<'PHP'
            namespace Xpressengine\Doctor\Diagnostics;
            function extension_loaded(string $name): bool
            {
                return $name !== 'bcmath' && \extension_loaded($name);
            }
            require 'artisan';
            PHP;

        $process = $this->runPhp(
            '-r',
            $script,
            '--',
            'xe:doctor',
            '--no-database',
            '--json',
        );

        $this->assertSame(
            Command::FAILURE,
            $process->getExitCode(),
            $process->getErrorOutput(),
        );

        $report = json_decode(
            $process->getOutput(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $checks = array_column($report['checks'], null, 'name');

        $this->assertSame('error', $checks['PHP extension: bcmath']['status']);
        $this->assertStringContainsString(
            'bcmath',
            $checks['PHP extension: bcmath']['recommendation'],
        );
        $this->assertSame('skipped', $checks['Database connection']['status']);
    }

    public function test_distinguishes_disk_space_errors(): void
    {
        $script = <<<'PHP'
            namespace Xpressengine\Doctor\Diagnostics;
            function disk_free_space(string $path): float
            {
                return 150 * 1024 * 1024 - (int) ($path === realpath(sys_get_temp_dir()));
            }
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            $workspace = sys_get_temp_dir().'/xe-workspace-'.bin2hex(random_bytes(8));
            $report = $app->make(Doctor::class)->inspect(
                checkDatabase: false,
                checkDiskSpace: true,
                additionalDiskPaths: [$workspace.'/archive', $workspace.'/unpack'],
            );
            echo json_encode($report->toArray(), JSON_THROW_ON_ERROR);
            PHP;

        $process = $this->runPhp('-r', $script);

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());

        $report = json_decode(
            $process->getOutput(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $disks = array_filter(
            $report['checks'],
            static fn ($check) => $check['name'] === 'Disk free space',
        );

        $statuses = [];

        foreach ($disks as $disk) {
            $statuses[$disk['context']['path']] = $disk['status'];
        }

        $this->assertCount(2, $disks);

        $this->assertSame('ok', $statuses[realpath(dirname(__DIR__, 3))]);
        $this->assertSame('error', $statuses[realpath(sys_get_temp_dir())]);
    }

    public function test_recovery_waits_for_expired_worker_exit(): void
    {
        $path = $this->storage.'/app/operations.json';
        $operator = new Operator($path);
        $operator
            ->setPluginMode()
            ->expiresAt('2000-01-01 00:00:00')
            ->lastError('private failure details');

        $lease = $operator->startProcess();

        try {
            $operator->lock();
            $original = file_get_contents($path);
            $check = $this->operationCheck();

            $this->assertSame('warning', $check['status']);
            $this->assertSame('expired', $check['context']['status']);
            $this->assertSame('running', $check['context']['process']);
            $this->assertStringContainsString('xe:operation:status', $check['recommendation']);
            $this->assertStringContainsString('xe:operation:log', $check['recommendation']);
            $this->assertStringNotContainsString('xe:operation:reset', $check['recommendation']);
        } finally {
            fclose($lease);
        }

        $id = $operator->getId();
        $table = $this->runPhp(
            'artisan',
            'xe:doctor',
            '--no-database',
            '--fail-on-warning',
        );

        $this->assertSame(Command::FAILURE, $table->getExitCode());
        $this->assertStringContainsString(
            'php artisan xe:operation:reset '.$id,
            $table->getOutput(),
        );
        $this->assertStringNotContainsString('private failure details', $table->getOutput());
        $this->assertSame($original, file_get_contents($path));
        $this->assertSame([], glob($path.'.recovery-*'));

        $operator->recover($id);
        $check = $this->operationCheck();

        $this->assertSame('ok', $check['status']);
        $this->assertNull($check['recommendation']);
    }

    public function test_reports_live_failed_and_unknown_operations(): void
    {
        $operator = new Operator($this->storage.'/app/operations.json');
        $operator->setPluginMode()->expiresAt(date(DATE_ATOM, time() + 3_600));
        $lease = $operator->startProcess();

        try {
            $operator->lock();

            $this->assertSame('ok', $this->operationCheck()['status']);

            $operator->failed();
            $operator->save();
        } finally {
            fclose($lease);
        }

        $check = $this->operationCheck();

        $this->assertSame('warning', $check['status']);
        $this->assertStringContainsString(
            'xe:operation:reset '.$operator->getId(),
            $check['recommendation'],
        );

        unlink($this->storage.'/app/.operation-'.$operator->getId().'.lock');
        $check = $this->operationCheck();

        $this->assertSame('warning', $check['status']);
        $this->assertSame('unknown', $check['context']['process']);
        $this->assertStringNotContainsString('xe:operation:reset', $check['recommendation']);
    }

    public function test_reports_corrupt_state_without_mutation(): void
    {
        $path = $this->storage.'/app/operations.json';
        file_put_contents($path, '{"lock":');
        $check = $this->operationCheck(Command::FAILURE);

        $this->assertSame('error', $check['status']);
        $this->assertStringContainsString('xe:operation:status', $check['recommendation']);
        $this->assertStringNotContainsString('xe:operation:reset', $check['recommendation']);
        $this->assertSame('{"lock":', file_get_contents($path));
    }

    private function operationCheck(int $exitCode = Command::SUCCESS): array
    {
        $process = $this->runPhp('artisan', 'xe:doctor', '--no-database', '--json');

        $this->assertSame(
            $exitCode,
            $process->getExitCode(),
            $process->getErrorOutput(),
        );

        $report = json_decode(
            $process->getOutput(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        return array_column($report['checks'], null, 'name')['Operation'];
    }

    private function runPhp(string ...$arguments): Process
    {
        $process = new Process(
            [PHP_BINARY, ...$arguments],
            dirname(__DIR__, 3),
            [
                'APP_ENV' => 'testing',
                'LARAVEL_STORAGE_PATH' => $this->storage,
            ],
        );

        $process->run();

        return $process;
    }
}
