<?php

/**
 * Class Operator
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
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
use Xpressengine\Foundation\Operations\OperationDiagnostic;
use Xpressengine\Foundation\Operations\OperationId;
use Xpressengine\Foundation\Operations\PluginOperation;
use Xpressengine\Foundation\Operations\PrivateOperation;
use Xpressengine\Support\LogMasker;

/**
 * Class Operator
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin Operation
 * @method string|null getVersion()
 * @method CoreOperation|null version(string $version)
 */
final class Operator
{
    public const string TYPE_CORE = 'core';

    public const string TYPE_PLUGIN = 'plugin';

    public const string TYPE_PRIVATE = 'private';

    private const array ALLOWED_OPERATION_TYPES = [
        self::TYPE_CORE,
        self::TYPE_PLUGIN,
        self::TYPE_PRIVATE,
    ];

    /** 중단 여부는 조회 시 판단하므로 상태 파일에는 기록하지 않는다. */
    private const array STORED_STATUSES = [
        Operation::STATUS_READY,
        Operation::STATUS_RUNNING,
        Operation::STATUS_SUCCEED,
        Operation::STATUS_FAILED,
        Operation::STATUS_EXPIRED,
    ];

    private const array RECOVERABLE_STATUSES = [
        Operation::STATUS_FAILED,
        Operation::STATUS_EXPIRED,
        'interrupted',
    ];

    /**
     * @var array<string, mixed>|null
     */
    private ?array $operationFilePayload = null;

    /**
     * 마지막으로 읽거나 저장한 작업 파일의 내용. 파일이 없으면 null.
     */
    private ?string $persisted;

    /**
     * @var array{core?: CoreOperation, plugin?: PluginOperation, private?: PrivateOperation}
     */
    private array $cachedOperationsByType = [];

    /**
     * 상태 파일 경로와 선택적 코어 복구 서비스를 등록한다. 파일은 최초 조회 시 읽는다.
     */
    public function __construct(
        private readonly string $operationFilePath,
        private readonly ?CoreUpdateRecovery $coreRecovery = null,
    ) {
        // 손상된 파일도 변경 없이 진단할 수 있도록 조회 시점에 읽는다.
    }

    /**
     * 현재 작업의 메서드를 호출한다.
     *
     * @param string $name 메서드 이름
     *
     * @return mixed
     */
    public function __call(string $name, array $arguments)
    {
        $operation = $this->getOperation();

        if ($operation === null || ! is_callable([$operation, $name])) {
            return null;
        }

        return $operation->{$name}(...$arguments);
    }

    /**
     * 파일에서 작업 상태를 읽는다.
     *
     * @throws JsonException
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
     * 현재 작업 상태를 파일에 기록한다.
     */
    public function write(): void
    {
        $this->persist($this->getOperation());
    }

    /**
     * 현재 작업 상태를 저장한다.
     */
    public function save(): void
    {
        $this->write();
    }

    /**
     * 코어 업데이트 작업을 준비한다.
     *
     * @param bool $run 실행 중 상태로 시작할지 여부
     */
    public function setCoreMode(bool $run = true): self
    {
        $this->ensureLoaded();
        $this->operationFilePayload['type'] = self::TYPE_CORE;
        $this->initializeOperationStatus($this->getCoreOperation(), $run);

        return $this;
    }

    /**
     * 플러그인 작업의 실행 상태와 로그 경로를 초기화한다.
     */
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

    /**
     * 개별 작업의 실행 상태와 로그 경로를 초기화한다.
     */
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
     * 현재 상태 파일에 기록된 작업 소유자 ID를 반환한다.
     */
    public function getId(): ?string
    {
        $this->ensureLoaded();

        return $this->operationFilePayload['id'] ?? null;
    }

    /**
     * 현재 작업 유형을 반환한다.
     *
     * @return string|null
     */
    public function getType(): ?string
    {
        $this->ensureLoaded();

        return $this->operationFilePayload['type'] ?? null;
    }

    /**
     * 지정한 종류 또는 현재 작업에 해당하는 객체를 반환한다.
     */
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
     * 코어 업데이트 작업인지 확인한다.
     */
    public function isCore(): bool
    {
        return $this->getType() === self::TYPE_CORE;
    }

    /**
     * 플러그인 작업인지 확인한다.
     */
    public function isPlugin(): bool
    {
        return $this->getType() === self::TYPE_PLUGIN;
    }

    /**
     * 비공개 패키지 작업인지 확인한다.
     */
    public function isPrivate(): bool
    {
        return $this->getType() === self::TYPE_PRIVATE;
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

        $this->persist(
            $this->getOperation(),
            lock: true,
        );
    }

    /**
     * 작업 잠금을 해제한다.
     *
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
            if ($operation->hasTimedOut()) {
                $operation->expired();
            } else {
                $operation->failed();
            }
        }

        if (! $operation->getCompletedAt()) {
            $operation->completedAt(Carbon::now()->toDateTimeString());
        }

        $this->persist(
            $operation,
            lock: false,
        );
    }

    /**
     * 작업이 잠겨 있는지 확인한다.
     */
    public function isLocked(): bool
    {
        $this->ensureLoaded();

        return (bool) ($this->operationFilePayload['lock'] ?? false);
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
     * 명령 실행과 정리가 끝날 때까지 프로세스 잠금을 유지한다.
     * 조회와 복구 시 같은 inode를 확인해야 하므로 잠금 파일을 삭제하지 않는다.
     * 부모가 먼저 종료돼도 Composer 자식 프로세스가 잠금을 유지하도록 close-on-exec을 설정하지 않는다.
     *
     * @return resource
     */
    public function startProcess()
    {
        $id = $this->getId();

        if ($id === null) {
            throw new RuntimeException(
                'The operation has no owner.',
            );
        }

        $file = @fopen($this->processPath($id), 'x+b');

        if ($file === false) {
            throw new RuntimeException(
                'Cannot create the operation process lease.',
            );
        }

        try {
            if (
                ! flock($file, LOCK_EX | LOCK_NB)
                || fwrite($file, $id) !== strlen($id)
                || ! fflush($file)
            ) {
                throw new RuntimeException(
                    'Cannot claim the operation process lease.',
                );
            }

            if (! @chmod($this->processPath($id), 0600)) {
                throw new RuntimeException(
                    'Cannot secure the operation process lease.',
                );
            }

            $stat = fstat($file);

            if ($stat === false) {
                throw new RuntimeException(
                    'Cannot identify the operation process lease.',
                );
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

        $this->lastError(
            'The operation failed before starting. Inspect its launch log.',
        );

        $this->unlock();

        return true;
    }

    /**
     * 작업 상태와 잠금을 변경하지 않고 조회한다.
     *
     * @return array{
     *     id: string|null,
     *     type: string|null,
     *     status: string,
     *     locked: bool|null,
     *     expired: bool,
     *     process: string,
     *     pid: int|null,
     *     host: string|null,
     *     elapsed_seconds: int|null,
     *     started_at: string|null,
     *     completed_at: string|null,
     *     log_path: string|null,
     *     last_error: string|null,
     *     error_code: int|null,
     *     error_message: string|null,
     *     recoverable: bool,
     *     recovery_reason: string|null,
     *     diagnostic: bool,
     *     recovered: bool,
     * }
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
                'recovery_reason' => OperationDiagnostic::StateCorrupt->value,
                'diagnostic' => true,
                'recovered' => false,
            ];
        }
    }

    /**
     * 요청자가 지정한 경로 대신 현재 작업 로그의 마지막 256 KiB만 읽는다.
     *
     * @return array{
     *     text: string|null,
     *     error: string|null,
     *     truncated: bool,
     * }
     */
    public function readLog(?string $id = null, ?string $storagePath = null): array
    {
        try {
            if ($id !== null && $id !== $this->getId()) {
                throw new RuntimeException(
                    OperationDiagnostic::LogOwnerChanged->value,
                );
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

    /**
     * 조회한 작업 ID가 일치할 때만 원본 JSON을 백업하고 복구한다.
     * 복구가 끝날 때까지 상태 파일과 프로세스 잠금을 유지한다.
     *
     * @return string 복구 전 상태를 보관한 백업 파일 경로
     */
    public function recover(string $id): string
    {
        $this->load();

        if ($id !== $this->getId()) {
            throw new RuntimeException(
                OperationDiagnostic::OwnerChanged->value,
            );
        }

        $state = $this->lockCurrentFile();
        $lease = null;

        try {
            $status = $this->describe();

            if (! $status['recoverable']) {
                throw new RuntimeException(
                    $status['recovery_reason'],
                );
            }

            $lease = @fopen($this->processPath($id), 'rb');

            if (
                $lease === false
                || ! @flock($lease, LOCK_EX | LOCK_NB)
                || ! $this->matchesProcessLease($lease, $id)
            ) {
                throw new RuntimeException(
                    OperationDiagnostic::WorkerLeaseUnconfirmed->value,
                );
            }

            // 두 잠금을 확보한 뒤 작업 ID와 만료 여부를 다시 확인한다.
            $status = $this->describe('ended');

            if (! $status['recoverable'] || $id !== $this->getId()) {
                throw new RuntimeException(
                    $status['recovery_reason'] ?? OperationDiagnostic::OwnerChanged->value,
                );
            }

            $backup = $this->createRecoveryBackup();

            if ($this->isCore() && $this->isLocked()) {
                $this->coreRecovery?->recover($id);
            }

            $operation = clone $this->getOperation();

            if ($status['status'] === 'expired') {
                $operation->expired();
            } else {
                $operation->failed();
            }

            $now = Carbon::now()->toDateTimeString();
            $operation->completedAt($operation->getCompletedAt() ?: $now)
                ->recoveredAt($now);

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
     * 기존 실행 기록을 초기화하고 이전 호출 형식의 로그 경로와 실행 여부를 해석한다.
     */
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

        if ($runFlagOrLogFile) {
            $operation->running();
        } else {
            $operation->ready();
        }

        $operation->startedAt(Carbon::now()->toDateTimeString())
            ->expiresAt(null)
            ->completedAt(null)
            ->errorCode(0)
            ->errorMessage(null);
    }

    /**
     * 현재 상태에 대응하는 코어 작업 객체를 가져온다.
     */
    private function getCoreOperation(): CoreOperation
    {
        return $this->cachedOperationsByType[self::TYPE_CORE] ??= new CoreOperation(
            $this->operationFilePayload['operations'][self::TYPE_CORE] ?? [],
        );
    }

    /**
     * 현재 상태에 대응하는 플러그인 작업 객체를 가져온다.
     */
    private function getPluginOperation(): PluginOperation
    {
        return $this->cachedOperationsByType[self::TYPE_PLUGIN] ??= new PluginOperation(
            $this->operationFilePayload['operations'][self::TYPE_PLUGIN] ?? [],
        );
    }

    /**
     * 현재 상태에 대응하는 개별 작업 객체를 가져온다.
     */
    private function getPrivateOperation(): PrivateOperation
    {
        return $this->cachedOperationsByType[self::TYPE_PRIVATE] ??= new PrivateOperation(
            $this->operationFilePayload['operations'][self::TYPE_PRIVATE] ?? [],
        );
    }

    /**
     * 저장된 상태와 프로세스 상태를 조합해 복구 가능 여부를 판단한다.
     *
     * @param string|null $process 잠금을 확보한 호출자가 확인한 프로세스 상태
     *
     * @return array<string, mixed>
     */
    private function describe(?string $process = null): array
    {
        $operation = $this->getOperation();

        $operationSnapshot = $operation?->toArray() ?? [];
        $expired = (bool) $operation?->timeover() || (bool) $operation?->isExpired();

        $process ??= $this->processStatus();
        $storedStatus = $operation?->getStatus() ?? 'unknown';

        // 저장된 상태와 실제 프로세스 상태를 구분한다.
        $status = match ($storedStatus) {
            'ready' => $expired ? 'expired' : 'ready',
            'running' => match (true) {
                $expired => 'expired',
                $process === 'running' => 'running',
                $process === 'ended' && $this->isLocked() => 'interrupted',
                default => 'unknown',
            },

            'succeed', 'failed', 'expired' => $storedStatus,
            default => 'unknown',
        };

        $reason = $this->recoveryReason(
            $operation,
            $operationSnapshot,
            $status,
            $process,
        );

        $startedAt = $operationSnapshot['started_at'] ?? null;
        $elapsedSeconds = null;

        if ($startedAt !== null) {
            $started = Carbon::parse($startedAt);
            $seconds = (int) $started->diffInSeconds(
                Carbon::now(),
                absolute: false,
            );
            $elapsedSeconds = max(0, $seconds);
        }

        $lastError = null;

        if (isset($operationSnapshot['last_error'])) {
            $lastError = LogMasker::mask($operationSnapshot['last_error']);
        }

        $errorMessage = $operation?->getErrorMessage();

        if ($errorMessage !== null) {
            $errorMessage = LogMasker::mask($errorMessage);
        }

        return [
            'id' => $this->getId(),
            'type' => $this->getType(),
            'status' => $status,
            'locked' => $this->isLocked(),
            'expired' => $expired,

            'process' => $process,
            'pid' => $operationSnapshot['process']['pid'] ?? null,
            'host' => $operationSnapshot['process']['host'] ?? null,

            'elapsed_seconds' => $elapsedSeconds,
            'started_at' => $startedAt,
            'completed_at' => $operationSnapshot['completed_at'] ?? null,

            'last_error' => $lastError,
            'error_code' => $operation?->getErrorCode(),
            'error_message' => $errorMessage,
            'log_path' => $operationSnapshot['log'] ?? null,

            'recoverable' => $reason === null,
            'recovery_reason' => $reason,
            'diagnostic' => false,
            'recovered' => isset($operationSnapshot['recovered_at']),
        ];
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
            $operation === null => OperationDiagnostic::NoRecord->value,
            isset($operationSnapshot['recovered_at']) => OperationDiagnostic::AlreadyRecovered->value,

            $process === 'running' => OperationDiagnostic::WorkerRunning->value,
            $process !== 'ended' => OperationDiagnostic::WorkerUnconfirmed->value,

            ! in_array($status, self::RECOVERABLE_STATUSES, strict: true) => OperationDiagnostic::NotRecoverable->value,

            $this->getId() === null => OperationDiagnostic::OwnerUnverified->value,

            default => null,
        };
    }

    /**
     * 복구 직전의 원본 JSON을 별도 파일에 저장하고 백업 경로를 반환한다.
     */
    private function createRecoveryBackup(): string
    {
        $backup = $this->operationFilePath.'.recovery-'.bin2hex(random_bytes(8)).'.json';
        $archive = @fopen($backup, 'x+b');

        if ($archive === false) {
            throw new RuntimeException(
                OperationDiagnostic::BackupCreateFailed->value,
            );
        }

        $archived = false;

        try {
            if (
                ! @chmod($backup, 0600)
                || fwrite($archive, $this->persisted) !== strlen($this->persisted)
                || ! fflush($archive)
                || ! fsync($archive)
            ) {
                throw new RuntimeException(
                    OperationDiagnostic::BackupWriteFailed->value,
                );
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

    /**
     * 작업 ID에 대응하는 프로세스 잠금 파일 경로를 반환한다.
     */
    private function processPath(string $id): string
    {
        return dirname($this->operationFilePath).'/.operation-'.$id.'.lock';
    }

    /**
     * 잠금 소유자를 확인할 수 없으면 종료로 간주하지 않는다.
     *
     * @return 'running'|'ended'|'unknown'
     */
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

            // 잠금 상속이 보장되지 않는 환경에서는 자식 프로세스의 종료를 단정하지 않는다.
            $ended = PHP_OS_FAMILY !== 'Windows' && $this->matchesProcessLease($file, $id);

            return $ended ? 'ended' : 'unknown';
        } finally {
            fclose($file);
        }
    }

    /**
     * @param resource $file
     */
    private function matchesProcessLease($file, string $id): bool
    {
        $process = $this->getOperation()?->toArray()['process'] ?? [];
        $stat = fstat($file);
        $path = $this->processPath($id);

        clearstatcache(
            clear_realpath_cache: true,
            filename: $path,
        );
        $current = @stat($path);

        if ($stat === false || $current === false) {
            return false;
        }

        return ($process['id'] ?? null) === $id
            && ($process['device'] ?? null) === $stat['dev']
            && ($process['inode'] ?? null) === $stat['ino']
            && $current['dev'] === $stat['dev']
            && $current['ino'] === $stat['ino']
            && rewind($file)
            && stream_get_contents($file) === $id;
    }

    /**
     * 로그 디렉터리 바로 아래에 있는 현재 작업의 로그 파일만 허용한다.
     */
    private function resolveLogPath(?string $storagePath): string
    {
        $relative = $this->getOperation()?->getLogFile();
        $storagePath ??= dirname($this->operationFilePath);
        $root = realpath($storagePath.'/logs');
        $path = is_string($relative) && preg_match('~^logs/[^/\\\\\\\\]+\\.log$~D', $relative)
            ? realpath($storagePath.'/'.$relative)
            : false;

        if (
            $root === false
            || $path === false
            || dirname($path) !== $root
            || ! is_file($path)
        ) {
            throw new RuntimeException(
                OperationDiagnostic::LogMissing->value,
            );
        }

        return $path;
    }

    /**
     * @return array{
     *     text: string,
     *     error: null,
     *     truncated: bool,
     * }
     */
    private function readLogTail(string $path): array
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            throw new RuntimeException(
                OperationDiagnostic::LogUnreadable->value,
            );
        }

        try {
            $size = fstat($file)['size'];
            $truncated = $size > 262_144;

            if ($truncated && fseek($file, -262_144, SEEK_END) !== 0) {
                throw new RuntimeException(
                    OperationDiagnostic::LogReadFailed->value,
                );
            }

            $text = stream_get_contents($file);

            if ($text === false) {
                throw new RuntimeException(
                    OperationDiagnostic::LogReadFailed->value,
                );
            }

            // 잘린 첫 줄에는 민감 정보의 일부가 남을 수 있다.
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
     * 캐시된 상태가 없을 때만 작업 파일을 읽는다.
     */
    private function ensureLoaded(): void
    {
        if ($this->operationFilePayload === null) {
            $this->load();
        }
    }

    /**
     * 공유 잠금으로 상태 파일을 읽고 파일이 없을 때만 null을 반환한다.
     */
    private function readOperationFile(): ?string
    {
        clearstatcache(
            clear_realpath_cache: true,
            filename: $this->operationFilePath,
        );

        if (! file_exists($this->operationFilePath) && ! is_link($this->operationFilePath)) {
            return null;
        }

        $file = is_file($this->operationFilePath)
            ? @fopen($this->operationFilePath, 'rb')
            : false;

        if ($file === false) {
            throw new RuntimeException(
                'Could not open the operation file for reading.',
            );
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
                : json_decode(
                    $json,
                    associative: true,
                    flags: JSON_THROW_ON_ERROR,
                );
        } catch (JsonException $e) {
            throw new JsonException(
                "Invalid operation file [{$this->operationFilePath}]: ".$e->getMessage(),
                0,
                $e,
            );
        }

        $this->validateOperationState($payload);

        return $payload;
    }

    /**
     * @phpstan-assert array<string, mixed> $payload
     */
    private function validateOperationState(mixed $payload): void
    {
        if (! is_array($payload) || ($payload !== [] && array_is_list($payload))) {
            throw new UnexpectedValueException(
                "Invalid operation file [{$this->operationFilePath}].",
            );
        }

        $validType = ! isset($payload['type']) || $this->isValidOperationType($payload['type']);
        $validId = ! isset($payload['id']) || OperationId::isValid($payload['id']);
        $validLock = ! isset($payload['lock']) || is_bool($payload['lock']);
        $validOperations = ! isset($payload['operations']) || is_array($payload['operations']);

        if (! $validType || ! $validId || ! $validLock || ! $validOperations) {
            throw new UnexpectedValueException(
                'Invalid operation state structure.',
            );
        }

        foreach ($payload['operations'] ?? [] as $operation) {
            if (! is_array($operation)) {
                throw new UnexpectedValueException(
                    'Invalid operation data.',
                );
            }

            $this->validateOperationData($operation);
        }
    }

    private function isValidOperationType(mixed $type): bool
    {
        return in_array($type, self::ALLOWED_OPERATION_TYPES, strict: true);
    }

    /**
     * @param array<string, mixed> $operation
     */
    private function validateOperationData(array $operation): void
    {
        $stringFields = [
            'status',
            'log',
            'expires_at',
            'completed_at',
            'started_at',
            'last_error',
            'recovered_at',
            'error_message',
        ];

        foreach ($stringFields as $key) {
            if (isset($operation[$key]) && ! is_string($operation[$key])) {
                throw new UnexpectedValueException(
                    'Invalid operation field: '.$key,
                );
            }
        }

        if (isset($operation['error_code']) && ! is_int($operation['error_code'])) {
            throw new UnexpectedValueException(
                'Invalid operation error code.',
            );
        }

        if (isset($operation['process'])) {
            $this->validateProcessData($operation['process']);
        }

        $status = $operation['status'] ?? null;

        if ($status !== null && ! in_array($status, self::STORED_STATUSES, strict: true)) {
            throw new UnexpectedValueException(
                'Invalid operation status.',
            );
        }

        foreach (['expires_at', 'started_at', 'completed_at', 'recovered_at'] as $key) {
            if (! empty($operation[$key])) {
                Carbon::parse($operation[$key]);
            }
        }
    }

    /**
     * 상태 파일에 기록된 프로세스 식별 정보의 자료형을 검사한다.
     */
    private function validateProcessData(mixed $process): void
    {
        if (! is_array($process)) {
            throw new UnexpectedValueException(
                'Invalid operation process data.',
            );
        }

        foreach (['id', 'host'] as $key) {
            if (isset($process[$key]) && ! is_string($process[$key])) {
                throw new UnexpectedValueException(
                    'Invalid operation process identity.',
                );
            }
        }

        foreach (['pid', 'device', 'inode'] as $key) {
            if (isset($process[$key]) && ! is_int($process[$key])) {
                throw new UnexpectedValueException(
                    'Invalid operation process identity.',
                );
            }
        }
    }

    /**
     * 작업 정보와 잠금 상태를 저장한 뒤 메모리의 상태를 갱신한다.
     */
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

        if ($operation instanceof CoreOperation) {
            $this->cachedOperationsByType[self::TYPE_CORE] = $operation;
        } elseif ($operation instanceof PrivateOperation) {
            $this->cachedOperationsByType[self::TYPE_PRIVATE] = $operation;
        } elseif ($operation instanceof PluginOperation) {
            $this->cachedOperationsByType[self::TYPE_PLUGIN] = $operation;
        }
    }

    /**
     * @return resource
     */
    private function lockCurrentFile()
    {
        $file = @fopen($this->operationFilePath, 'r+b');

        if ($file === false) {
            throw new RuntimeException(
                'Could not open the operation file for writing.',
            );
        }

        try {
            if ($this->readLocked($file, LOCK_EX) !== $this->persisted) {
                throw new RuntimeException(
                    'The operation was changed by another process.',
                );
            }

            return $file;
        } catch (Throwable $e) {
            fclose($file);

            throw $e;
        }
    }

    /**
     * 호출자가 파일을 닫을 때까지 잠금을 유지한다.
     *
     * @param resource $file
     */
    private function readLocked($file, int $lock): string
    {
        if (! @flock($file, $lock)) {
            throw new RuntimeException(
                'Could not lock the operation file.',
            );
        }

        $stat = fstat($file);

        // 잠금을 기다리는 사이 파일이 교체되면 이전 파일의 잠금으로는 쓸 수 없다.
        if ($lock === LOCK_EX) {
            clearstatcache(
                clear_realpath_cache: true,
                filename: $this->operationFilePath,
            );
            $current = @stat($this->operationFilePath);

            if (
                ! $current
                || ! $stat
                || $current['dev'] !== $stat['dev']
                || $current['ino'] !== $stat['ino']
            ) {
                throw new RuntimeException(
                    'The operation was changed by another process.',
                );
            }
        }

        $json = @stream_get_contents($file);

        if (
            $json === false
            || ! $stat
            || strlen($json) !== $stat['size']
        ) {
            throw new RuntimeException(
                'Could not read the operation file.',
            );
        }

        return $json;
    }

    /**
     * 같은 디렉터리에 임시 파일을 쓴 뒤 상태 파일을 교체한다.
     */
    private function replaceFile(string $json): void
    {
        $path = is_link($this->operationFilePath)
            ? realpath($this->operationFilePath)
            : $this->operationFilePath;

        $directory = $path === false ? false : realpath(dirname($path));
        $temporary = $directory === false ? false : @tempnam($directory, '.operation-');

        if ($temporary === false) {
            throw new RuntimeException(
                'Could not create a temporary operation file.',
            );
        }

        try {
            $mode = $this->persisted === null ? 0666 & ~umask() : @fileperms($path);

            if (
                dirname($temporary) !== $directory
                || $mode === false
                || @file_put_contents($temporary, $json) !== strlen($json)
                || ! @chmod($temporary, $mode & 0777)
            ) {
                throw new RuntimeException(
                    'Could not write the operation file.',
                );
            }

            // 첫 저장은 다른 프로세스가 먼저 만든 파일을 덮어쓰지 않는다.
            if ($this->persisted === null) {
                if (! @link($temporary, $this->operationFilePath)) {
                    throw new RuntimeException(
                        'Could not create the operation file without replacing an existing operation.',
                    );
                }
            } elseif (! @rename($temporary, $path)) {
                throw new RuntimeException(
                    'Could not replace the operation file.',
                );
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
