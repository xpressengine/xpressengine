<?php

/**
 * Class DoctorCommandTest
 *
 * @category    Tests
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit\Console;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Process\Process;

final class DoctorCommandTest extends TestCase
{
    public function test_skipping_the_database_still_checks_php_extensions(): void
    {
        $process = $this->runPhp('artisan', 'xe:doctor', '--no-database', '--json');

        $this->assertSame(
            Command::SUCCESS,
            $process->getExitCode(),
            $process->getErrorOutput()
        );

        $report = json_decode(
            $process->getOutput(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $statuses = array_column($report['checks'], 'status', 'name');

        $this->assertSame('skipped', $statuses['Database connection']);
        $this->assertSame('ok', $statuses['PHP extension: bcmath']);
        $this->assertSame('ok', $statuses['PHP extension: simplexml']);
    }

    public function test_missing_math_extension_fails_without_a_connection_attempt(): void
    {
        $script = <<<'PHP'
            namespace Xpressengine\Doctor\Diagnostics;
            function extension_loaded(string $name): bool
            {
                return $name !== 'bcmath' && \extension_loaded($name);
            }
            require 'artisan';
            PHP;

        $process = $this->runPhp('-r', $script, '--', 'xe:doctor', '--no-database', '--json');

        $this->assertSame(
            Command::FAILURE,
            $process->getExitCode(),
            $process->getErrorOutput()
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

    public function test_release_and_project_space_errors_are_distinct(): void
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

    private function runPhp(string ...$arguments): Process
    {
        $process = new Process(
            [PHP_BINARY, ...$arguments],
            dirname(__DIR__, 3),
            ['APP_ENV' => 'testing'],
        );
        $process->run();

        return $process;
    }
}
