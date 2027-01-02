<?php

/**
 * Class OperatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Foundation;

use FilesystemIterator;
use JsonException;
use LogicException;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Xpressengine\Foundation\Operator;

/**
 * Class OperatorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class OperatorTest extends TestCase
{
    private $path;

    public function test_unavailable_returns_null_and_keeps_mode(): void
    {
        $operator = new Operator(
            operationFilePath: $this->path,
        );

        $operator->setPrivateMode(
            runFlagOrLogFile: 'logs/private.log',
            legacyRunFlag: false,
        );

        $this->assertNull($operator->getVersion());
        $this->assertTrue($operator->isReady());
        $this->assertSame('logs/private.log', $operator->getLogFile());
    }

    public function test_unlock_without_operation_keeps_lock(): void
    {
        file_put_contents($this->path, '{"lock":true}');

        $operator = new Operator($this->path);

        try {
            $this->expectException(LogicException::class);

            $operator->unlock();
        } finally {
            $this->assertTrue($operator->isLocked());
            $this->assertSame('{"lock":true}', file_get_contents($this->path));
        }
    }

    public function test_live_process_blocks_expiry_recovery(): void
    {
        $operator = new Operator($this->path);
        $operator->setPluginMode()->expiresAt('2000-01-01 00:00:00');
        $lease = $operator->startProcess();

        $operator->lock();

        $original = file_get_contents($this->path);

        try {
            $status = (new Operator($this->path))->status();

            $this->assertSame('expired', $status['status']);
            $this->assertSame('running', $status['process']);
            $this->assertFalse($status['recoverable']);
            $this->assertSame($original, file_get_contents($this->path));

            try {
                (new Operator($this->path))->recover($status['id']);

                $this->fail('A live process was recovered.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('still running', $e->getMessage());
                $this->assertSame($original, file_get_contents($this->path));
            }
        } finally {
            fclose($lease);
        }
    }

    public function test_replaced_lease_leaves_process_unknown(): void
    {
        $operator = new Operator($this->path);
        $operator->setPluginMode()->expiresAt('2000-01-01 00:00:00');
        $lease = $operator->startProcess();

        $operator->lock();

        $original = file_get_contents($this->path);
        $path = glob(dirname($this->path).'/.operation-*.lock')[0];
        rename($path, $path.'.held');

        file_put_contents($path, $operator->getId());

        try {
            $status = (new Operator($this->path))->status();

            $this->assertSame('unknown', $status['process']);
            $this->assertFalse($status['recoverable']);

            try {
                (new Operator($this->path))->recover(
                    $operator->getId(),
                );

                $this->fail('A replacement lease bypassed process ownership.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('cannot be confirmed', $e->getMessage());
                $this->assertSame($original, file_get_contents($this->path));
            }
        } finally {
            fclose($lease);
        }
    }

    public function test_child_retains_lease_until_exit(): void
    {
        if (! function_exists('proc_open') || PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped(
                'Requires POSIX child-process descriptor inheritance.',
            );
        }

        $operator = new Operator($this->path);
        $operator->setPluginMode()->expiresAt('2000-01-01 00:00:00');
        $lease = $operator->startProcess();

        $operator->lock();

        $child = proc_open(
            [
                PHP_BINARY,
                '-r',
                'echo "ready\\n"; fflush(STDOUT); fgets(STDIN);',
            ],
            [
                0 => [
                    'pipe',
                    'r',
                ],
                1 => [
                    'pipe',
                    'w',
                ],
                2 => [
                    'pipe',
                    'w',
                ],
            ],
            $pipes,
        );

        try {
            $this->assertIsResource($child);

            stream_set_timeout($pipes[1], 3);

            $this->assertSame("ready\n", fgets($pipes[1]));

            fclose($lease);

            $lease = null;
            $status = (new Operator($this->path))->status();

            $this->assertSame('running', $status['process']);
            $this->assertFalse($status['recoverable']);
        } finally {
            if (is_resource($lease)) {
                fclose($lease);
            }

            if (is_resource($child)) {
                fwrite($pipes[0], "\n");

                foreach ($pipes as $pipe) {
                    fclose($pipe);
                }

                proc_close($child);
            }
        }

        $this->assertSame('ended', (new Operator($this->path))->status()['process']);
    }

    public function test_recovery_archives_once_and_preserves_log(): void
    {
        mkdir(dirname($this->path).'/logs');

        $log = "DB_PASSWORD=not-for-output\n<script>alert(1)</script>\n";
        file_put_contents(dirname($this->path).'/logs/current.log', $log);

        $operator = new Operator($this->path);
        $operator
            ->setCoreMode()
            ->version('3.1.3')
            ->log('logs/current.log')
            ->expiresAt('2000-01-01 00:00:00');

        $lease = $operator->startProcess();

        $operator->lock();

        fclose($lease);

        $original = file_get_contents($this->path);
        $first = new Operator($this->path);
        $second = new Operator($this->path);
        $id = $first->status()['id'];

        $this->assertTrue($second->status()['recoverable']);

        $backup = $first->recover($id);

        $this->assertSame($original, file_get_contents($backup));
        $this->assertSame($log, file_get_contents(dirname($this->path).'/logs/current.log'));

        $status = $first->status();

        $this->assertSame('expired', $status['status']);
        $this->assertFalse($status['locked']);
        $this->assertTrue($status['recovered']);
        $this->assertNotNull($status['completed_at']);

        $saved = file_get_contents($this->path);

        try {
            $second->recover($id);

            $this->fail('A concurrent recovery ran twice.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Already recovered', $e->getMessage());
            $this->assertSame($saved, file_get_contents($this->path));
            $this->assertSame([$backup], glob($this->path.'.recovery-*.json'));
        }
    }

    public function test_recovery_denies_new_owner_or_unknown_process(): void
    {
        $operator = new Operator($this->path);
        $operator->setPluginMode()->expiresAt('2000-01-01 00:00:00');
        $operator->lock();
        $status = $operator->status();

        $this->assertSame('unknown', $status['process']);
        $this->assertFalse($status['recoverable']);

        $operator->unlock();
        $operator->setPrivateMode()->lock();

        $original = file_get_contents($this->path);

        try {
            (new Operator($this->path))->recover($status['id']);

            $this->fail('Recovery changed the replacement owner.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('changed', $e->getMessage());
            $this->assertSame($original, file_get_contents($this->path));
        }
    }

    public function test_unassigned_operation_fields_can_be_null(): void
    {
        $json = '{"type":null,"id":null,"lock":null,"operations":null}';
        file_put_contents($this->path, $json);

        $status = (new Operator($this->path))->status();

        self::assertFalse($status['diagnostic']);
        self::assertNull($status['id']);
        self::assertFalse($status['recoverable']);
        self::assertStringEqualsFile($this->path, $json);
    }

    public function test_diagnoses_corrupt_state_without_writes(): void
    {
        foreach (
            [
                '{"lock":',
                '{"type":"unknown"}',
                '{"type":true}',
                '{"id":""}',
                '{"id":123}',
                '{"id":[]}',
                '{"id":"0123456789abcdef0123456789ABCDEF"}',
                '{"id":"0123456789abcdef0123456789abcdef\n"}',
                '{"lock":1}',
                '{"operations":false}',
                '{"type":"core","operations":{"core":{"status":"interrupted"}}}',
                '{"type":"core","operations":{"core":{"status":[]}}}',
                '{"operations":{"core":{"expires_at":"not-a-date"}}}',
            ] as $json
        ) {
            file_put_contents($this->path, $json);

            $status = (new Operator($this->path))->status();

            $this->assertSame('unknown', $status['status']);
            $this->assertTrue($status['diagnostic']);
            $this->assertFalse($status['recoverable']);
            $this->assertNotEmpty($status['last_error']);
            $this->assertSame($json, file_get_contents($this->path));
        }
    }

    public function test_status_masks_saved_errors_without_writes(): void
    {
        $snapshot = json_encode(
            [
                'type' => 'plugin',
                'operations' => [
                    'plugin' => [
                        'status' => 'failed',
                        'last_error' => 'Download failed: token=operation-fixture-token',
                        'error_message' => 'https://worker:operation-fixture-password@example.test/package',
                        'error_code' => 27,
                    ],
                ],
            ],
            JSON_THROW_ON_ERROR,
        );

        file_put_contents($this->path, $snapshot);

        $status = (new Operator($this->path))->status();

        self::assertSame('Download failed: token=[REDACTED]', $status['last_error']);
        self::assertSame('https://[REDACTED]@example.test/package', $status['error_message']);
        self::assertSame(27, $status['error_code']);
        self::assertSame($snapshot, file_get_contents($this->path));
    }

    public function test_backup_denial_keeps_state_and_lock(): void
    {
        if (
            DIRECTORY_SEPARATOR === '\\'
            || (
                function_exists('posix_geteuid')
                && posix_geteuid() === 0
            )
        ) {
            $this->markTestSkipped('Requires a non-root POSIX permission check.');
        }

        $operator = new Operator($this->path);
        $operator->setPluginMode()->failed();
        $lease = $operator->startProcess();

        $operator->lock();

        fclose($lease);

        $original = file_get_contents($this->path);

        chmod(dirname($this->path), 0500);

        try {
            try {
                (new Operator($this->path))->recover($operator->getId());

                $this->fail('Recovery proceeded without a backup.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('backup', $e->getMessage());
                $this->assertSame($original, file_get_contents($this->path));
            }
        } finally {
            chmod(dirname($this->path), 0700);
        }
    }

    public function test_log_reads_mask_secrets_and_check_owner(): void
    {
        mkdir(dirname($this->path).'/logs');

        $operator = new Operator($this->path);
        $operator->setPluginMode()->log('logs/current.log');
        $operator->save();

        $original = "<img src=x onerror=alert(1)>\nDB_PASSWORD=secret-one\n{\"token\":\"secret-two\"}\n"
            ."Authorization: Bearer secret-three\nhttps://user:secret-four@example.org/\n"
            ."APP_KEY=secret-five\n--password secret-six\n{\"password\":\"escaped\\\"secret-seven\"}\n";

        file_put_contents(dirname($this->path).'/logs/current.log', $original);

        $read = $operator->readLog($operator->getId());

        $this->assertNull($read['error']);
        $this->assertStringContainsString('<img src=x onerror=alert(1)>', $read['text']);

        foreach (
            [
                'secret-one',
                'secret-two',
                'secret-three',
                'secret-four',
                'secret-five',
                'secret-six',
                'secret-seven',
            ] as $secret
        ) {
            $this->assertStringNotContainsString($secret, $read['text']);
        }

        $this->assertSame(
            $original,
            file_get_contents(dirname($this->path).'/logs/current.log'),
        );

        $this->assertNotNull($operator->readLog(str_repeat('a', 32))['error']);

        if (
            DIRECTORY_SEPARATOR !== '\\'
            && (
                ! function_exists('posix_geteuid')
                || posix_geteuid() !== 0
            )
        ) {
            chmod(dirname($this->path).'/logs/current.log', 0000);

            try {
                $this->assertNotNull($operator->readLog()['error']);
            } finally {
                chmod(dirname($this->path).'/logs/current.log', 0600);
            }
        }

        $operator->log('logs/missing.log');
        $operator->save();

        $this->assertNotNull($operator->readLog()['error']);

        symlink($this->path, dirname($this->path).'/logs/outside.log');

        $operator->log('logs/outside.log');
        $operator->save();

        $this->assertNotNull($operator->readLog()['error']);
    }

    public function test_log_tail_skips_only_partial_first_line(): void
    {
        $logDirectory = dirname($this->path).'/logs';
        mkdir($logDirectory);

        $operator = new Operator($this->path);
        $operator->setPluginMode()->log('logs/current.log');
        $operator->save();

        file_put_contents(
            $logDirectory.'/current.log',
            'token='.str_repeat('x', 262_144)."tail-fixture-secret\nbuild finished\n",
        );

        $read = $operator->readLog($operator->getId());

        self::assertNull($read['error']);
        self::assertTrue($read['truncated']);
        self::assertSame("build finished\n", $read['text']);
    }

    public function test_corrupt_state_is_read_only_until_repair(): void
    {
        file_put_contents($this->path, '{"lock":');

        $operator = new Operator($this->path);

        try {
            $operator->setCoreMode()->lock();

            $this->fail('A new operation replaced unreadable state.');
        } catch (JsonException $e) {
            $this->assertStringContainsString($this->path, $e->getMessage());
            $this->assertSame('{"lock":', file_get_contents($this->path));
        }

        file_put_contents($this->path, '{"type":"plugin","lock":true}');

        $this->assertTrue($operator->isLocked());
        $this->assertTrue($operator->isPlugin());
    }

    public function test_recovery_blocks_writers_and_owner_changes(): void
    {
        $first = new Operator($this->path);
        $first->setPrivateMode()->log('logs/same.log');
        $first->lock();
        $id = $first->getId();

        $first->assertOwner($id, function () {
            $other = fopen($this->path, 'r+b');

            try {
                $this->assertFalse(flock($other, LOCK_EX | LOCK_NB));
            } finally {
                fclose($other);
            }
        });

        $next = new Operator($this->path);
        $next->unlock();
        $next->setPrivateMode()->log('logs/same.log');
        $next->lock();

        $this->assertNotSame($id, $next->getId());

        $saved = file_get_contents($this->path);

        try {
            $first->assertOwner(
                $id,
                fn () => $this->fail('The former owner entered recovery.'),
            );

            $this->fail('The former owner retained access.');
        } catch (RuntimeException) {
            $this->assertSame($saved, file_get_contents($this->path));
        }
    }

    public function test_concurrent_first_save_keeps_lock(): void
    {
        unlink($this->path);

        $first = new Operator($this->path);
        $second = new Operator($this->path);

        $this->assertNull($first->getOperation());
        $this->assertNull($second->getOperation());
        $this->assertFileDoesNotExist($this->path);

        $first->setCoreMode()->lock();

        $original = file_get_contents($this->path);

        try {
            $second->setPluginMode()->lock();

            $this->fail('A competing first save replaced the lock.');
        } catch (RuntimeException) {
            $this->assertFalse($second->isLocked());
            $this->assertSame($original, file_get_contents($this->path));
        }

        $first->unlock();

        $second->load();
        $second->setPluginMode()->lock();

        $saved = new Operator($this->path);

        $this->assertTrue($saved->isPlugin());
        $this->assertTrue($saved->isLocked());
        $this->assertTrue($saved->getOperation(Operator::TYPE_CORE)->isFailed());
    }

    public function test_read_failure_keeps_operation_and_snapshot(): void
    {
        $operator = new Operator($this->path);
        $operator->setPluginMode()->install('vendor/example', '1.0');
        $operator->lock();

        $original = file_get_contents($this->path);

        // 권한과 무관하게 읽기와 쓰기가 실패하도록 경로를 디렉터리로 바꾼다.
        rename($this->path, $this->path.'.old');

        mkdir($this->path);

        try {
            foreach (
                [
                    'load',
                    'unlock',
                ] as $method
            ) {
                try {
                    $operator->$method();

                    $this->fail("Unexpected success: {$method}");
                } catch (RuntimeException) {
                    $this->assertTrue($operator->isLocked());
                    $this->assertTrue($operator->isRunning());
                    $this->assertNull($operator->getCompletedAt());
                    $this->assertSame(['vendor/example' => '1.0'], $operator->getInstall());
                    $this->assertSame($original, file_get_contents($this->path.'.old'));
                }
            }
        } finally {
            rmdir($this->path);

            rename($this->path.'.old', $this->path);
        }

        $operator->succeed();
        $operator->unlock();

        $this->assertTrue((new Operator($this->path))->isSucceed());
    }

    public function test_malformed_reload_keeps_lock(): void
    {
        $operator = new Operator($this->path);
        $operator->setCoreMode()->lock();

        file_put_contents($this->path, '{"lock":');

        try {
            $operator->load();

            $this->fail('Incomplete operation JSON was accepted.');
        } catch (JsonException) {
            $this->assertTrue($operator->isCore());
            $this->assertTrue($operator->isLocked());
        }

        try {
            $operator->unlock();

            $this->fail('The failed reload advanced the write snapshot.');
        } catch (RuntimeException) {
            $this->assertSame('{"lock":', file_get_contents($this->path));
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_short_write_keeps_file_retryable(): void
    {
        if (
            ! function_exists('posix_setrlimit')
            || ! function_exists('pcntl_signal')
            || ! defined('SIGXFSZ')
        ) {
            $this->markTestSkipped('The file size limit requires POSIX and PCNTL.');
        }

        $operator = new Operator($this->path);
        $operator->setPluginMode()->lock();

        $original = file_get_contents($this->path);

        $operator->install('vendor/example', str_repeat('1', 4_096));

        // 파일 크기 제한으로 실제 부분 쓰기를 유도한다.
        pcntl_signal(SIGXFSZ, SIG_IGN);

        $limits = posix_getrlimit();
        $hard = is_int($limits['hard filesize']) ? $limits['hard filesize'] : POSIX_RLIMIT_INFINITY;
        $soft = is_int($limits['soft filesize']) ? $limits['soft filesize'] : POSIX_RLIMIT_INFINITY;
        $this->assertTrue(posix_setrlimit(POSIX_RLIMIT_FSIZE, 1_024, $hard));

        try {
            $operator->save();

            $this->fail('The short write was reported as successful.');
        } catch (RuntimeException) {
            $this->assertSame($original, file_get_contents($this->path));
            $this->assertTrue($operator->isLocked());
        } finally {
            $this->assertTrue(posix_setrlimit(POSIX_RLIMIT_FSIZE, $soft, $hard));
        }

        $operator->save();

        $this->assertSame($operator->getInstall(), (new Operator($this->path))->getInstall());
    }

    public function test_plugin_queue_preserves_core_history(): void
    {
        $core = [
            'status' => 'succeed',
            'version' => '3.1.3',
            'log' => 'logs/core.log',
            'completed_at' => '2022-04-06 12:00:00',
        ];

        file_put_contents($this->path, json_encode([
            'type' => 'core',
            'lock' => false,
            'operations' => [
                'core' => $core,
                'plugin' => [
                    'status' => 'failed',
                    'log' => 'logs/old.log',
                    'completed_at' => '2022-04-05 12:00:00',
                    'todo' => [
                        'install' => [
                            'old' => '1.0',
                        ],
                    ],
                    'failed' => [
                        'install' => [
                            'old',
                        ],
                    ],
                ],
            ],
        ]));

        $operator = new Operator($this->path);
        $operator->setPluginMode(false)->save();
        $operator->load();

        $this->assertTrue($operator->isReady());
        $this->assertTrue($operator->isInProgress());
        $this->assertNull($operator->getLogFile());
        $this->assertNull($operator->getCompletedAt());
        $this->assertSame([], $operator->getInstall());
        $this->assertSame([], $operator->getFailed());

        $operator
            ->running()
            ->log('logs/plugin.log')
            ->install('new', '2.0');

        $operator->lock();

        $running = new Operator($this->path);

        $this->assertTrue($running->isRunning());
        $this->assertTrue($running->isLocked());
        $this->assertSame('logs/plugin.log', $running->getLogFile());
        $this->assertSame(['new' => '2.0'], $running->getInstall());

        $operator->succeed();
        $operator->unlock();

        $running->load();

        $this->assertTrue($running->isSucceed());
        $this->assertFalse($running->isLocked());
        $this->assertFalse($running->isInProgress());
        $this->assertNotNull($running->getCompletedAt());
        $this->assertSame($core, $running->getOperation(Operator::TYPE_CORE)->toArray());
    }

    public function test_unlock_distinguishes_pending_from_expired(): void
    {
        $operator = new Operator($this->path);
        $operator->setPrivateMode()->lock();
        $operator->unlock();
        $operator->load();

        $this->assertTrue($operator->isPrivate());
        $this->assertTrue($operator->isFailed());
        $this->assertNotNull($operator->getCompletedAt());

        $operator->setCoreMode()->lock();
        $operator->expiresAt('2000-01-01 00:00:00');
        $operator->unlock();
        $operator->load();

        $this->assertTrue($operator->isExpired());
        $this->assertFalse($operator->isLocked());
        $this->assertNotNull($operator->getCompletedAt());
    }

    public function test_expired_command_cannot_release_retry_lock(): void
    {
        $expired = new Operator($this->path);
        $expired->setCoreMode()->expiresAt('2000-01-01 00:00:00');
        $expired->lock();

        $retry = new Operator($this->path);

        $this->assertTrue($retry->timeover());

        $retry->unlock();
        $retry->setPrivateMode()->lock();

        $original = file_get_contents($this->path);

        try {
            $expired->unlock();

            $this->fail('The expired process released a newer lock.');
        } catch (RuntimeException) {
            $this->assertSame($original, file_get_contents($this->path));

            $expired->load();

            $this->assertTrue($expired->isLocked());
            $this->assertTrue($expired->isPrivate());
            $this->assertTrue($expired->getOperation(Operator::TYPE_CORE)->isExpired());
        }
    }

    public function test_stale_writer_cannot_replace_foreign_lock(): void
    {
        $first = new Operator($this->path);
        $second = new Operator($this->path);

        $this->assertFalse($second->isLocked());

        $first->setCoreMode()->lock();

        try {
            $second->setPluginMode()->lock();

            $this->fail('A competing command acquired the lock.');
        } catch (RuntimeException) {
            $second->load();

            $this->assertTrue($second->isCore());
            $this->assertTrue($second->isLocked());
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $directory = sys_get_temp_dir().'/xe-operation-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);

        $this->path = $directory.'/operations.json';
        touch($this->path);
    }

    protected function tearDown(): void
    {
        $directory = dirname($this->path);
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            $file->isDir() && ! $file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($directory);

        parent::tearDown();
    }
}
