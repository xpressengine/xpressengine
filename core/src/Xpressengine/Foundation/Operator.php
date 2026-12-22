<?php

/**
 * Class Operator
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation;

use Carbon\Carbon;
use Exception;
use JsonException;
use LogicException;
use RuntimeException;
use Throwable;
use UnexpectedValueException;
use Xpressengine\Foundation\Operations\CoreOperation;
use Xpressengine\Foundation\Operations\Operation;
use Xpressengine\Foundation\Operations\PluginOperation;
use Xpressengine\Foundation\Operations\PrivateOperation;
use Xpressengine\Support\LogMasker;

/**
 * Class Operator
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin Operation
 */
final class Operator
{
    public const string TYPE_CORE = 'core';

    public const string TYPE_PLUGIN = 'plugin';

    public const string TYPE_PRIVATE = 'private';

    /**
     * @var array<string, mixed>|null
     */
    private ?array $operationFilePayload = null;

    /**
     * Last successfully read or written snapshot, or null for a missing file.
     */
    private ?string $persisted;

    /**
     * @var array<string, Operation>
     */
    private array $cachedOperationsByType = [];

    public function __construct(private readonly string $operationFilePath)
    {
        // Defer reading so status() can diagnose corrupt state without modifying it.
    }

    /**
     * Dynamically call the current operation instance.
     *
     * @param  string  $name  method
     * @param  array  $arguments  arguments
     * @return mixed
     */
    public function __call(string $name, array $arguments)
    {
        $operation = $this->getOperation();

        return $operation !== null && is_callable([$operation, $name])
            ? $operation->{$name}(...$arguments)
            : null;
    }

    /**
     * Load the raw data
     *
     * @return void
     *
     * @throws \JsonException
     */
    public function load(): void
    {
        $json = $this->readOperationFile();
        $operationFilePayload = $this->decodeOperationFile($json);

        $this->persisted = $json;
        $this->operationFilePayload = $operationFilePayload;
        $this->cachedOperationsByType = [];
    }

    /**
     * Set a operation for the core.
     *
     * @param  bool  $run  set status to running
     */
    public function setCoreMode(bool $run = true): self
    {
        $this->ensureLoaded();
        $this->operationFilePayload['type'] = self::TYPE_CORE;
        $this->initializeOperationStatus($this->getCoreOperation(), $run);

        return $this;
    }

    public function setPluginMode(bool|string $runFlagOrLogFile = true, ?bool $legacyRunFlag = null): self
    {
        $this->ensureLoaded();
        $this->operationFilePayload['type'] = self::TYPE_PLUGIN;

        $this->initializeOperationStatus(
            $this->getPluginOperation()->flush(),
            $runFlagOrLogFile,
            $legacyRunFlag,
        );

        return $this;
    }

    public function setPrivateMode(bool|string $runFlagOrLogFile = true, ?bool $legacyRunFlag = null): self
    {
        $this->ensureLoaded();
        $this->operationFilePayload['type'] = self::TYPE_PRIVATE;

        $this->initializeOperationStatus(
            $this->getPrivateOperation()->flush(),
            $runFlagOrLogFile,
            $legacyRunFlag,
        );

        return $this;
    }

    /**
     * @throws Exception
     */
    public function lock(bool $shouldThrowWhenLocked = true): void
    {
        if ($this->isLocked() && $shouldThrowWhenLocked) {
            throw new Exception(
                'The operation is locked. Make sure that another process is running.',
            );
        }

        $this->persist($this->getOperation(), true);
    }

    /**
     * Unlock the operation.
     *
     * @return void
     * @throws Exception
     */
    public function unlock(): void
    {
        $operation = $this->getOperation();

        if ($operation === null) {
            throw new LogicException(
                'Cannot unlock operation because current operation type is not defined.',
            );
        }

        // 저장에 실패하면 진행 상태와 잠금을 그대로 둔다.
        $operation = clone $operation;

        if ($operation->isInProgress()) {
            $operation->hasTimedOut() ? $operation->expired() : $operation->failed();
        }

        if (! $operation->getCompletedAt()) {
            $operation->completedAt(Carbon::now()->toDateTimeString());
        }

        $this->persist($operation, false);
    }

    /**
     * Determine if the operation is locked.
     *
     * @return bool
     */
    public function isLocked(): bool
    {
        $this->ensureLoaded();

        return (bool)($this->operationFilePayload['lock'] ?? false);
    }

    public function getId(): ?string
    {
        $this->ensureLoaded();

        return $this->operationFilePayload['id'] ?? null;
    }

    /**
     * 설정 변경이 끝날 때까지 다른 작업이 잠금을 인계받지 못하게 한다.
     * 콜백에서 작업 파일을 다시 읽거나 저장하지 않는다.
     */
    public function assertOwner(?string $id, ?callable $action = null): void
    {
        if (
            $id === null
            || $id !== $this->getId()
            || ! $this->isLocked()
        ) {
            throw new RuntimeException(
                'The operation was changed by another process.',
            );
        }

        $file = $this->lockCurrentFile();

        try {
            if ($action !== null) {
                $action();
            }
        } finally {
            fclose($file);
        }
    }

    /**
     * 자식 명령이 시작되지 않은 동일 요청만 실패로 기록한다.
     */
    public function failPending(string $id, string $log): bool
    {
        $this->load();

        if (
            $id !== $this->getId()
            || $this->isLocked()
            || ! $this->isReady()
        ) {
            return false;
        }

        $this->log($log);
        $this->lastError('The operation failed before starting. Inspect its launch log.');
        $this->unlock();

        return true;
    }

    /**
     * Write current data to the file.
     *
     * @return void
     */
    public function write(): void
    {
        $this->persist($this->getOperation());
    }

    /**
     * Save current data
     *
     * @return void
     */
    public function save(): void
    {
        $this->write();
    }

    /**
     * Get current operation type.
     *
     * @return string|null
     */
    public function getType(): ?string
    {
        $this->ensureLoaded();

        return $this->operationFilePayload['type'] ?? null;
    }

    public function getOperation(?string $requestedOperationType = null): ?Operation
    {
        $this->ensureLoaded();

        return match ($requestedOperationType ?: $this->getType()) {
            self::TYPE_CORE => $this->getCoreOperation(),
            self::TYPE_PLUGIN => $this->getPluginOperation(),
            self::TYPE_PRIVATE => $this->getPrivateOperation(),
            default => null,
        };
    }

    /**
     * Determine if the current operation type is core.
     *
     * @return bool
     */
    public function isCore(): bool
    {
        return $this->getType() === self::TYPE_CORE;
    }

    /**
     * Determine if the current operation type is plugin.
     *
     * @return bool
     */
    public function isPlugin(): bool
    {
        return $this->getType() === self::TYPE_PLUGIN;
    }

    /**
     * Determine if the current operation type is private.
     *
     * @return bool
     */
    public function isPrivate(): bool
    {
        return $this->getType() === self::TYPE_PRIVATE;
    }

    /**
     * Hold this lease until the command and its cleanup finish. Never unlink it:
     * both observers and recovery must lock the same inode as the worker.
     * The descriptor intentionally has no close-on-exec flag, so Composer child
     * processes retain the lease if their parent dies before they finish.
     *
     * @return resource
     */
    public function startProcess()
    {
        $id = $this->getId();

        if ($id === null) {
            throw new RuntimeException('The operation has no owner.');
        }

        $file = @fopen($this->processPath($id), 'x+b');

        if ($file === false) {
            throw new RuntimeException('Cannot create the operation process lease.');
        }

        try {
            if (
                ! flock($file, LOCK_EX | LOCK_NB)
                || fwrite($file, $id) !== strlen($id)
                || ! fflush($file)
            ) {
                throw new RuntimeException('Cannot claim the operation process lease.');
            }

            if (! @chmod($this->processPath($id), 0600)) {
                throw new RuntimeException('Cannot secure the operation process lease.');
            }
            $stat = fstat($file);

            if ($stat === false) {
                throw new RuntimeException('Cannot identify the operation process lease.');
            }
            $this->getOperation()->execution([
                'id' => $id,
                'pid' => getmypid(),
                'host' => gethostname() ?: null,
                'device' => $stat['dev'],
                'inode' => $stat['ino'],
            ]);

            return $file;
        } catch (Throwable $e) {
            fclose($file);

            throw $e;
        }
    }

    /**
     * Status reads never update the state or release its lock.
     */
    public function status(): array
    {
        try {
            $this->load();

            return $this->describe();
        } catch (Throwable $e) {
            return [
                'id' => null,
                'type' => null,
                'status' => 'unknown',
                'locked' => null,
                'expired' => false,
                'process' => 'unknown',
                'pid' => null,
                'host' => null,
                'elapsed_seconds' => null,
                'started_at' => null,
                'completed_at' => null,
                'log_path' => null,
                'last_error' => LogMasker::mask($e->getMessage()),
                'error_code' => null,
                'error_message' => null,
                'recoverable' => false,
                'recovery_reason' => 'State is unreadable or corrupt. Preserve it and check storage permissions; recovery is refused.',
                'diagnostic' => true,
                'recovered' => false,
            ];
        }
    }

    /**
     * Recover precisely the observed owner. The original JSON is archived before
     * any mutation; the worker lease and state CAS remain locked throughout.
     */
    public function recover(string $id): string
    {
        $this->load();

        if ($id !== $this->getId()) {
            throw new RuntimeException('The operation was changed by another process. Refresh its status.');
        }

        $state = $this->lockCurrentFile();
        $lease = null;

        try {
            $status = $this->describe();

            if (! $status['recoverable']) {
                throw new RuntimeException($status['recovery_reason']);
            }

            $lease = @fopen($this->processPath($id), 'rb');

            if (
                $lease === false
                || ! @flock($lease, LOCK_EX | LOCK_NB)
                || ! $this->matchesProcessLease($lease, $id)
            ) {
                throw new RuntimeException('The process is running or its ownership cannot be confirmed.');
            }

            // Recheck the target while holding both locks, including expiration.
            $status = $this->describe('ended');

            if (! $status['recoverable'] || $id !== $this->getId()) {
                throw new RuntimeException($status['recovery_reason'] ?? 'The operation owner changed.');
            }

            $backup = $this->createRecoveryBackup();

            $operation = clone $this->getOperation();
            $status['status'] === 'expired' ? $operation->expired() : $operation->failed();
            $now = Carbon::now()->toDateTimeString();
            $operation->completedAt($operation->getCompletedAt() ?: $now)->recoveredAt($now);
            $operationFilePayload = $this->operationFilePayload;
            $operationFilePayload['lock'] = false;
            $operationFilePayload['operations'][$this->getType()] = $operation->toArray();
            $json = $this->encodePayload($operationFilePayload);
            $this->replaceFile($json);
            $this->acceptSnapshot($operationFilePayload, $json, $operation);

            return $backup;
        } finally {
            if (is_resource($lease)) {
                fclose($lease);
            }
            fclose($state);
        }
    }

    /**
     * Read only the current operation's log, never an arbitrary requested path.
     * Limit output to the last 256 KiB for long-running Composer operations.
     */
    public function readLog(?string $id = null, ?string $storagePath = null): array
    {
        try {
            if ($id !== null && $id !== $this->getId()) {
                throw new RuntimeException('The operation changed. Refresh its status before reading the log.');
            }
            return $this->readLogTail($this->resolveLogPath($storagePath));
        } catch (Throwable $e) {
            return [
                'text' => null,
                'error' => LogMasker::mask($e->getMessage()),
                'truncated' => false,
            ];
        }
    }

    private function describe(?string $process = null): array
    {
        $operation = $this->getOperation();
        $operationSnapshot = $operation?->toArray() ?? [];
        $expired = (bool)$operation?->timeover() || (bool)$operation?->isExpired();
        $process ??= $this->processStatus();
        $status = $operation?->getStatus() ?? 'unknown';

        if (! in_array($status, [
            'ready',
            'running',
            'succeed',
            'failed',
            'expired',
        ], true)) {
            $status = 'unknown';
        }

        if ($expired && in_array($status, [
                'ready',
                'running',
            ], true)) {
            $status = 'expired';
        } elseif ($status === 'running' && $process !== 'running') {
            $status = 'unknown';
        }

        $reason = $this->recoveryReason($operation, $operationSnapshot, $status, $process);

        return [
            'id' => $this->getId(),
            'type' => $this->getType(),
            'status' => $status,
            'locked' => $this->isLocked(),
            'expired' => $expired,
            'process' => $process,
            'pid' => $operationSnapshot['process']['pid'] ?? null,
            'host' => $operationSnapshot['process']['host'] ?? null,
            'elapsed_seconds' => isset($operationSnapshot['started_at'])
                ? max(0, (int)Carbon::parse($operationSnapshot['started_at'])->diffInSeconds(Carbon::now(), false)) : null,
            'started_at' => $operationSnapshot['started_at'] ?? null,
            'completed_at' => $operationSnapshot['completed_at'] ?? null,
            'last_error' => isset($operationSnapshot['last_error']) ? LogMasker::mask($operationSnapshot['last_error']) : null,
            'error_code' => $operation?->getErrorCode(),
            'error_message' => $operation?->getErrorMessage() !== null
                ? LogMasker::mask($operation->getErrorMessage()) : null,
            'log_path' => $operationSnapshot['log'] ?? null,
            'recoverable' => $reason === null,
            'recovery_reason' => $reason,
            'diagnostic' => false,
            'recovered' => isset($operationSnapshot['recovered_at']),
        ];
    }

    private function createRecoveryBackup(): string
    {
        $backup = $this->operationFilePath.'.recovery-'.bin2hex(random_bytes(8)).'.json';
        $archive = @fopen($backup, 'x+b');

        if ($archive === false) {
            throw new RuntimeException('Cannot create the recovery backup. State was not changed.');
        }
        $archived = false;

        try {
            if (
                ! @chmod($backup, 0600)
                || fwrite($archive, $this->persisted) !== strlen($this->persisted)
                || ! fflush($archive)
                || ! fsync($archive)
            ) {
                throw new RuntimeException('Cannot write the recovery backup. State was not changed.');
            }
            $archived = true;
        } finally {
            fclose($archive);

            if (! $archived) {
                @unlink($backup);
            }
        }

        return $backup;
    }

    private function resolveLogPath(?string $storagePath): string
    {
        $relative = $this->getOperation()?->getLogFile();
        $storagePath ??= dirname($this->operationFilePath);
        $root = realpath($storagePath.'/logs');
        $path = is_string($relative) && preg_match('~^logs/[^/\\\\\\\\]+\\.log$~D', $relative)
            ? realpath($storagePath.'/'.$relative) : false;

        if (! $root || ! $path || dirname($path) !== $root || ! is_file($path)) {
            throw new RuntimeException('The operation log is missing or outside the log directory.');
        }

        return $path;
    }

    /**
     * @return array{text: string, error: null, truncated: bool}
     */
    private function readLogTail(string $path): array
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            throw new RuntimeException('The operation log is not readable. Check storage permissions.');
        }

        try {
            $size = fstat($file)['size'];
            $truncated = $size > 262_144;

            if ($truncated && fseek($file, -262_144, SEEK_END) !== 0) {
                throw new RuntimeException('Cannot read the operation log.');
            }
            $text = stream_get_contents($file);

            if ($text === false) {
                throw new RuntimeException('Cannot read the operation log.');
            }

            // A truncated first line may begin in the middle of a secret.
            if ($truncated) {
                $newline = strpos($text, "\n");
                $text = $newline === false ? '' : substr($text, $newline + 1);
            }

            return [
                'text' => LogMasker::mask($text),
                'error' => null,
                'truncated' => $truncated,
            ];
        } finally {
            fclose($file);
        }
    }

    /**
     * @param array<string, mixed> $operationSnapshot
     */
    private function recoveryReason(
        ?Operation $operation,
        array $operationSnapshot,
        string $status,
        string $process,
    ): ?string {
        return match (true) {
            ! $operation => 'No operation has been recorded.',
            isset($operationSnapshot['recovered_at']) => 'Already recovered. Review the cause before starting a new operation.',
            $process === 'running' => 'The process is still running. A time limit is not proof of termination.',
            $process !== 'ended' => 'Process termination cannot be confirmed. Check the worker host and preserve the state.',
            ! in_array($status, ['failed', 'expired'], true)
                => 'Only ended failed or expired operations can be recovered.',
            $this->getId() === null => 'The operation has no verifiable owner.',
            default => null,
        };
    }

    private function processPath(string $id): string
    {
        return dirname($this->operationFilePath).'/.operation-'.$id.'.lock';
    }

    private function processStatus(): string
    {
        $id = $this->getId();
        $process = $this->getOperation()?->toArray()['process'] ?? [];

        if ($id === null || ($process['id'] ?? null) !== $id) {
            return 'unknown';
        }

        $file = @fopen($this->processPath($id), 'rb');

        if ($file === false) {
            return 'unknown';
        }

        try {
            if (! $this->matchesProcessLease($file, $id)) {
                return 'unknown';
            }
            $locked = @flock($file, LOCK_EX | LOCK_NB, $wouldBlock);

            if (! $locked) {
                return $wouldBlock ? 'running' : 'unknown';
            }

            // POSIX exec inherits the worker lease. Do not infer child termination
            // on platforms where that descriptor inheritance is not guaranteed.
            return PHP_OS_FAMILY !== 'Windows' && $this->matchesProcessLease($file, $id) ? 'ended' : 'unknown';
        } finally {
            fclose($file);
        }
    }

    /**
     * @param  resource  $file
     */
    private function matchesProcessLease($file, string $id): bool
    {
        $process = $this->getOperation()?->toArray()['process'] ?? [];
        $stat = fstat($file);
        clearstatcache(true, $this->processPath($id));
        $current = @stat($this->processPath($id));

        return $stat && $current
            && ($process['id'] ?? null) === $id
            && ($process['device'] ?? null) === $stat['dev']
            && ($process['inode'] ?? null) === $stat['ino']
            && $current['dev'] === $stat['dev'] && $current['ino'] === $stat['ino']
            && rewind($file) && stream_get_contents($file) === $id;
    }

    private function readOperationFile(): ?string
    {
        clearstatcache(true, $this->operationFilePath);

        if (! file_exists($this->operationFilePath) && ! is_link($this->operationFilePath)) {
            return null;
        }

        $file = is_file($this->operationFilePath) ? @fopen($this->operationFilePath, 'rb') : false;

        if ($file === false) {
            throw new RuntimeException('Could not open the operation file for reading.');
        }

        try {
            return $this->readLocked($file, LOCK_SH);
        } finally {
            fclose($file);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeOperationFile(?string $json): array
    {
        try {
            $payload = $json === null || $json === ''
                ? []
                : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new JsonException(
                "Invalid operation file [{$this->operationFilePath}]: ".$e->getMessage(),
                0,
                $e,
            );
        }

        if (! is_array($payload) || ($payload !== [] && array_is_list($payload))) {
            throw new UnexpectedValueException("Invalid operation file [{$this->operationFilePath}].");
        }

        if (
            (isset($payload['type']) && ! in_array($payload['type'], [
                self::TYPE_CORE,
                self::TYPE_PLUGIN,
                self::TYPE_PRIVATE,
            ], true))
            || (isset($payload['id']) && (
                ! is_string($payload['id'])
                || ! preg_match('/^[a-f0-9]{32}$/D', $payload['id'])
            ))
            || (isset($payload['lock']) && ! is_bool($payload['lock']))
            || (isset($payload['operations']) && ! is_array($payload['operations']))
        ) {
            throw new UnexpectedValueException('Invalid operation state structure.');
        }

        foreach ($payload['operations'] ?? [] as $operation) {
            if (! is_array($operation)) {
                throw new UnexpectedValueException('Invalid operation data.');
            }

            $this->validateOperationData($operation);
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $operation
     */
    private function validateOperationData(array $operation): void
    {
        foreach ([
            'status',
            'log',
            'expires_at',
            'completed_at',
            'started_at',
            'last_error',
            'recovered_at',
            'error_message',
        ] as $key) {
            if (isset($operation[$key]) && ! is_string($operation[$key])) {
                throw new UnexpectedValueException('Invalid operation field: '.$key);
            }
        }

        if (isset($operation['error_code']) && ! is_int($operation['error_code'])) {
            throw new UnexpectedValueException('Invalid operation error code.');
        }

        if (isset($operation['process']) && ! is_array($operation['process'])) {
            throw new UnexpectedValueException('Invalid operation process data.');
        }

        foreach (['id', 'host'] as $key) {
            if (isset($operation['process'][$key]) && ! is_string($operation['process'][$key])) {
                throw new UnexpectedValueException('Invalid operation process identity.');
            }
        }

        foreach (['pid', 'device', 'inode'] as $key) {
            if (isset($operation['process'][$key]) && ! is_int($operation['process'][$key])) {
                throw new UnexpectedValueException('Invalid operation process identity.');
            }
        }

        if (isset($operation['status']) && ! in_array($operation['status'], [
            'ready',
            'running',
            'succeed',
            'failed',
            'expired',
        ], true)) {
            throw new UnexpectedValueException('Invalid operation status.');
        }

        foreach (['expires_at', 'started_at', 'completed_at', 'recovered_at'] as $key) {
            if (! empty($operation[$key])) {
                Carbon::parse($operation[$key]);
            }
        }
    }

    private function ensureLoaded(): void
    {
        if ($this->operationFilePayload === null) {
            $this->load();
        }
    }

    /**
     * Keep the lock until the caller closes the file.
     *
     * @param  resource  $file
     * @param  int  $lock
     * @return string
     */
    private function readLocked($file, int $lock): string
    {
        if (! @flock($file, $lock)) {
            throw new RuntimeException('Could not lock the operation file.');
        }

        $stat = fstat($file);

        // 잠금을 기다리는 사이 파일이 교체되면 이전 파일의 잠금으로는 쓸 수 없다.
        if ($lock === LOCK_EX) {
            clearstatcache(true, $this->operationFilePath);
            $current = @stat($this->operationFilePath);

            if (
                ! $current
                || ! $stat
                || $current['dev'] !== $stat['dev']
                || $current['ino'] !== $stat['ino']
            ) {
                throw new RuntimeException('The operation was changed by another process.');
            }
        }

        $json = @stream_get_contents($file);

        if (
            $json === false
            || ! $stat
            || strlen($json) !== $stat['size']
        ) {
            throw new RuntimeException('Could not read the operation file.');
        }

        return $json;
    }

    private function persist(?Operation $operation, ?bool $lock = null): void
    {
        $operationFilePayload = $this->operationFilePayload;

        if ($lock !== null) {
            $operationFilePayload['lock'] = $lock;
        }

        if ($operation) {
            $operationFilePayload['operations'][$this->getType()] = $operation->toArray();
        }

        $json = $this->encodePayload($operationFilePayload);

        if ($this->persisted === null) {
            $this->replaceFile($json);
        } else {
            $file = $this->lockCurrentFile();

            try {
                $this->replaceFile($json);
            } finally {
                fclose($file);
            }
        }

        $this->acceptSnapshot($operationFilePayload, $json, $operation);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function encodePayload(array $payload): string
    {
        return json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function acceptSnapshot(array $payload, string $json, ?Operation $operation): void
    {
        $this->persisted = $json;
        $this->operationFilePayload = $payload;

        if ($operation !== null) {
            $this->cachedOperationsByType[$this->getType()] = $operation;
        }
    }

    /**
     * @return resource
     */
    private function lockCurrentFile()
    {
        $file = @fopen($this->operationFilePath, 'r+b');

        if ($file === false) {
            throw new RuntimeException('Could not open the operation file for writing.');
        }

        try {
            if ($this->readLocked($file, LOCK_EX) !== $this->persisted) {
                throw new RuntimeException('The operation was changed by another process.');
            }

            return $file;
        } catch (Throwable $e) {
            fclose($file);

            throw $e;
        }
    }

    private function replaceFile(string $json): void
    {
        $path = is_link($this->operationFilePath) ? realpath($this->operationFilePath) : $this->operationFilePath;
        $directory = $path === false ? false : realpath(dirname($path));
        $temporary = $directory === false ? false : @tempnam($directory, '.operation-');

        if ($temporary === false) {
            throw new RuntimeException('Could not create a temporary operation file.');
        }

        try {
            $mode = $this->persisted === null ? 0666 & ~umask() : @fileperms($path);

            if (
                dirname($temporary) !== $directory
                || $mode === false
                || @file_put_contents($temporary, $json) !== strlen($json)
                || ! @chmod($temporary, $mode & 0777)
            ) {
                throw new RuntimeException('Could not write the operation file.');
            }

            // 첫 저장은 다른 프로세스가 먼저 만든 파일을 덮어쓰지 않는다.
            if ($this->persisted === null) {
                if (! @link($temporary, $this->operationFilePath)) {
                    throw new RuntimeException(
                        'Could not create the operation file without replacing an existing operation.',
                    );
                }
            } elseif (! @rename($temporary, $path)) {
                throw new RuntimeException('Could not replace the operation file.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    private function initializeOperationStatus(
        Operation $operation,
        bool|string $runFlagOrLogFile,
        ?bool $legacyRunFlag = null,
    ): void {
        $this->operationFilePayload['id'] = bin2hex(random_bytes(16));
        $operation->resetExecution();

        if (is_string($runFlagOrLogFile)) {
            $operation->log($runFlagOrLogFile);
            $runFlagOrLogFile = $legacyRunFlag ?? true;
        }

        $runFlagOrLogFile ? $operation->running() : $operation->ready();

        $operation->startedAt(Carbon::now()->toDateTimeString())
            ->expiresAt(null)
            ->completedAt(null)
            ->errorCode(0)
            ->errorMessage(null);
    }

    private function getCoreOperation(): CoreOperation
    {
        return $this->cachedOperationsByType[self::TYPE_CORE] ??= new CoreOperation(
            $this->operationFilePayload['operations'][self::TYPE_CORE] ?? []
        );
    }

    private function getPluginOperation(): PluginOperation
    {
        return $this->cachedOperationsByType[self::TYPE_PLUGIN] ??= new PluginOperation(
            $this->operationFilePayload['operations'][self::TYPE_PLUGIN] ?? []
        );
    }

    private function getPrivateOperation(): PrivateOperation
    {
        return $this->cachedOperationsByType[self::TYPE_PRIVATE] ??= new PrivateOperation(
            $this->operationFilePayload['operations'][self::TYPE_PRIVATE] ?? []
        );
    }
}
