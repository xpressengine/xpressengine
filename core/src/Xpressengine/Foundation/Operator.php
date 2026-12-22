<?php

/**
 * Operator.php
 *
 * PHP version 7
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Foundation;

use Carbon\Carbon;
use Exception;
use JsonException;
use RuntimeException;
use Throwable;
use UnexpectedValueException;
use Xpressengine\Foundation\Operations\CoreOperation;
use Xpressengine\Foundation\Operations\Operation;
use Xpressengine\Foundation\Operations\PluginOperation;
use Xpressengine\Foundation\Operations\PrivateOperation;

/**
 * Class Operator
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class Operator
{
    const TYPE_CORE = 'core';

    const TYPE_PLUGIN = 'plugin';

    const TYPE_PRIVATE = 'private';

    /**
     * The path of data file
     *
     * @var string
     */
    protected readonly string $path;

    /**
     * The operation raw data
     *
     * @var array
     */
    protected $data;

    /**
     * 마지막으로 읽거나 저장한 JSON. 파일이 없으면 null이다.
     */
    private ?string $persisted;

    /**
     * The operations
     *
     * @var array
     */
    protected $operations;

    /**
     * Operator constructor.
     *
     * @param string $path the path of data file
     */
    public function __construct($path)
    {
        $this->path = $path;
    }

    /**
     * Dynamically call the current operation instance.
     *
     * @param string $name method
     * @param array $arguments arguments
     * @return mixed
     */
    public function __call($name, $arguments)
    {
        return $this->getOperation()?->{$name}(...$arguments);
    }

    /**
     * Load the raw data
     *
     * @return void
     */
    public function load()
    {
        clearstatcache(true, $this->path);
        $json = null;

        if (file_exists($this->path) || is_link($this->path)) {
            $file = is_file($this->path) ? @fopen($this->path, 'rb') : false;

            if ($file === false) {
                throw new RuntimeException('Could not open the operation file for reading.');
            }

            try {
                $json = $this->readLocked($file, LOCK_SH);
            } finally {
                fclose($file);
            }
        }

        try {
            $data = $json === null || $json === '' ? [] : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new JsonException("Invalid operation file [{$this->path}]: ".$e->getMessage(), 0, $e);
        }

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new UnexpectedValueException("Invalid operation file [{$this->path}].");
        }

        if (
            (isset($data['type']) && ! in_array($data['type'], [self::TYPE_CORE, self::TYPE_PLUGIN, self::TYPE_PRIVATE], true))
            || (isset($data['id']) && (! is_string($data['id']) || ! preg_match('/^[a-f0-9]{32}$/D', $data['id'])))
            || (isset($data['lock']) && ! is_bool($data['lock']))
            || (isset($data['operations']) && ! is_array($data['operations']))
        ) {
            throw new UnexpectedValueException('Invalid operation state structure.');
        }

        foreach ($data['operations'] ?? [] as $operation) {
            if (! is_array($operation)) {
                throw new UnexpectedValueException('Invalid operation data.');
            }
            foreach (['status', 'log', 'expires_at', 'completed_at', 'started_at', 'last_error', 'recovered_at', 'error_message'] as $key) {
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
            if (isset($operation['status']) && ! in_array($operation['status'], ['ready', 'running', 'succeed', 'failed', 'expired'], true)) {
                throw new UnexpectedValueException('Invalid operation status.');
            }
            foreach (['expires_at', 'started_at', 'completed_at', 'recovered_at'] as $key) {
                if (! empty($operation[$key])) {
                    Carbon::parse($operation[$key]);
                }
            }
        }

        $this->persisted = $json;
        $this->data = $data;
        $this->operations = [];
    }

    /**
     * Set a operation for the core.
     *
     * @param bool $run set status to running
     * @return $this
     */
    public function setCoreMode($run = true)
    {
        $this->ensureLoaded();
        $this->data['type'] = static::TYPE_CORE;

        $operation = $this->getOperation($this->data['type']);
        $operation->version(null);

        $this->defaultSetUp($operation, $run);

        return $this;
    }

    /**
     * Set a operation for the plugin.
     *
     * @param bool $run set status to running
     * @return $this
     */
    public function setPluginMode($run = true)
    {
        $this->ensureLoaded();
        $this->data['type'] = static::TYPE_PLUGIN;

        $operation = $this->getOperation($this->data['type']);
        $operation->flush();

        $this->defaultSetUp($operation, $run);

        return $this;
    }

    /**
     * Set a operation for the private plugin.
     *
     * @param bool $run set status to running
     * @return $this
     */
    public function setPrivateMode($run = true)
    {
        $this->ensureLoaded();
        $this->data['type'] = static::TYPE_PRIVATE;

        $operation = $this->getOperation($this->data['type']);
        $operation->flush();

        $this->defaultSetUp($operation, $run);

        return $this;
    }

    /**
     * Lock the operation.
     *
     * @param bool $throw throw exception if given value is true
     * @return void
     * @throws Exception
     */
    public function lock($throw = true)
    {
        if ($this->isLocked() && $throw) {
            throw new Exception('The operation is locked. Make sure that another process is running.');
        }

        $this->persist($this->getOperation(), true);
    }

    /**
     * Unlock the operation.
     *
     * @return void
     * @throws Exception
     */
    public function unlock()
    {
        $operation = $this->getOperation();

        if ($operation) {
            // 저장에 실패하면 진행 상태와 잠금을 그대로 둔다.
            $operation = clone $operation;

            if ($operation->isInProgress()) {
                $operation->timeover() ? $operation->expired() : $operation->failed();
            }

            if (! $operation->getCompletedAt()) {
                $operation->completedAt(Carbon::now()->toDateTimeString());
            }
        }

        $this->persist($operation, false);
    }

    /**
     * Determine if the operation is locked.
     *
     * @return bool
     */
    public function isLocked()
    {
        $this->ensureLoaded();

        return (bool) ($this->data['lock'] ?? false);
    }

    public function getId(): ?string
    {
        $this->ensureLoaded();

        return $this->data['id'] ?? null;
    }

    /**
     * 설정 변경이 끝날 때까지 다른 작업이 잠금을 인계받지 못하게 한다.
     * 콜백에서 작업 파일을 다시 읽거나 저장하지 않는다.
     */
    public function assertOwner(?string $id, ?callable $action = null): void
    {
        if ($id === null || $id !== $this->getId() || ! $this->isLocked()) {
            throw new RuntimeException('The operation was changed by another process.');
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

        if ($id !== $this->getId() || $this->isLocked() || ! $this->isReady()) {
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
    public function write()
    {
        $this->persist($this->getOperation());
    }

    /**
     * Save current data
     *
     * @return void
     */
    public function save()
    {
        $this->write();
    }

    /**
     * Get current operation type.
     *
     * @return mixed|null
     */
    public function getType()
    {
        $this->ensureLoaded();

        return $this->data['type'] ?? null;
    }

    /**
     * Get the operation.
     *
     * @param string|null $type operation type
     * @return Operation|null
     */
    public function getOperation($type = null)
    {
        $this->ensureLoaded();
        $type = $type ?: $this->getType();

        if ($type === null) {
            return null;
        }

        if (! isset($this->operations[$type])) {
            $this->operations[$type] = $this->createOperation($type);
        }

        return $this->operations[$type];
    }

    /**
     * Determine if the current operation type is core.
     *
     * @return bool
     */
    public function isCore()
    {
        return $this->getType() === static::TYPE_CORE;
    }

    /**
     * Determine if the current operation type is plugin.
     *
     * @return bool
     */
    public function isPlugin()
    {
        return $this->getType() === static::TYPE_PLUGIN;
    }

    /**
     * Determine if the current operation type is private.
     *
     * @return bool
     */
    public function isPrivate()
    {
        return $this->getType() === static::TYPE_PRIVATE;
    }

    /**
     * Set default operation information.
     *
     * @param Operation $operation the operation
     * @param bool $run set status to running
     * @return void
     */
    protected function defaultSetUp(Operation $operation, $run = true)
    {
        $this->data['id'] = bin2hex(random_bytes(16));
        $run ? $operation->running() : $operation->ready();

        $operation->log(null)->expiresAt(null)->completedAt(null)->resetExecution();
    }

    /**
     * Create a new operation instance.
     *
     * @param string $type the operation type
     * @return Operation|null
     */
    protected function createOperation($type)
    {
        $data = $this->data['operations'][$type] ?? [];

        return match ($type) {
            static::TYPE_CORE => $this->createCoreOperation($data),
            static::TYPE_PLUGIN => $this->createPluginOperation($data),
            static::TYPE_PRIVATE => $this->createPrivateOperation($data),
            default => null,
        };
    }

    /**
     * Create a core operation.
     *
     * @param array $data raw data
     * @return CoreOperation
     */
    protected function createCoreOperation(array $data)
    {
        return new CoreOperation($data);
    }

    /**
     * Create a plugin operation.
     *
     * @param array $data $data raw data
     * @return PluginOperation
     */
    protected function createPluginOperation(array $data)
    {
        return new PluginOperation($data);
    }

    /**
     * Create a private plugin operation.
     *
     * @param array $data $data raw data
     * @return PrivateOperation
     */
    protected function createPrivateOperation(array $data)
    {
        return new PrivateOperation($data);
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
            if (! flock($file, LOCK_EX | LOCK_NB) || fwrite($file, $id) !== strlen($id) || ! fflush($file)) {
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
                'id' => $id, 'pid' => getmypid(), 'host' => gethostname() ?: null,
                'device' => $stat['dev'], 'inode' => $stat['ino'],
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
                'id' => null, 'type' => null, 'status' => 'unknown', 'locked' => null,
                'expired' => false, 'process' => 'unknown', 'pid' => null, 'host' => null, 'elapsed_seconds' => null,
                'started_at' => null, 'completed_at' => null, 'log_path' => null,
                'last_error' => self::maskLog($e->getMessage()),
                'error_code' => null, 'error_message' => null,
                'recoverable' => false,
                'recovery_reason' => 'State is unreadable or corrupt. Preserve it and check storage permissions; recovery is refused.',
                'diagnostic' => true, 'recovered' => false,
            ];
        }
    }

    private function describe(?string $process = null): array
    {
        $operation = $this->getOperation();
        $data = $operation?->toArray() ?? [];
        $expired = (bool) $operation?->timeover() || (bool) $operation?->isExpired();
        $process ??= $this->processStatus();
        $status = $operation?->getStatus() ?? 'unknown';
        if (! in_array($status, ['ready', 'running', 'succeed', 'failed', 'expired'], true)) {
            $status = 'unknown';
        }
        if ($expired && in_array($status, ['ready', 'running'], true)) {
            $status = 'expired';
        } elseif ($status === 'running' && $process !== 'running') {
            $status = 'unknown';
        }

        $reason = match (true) {
            ! $operation => 'No operation has been recorded.',
            isset($data['recovered_at']) => 'Already recovered. Review the cause before starting a new operation.',
            $process === 'running' => 'The process is still running. A time limit is not proof of termination.',
            $process !== 'ended' => 'Process termination cannot be confirmed. Check the worker host and preserve the state.',
            ! in_array($status, ['failed', 'expired'], true) => 'Only ended failed or expired operations can be recovered.',
            $this->getId() === null => 'The operation has no verifiable owner.',
            default => null,
        };

        return [
            'id' => $this->getId(), 'type' => $this->getType(), 'status' => $status,
            'locked' => $this->isLocked(), 'expired' => $expired, 'process' => $process,
            'pid' => $data['process']['pid'] ?? null, 'host' => $data['process']['host'] ?? null,
            'elapsed_seconds' => isset($data['started_at'])
                ? max(0, (int) Carbon::parse($data['started_at'])->diffInSeconds(Carbon::now(), false)) : null,
            'started_at' => $data['started_at'] ?? null,
            'completed_at' => $data['completed_at'] ?? null,
            'last_error' => isset($data['last_error']) ? self::maskLog($data['last_error']) : null,
            'error_code' => $operation?->getErrorCode(),
            'error_message' => $operation?->getErrorMessage() !== null
                ? self::maskLog($operation->getErrorMessage()) : null,
            'log_path' => $data['log'] ?? null,
            'recoverable' => $reason === null, 'recovery_reason' => $reason,
            'diagnostic' => false, 'recovered' => isset($data['recovered_at']),
        ];
    }

    private function processPath(string $id): string
    {
        return dirname($this->path).'/.operation-'.$id.'.lock';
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
                $lease === false || ! @flock($lease, LOCK_EX | LOCK_NB)
                || ! $this->matchesProcessLease($lease, $id)
            ) {
                throw new RuntimeException('The process is running or its ownership cannot be confirmed.');
            }

            // Recheck the target while holding both locks, including expiration.
            $status = $this->describe('ended');
            if (! $status['recoverable'] || $id !== $this->getId()) {
                throw new RuntimeException($status['recovery_reason'] ?? 'The operation owner changed.');
            }

            $backup = $this->path.'.recovery-'.bin2hex(random_bytes(8)).'.json';
            $archive = @fopen($backup, 'x+b');
            if ($archive === false) {
                throw new RuntimeException('Cannot create the recovery backup. State was not changed.');
            }
            $archived = false;
            try {
                if (
                    ! @chmod($backup, 0600)
                    || fwrite($archive, $this->persisted) !== strlen($this->persisted)
                    || ! fflush($archive) || ! fsync($archive)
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

            $operation = clone $this->getOperation();
            $status['status'] === 'expired' ? $operation->expired() : $operation->failed();
            $now = Carbon::now()->toDateTimeString();
            $operation->completedAt($operation->getCompletedAt() ?: $now)->recoveredAt($now);
            $data = $this->data;
            $data['lock'] = false;
            $data['operations'][$this->getType()] = $operation->toArray();
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $this->replaceFile($json);
            $this->persisted = $json;
            $this->data = $data;
            $this->operations[$this->getType()] = $operation;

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
            $relative = $this->getOperation()?->getLogFile();
            $storagePath ??= dirname($this->path);
            $root = realpath($storagePath.'/logs');
            $path = is_string($relative) && preg_match('~^logs/[^/\\\\\\\\]+\\.log$~D', $relative)
                ? realpath($storagePath.'/'.$relative) : false;
            if (! $root || ! $path || dirname($path) !== $root || ! is_file($path)) {
                throw new RuntimeException('The operation log is missing or outside the log directory.');
            }
            $file = @fopen($path, 'rb');
            if ($file === false) {
                throw new RuntimeException('The operation log is not readable. Check storage permissions.');
            }
            try {
                $size = fstat($file)['size'];
                $truncated = $size > 262144;
                if ($truncated && fseek($file, -262144, SEEK_END) !== 0) {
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

                return ['text' => self::maskLog($text), 'error' => null, 'truncated' => $truncated];
            } finally {
                fclose($file);
            }
        } catch (Throwable $e) {
            return ['text' => null, 'error' => self::maskLog($e->getMessage()), 'truncated' => false];
        }
    }

    public static function maskLog(string $text): string
    {
        $text = preg_replace('/\\x1b\\[[0-?]*[ -\\/]*[@-~]|[\\x00-\\x08\\x0b-\\x1f\\x7f]/', '', $text);
        $text = preg_replace('~-----BEGIN [^-]*PRIVATE KEY-----.*?(?:-----END [^-]*PRIVATE KEY-----|$)~s', '[REDACTED PRIVATE KEY]', $text);
        $text = preg_replace('~\\A.*?-----END [^-]*PRIVATE KEY-----~s', '[REDACTED PRIVATE KEY]', $text);
        $text = preg_replace('~^[A-Za-z0-9+/=]{40,}$~m', '[REDACTED KEY MATERIAL]', $text);
        $text = preg_replace('~([a-z][a-z0-9+.-]*://)[^\\s/@]+(?::[^\\s/@]*)?@~i', '$1[REDACTED]@', $text);
        $text = preg_replace('~\\b(Bearer|Basic)\\s+[A-Za-z0-9+/_.=:-]+~i', '$1 [REDACTED]', $text);
        $text = preg_replace('~\\b((?:set-)?cookie|authorization|proxy-authorization)\\s*:\\s*[^\\r\\n]*~i', '$1: [REDACTED]', $text);
        $text = preg_replace('~\\b(?:gh[pousr]_[A-Za-z0-9_]+|github_pat_[A-Za-z0-9_]+|xox[baprs]-[A-Za-z0-9-]+)\\b~', '[REDACTED]', $text);
        $text = preg_replace('~(--[a-z0-9_-]*(?:password|secret|token|key))\\s+(?:"[^"]*"|\\\'[^\\\']*\\\'|\\S+)~i', '$1 [REDACTED]', $text);
        $pattern = <<<'REGEX'
~((?:["']?)(?:[a-z0-9_.-]*(?:password|passwd|secret|token|api[_-]?key|app_key|private_key|access_key|db_username|authorization|cookie|credential)[a-z0-9_.-]*)(?:["']?)\s*[:=]\s*)(?:"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|[^\s,;&]+)~i
REGEX;
        $text = preg_replace($pattern, '$1[REDACTED]', $text);

        return $text;
    }

    private function ensureLoaded(): void
    {
        if ($this->data === null) {
            $this->load();
        }
    }

    /**
     * Keep the lock until the caller closes the file.
     *
     * @param resource $file
     * @param int $lock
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
            clearstatcache(true, $this->path);
            $current = @stat($this->path);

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

        if ($json === false || ! $stat || strlen($json) !== $stat['size']) {
            throw new RuntimeException('Could not read the operation file.');
        }

        return $json;
    }

    private function persist(?Operation $operation, ?bool $lock = null): void
    {
        $data = $this->data;

        if ($lock !== null) {
            $data['lock'] = $lock;
        }

        if ($operation) {
            $data['operations'][$this->getType()] = $operation->toArray();
        }

        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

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

        $this->persisted = $json;
        $this->data = $data;

        if ($operation) {
            $this->operations[$this->getType()] = $operation;
        }
    }

    /**
     * @return resource
     */
    private function lockCurrentFile()
    {
        $file = @fopen($this->path, 'r+b');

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
        $path = is_link($this->path) ? realpath($this->path) : $this->path;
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
                if (! @link($temporary, $this->path)) {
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
}
