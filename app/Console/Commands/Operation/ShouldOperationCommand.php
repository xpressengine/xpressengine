<?php

/**
 * Class ShouldOperationCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Operation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Operation;

use App\Console\Commands\Concerns\UsesDoctorPreflight;
use App\Console\Commands\Operation\Concerns\RunsComposer;
use App\Console\MultipleOutput;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;
use Throwable;
use Xpressengine\Foundation\Operations\Operation;
use Xpressengine\Foundation\Operator;
use Xpressengine\Support\LogMasker;

/**
 * Class ShouldOperationCommand
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
abstract class ShouldOperationCommand extends Command
{
    use RunsComposer;
    use UsesDoctorPreflight;

    protected const ?string OPERATION_TYPE = null;

    protected const bool CHECK_PLUGIN_REPOSITORY = false;

    /** @var string */
    private $operationLogFile;

    private ?string $operationId = null;

    /** @var resource|null */
    private $processLock;

    /** @var resource|null */
    private $coreUpdateLock;

    /**
     * Operator instance
     *
     * @var Operator
     */
    protected Operator $operator;

    /**
     * ShouldOperationCommand constructor.
     *
     * @param Operator $operator Operator instance
     */
    public function __construct(Operator $operator)
    {
        parent::__construct();

        $this->operator = $operator;

        if (static::OPERATION_TYPE !== null) {
            $this->addOption('operation-id', null, InputOption::VALUE_REQUIRED, 'Queued operation ID');
        }
    }

    /**
     * Run the console command.
     *
     * @param InputInterface $input input
     * @param OutputInterface $output output
     * @return int
     */
    public function run(InputInterface $input, OutputInterface $output): int
    {
        $this->operationId = null;
        /** @var Logger $logger */
        $logger = Log::getLogger();

        if (! $logger instanceof Logger) {
            throw new RuntimeException('Operation logging requires a Monolog logger.');
        }

        $this->operationLogFile = $this->generateOperationLogFile();
        $operationLogPath = $this->resolveOperationLogPath($this->operationLogFile);
        $logStream = fopen($operationLogPath, 'ab');

        if ($logStream === false) {
            throw new RuntimeException("Unable to open operation log file [{$operationLogPath}].");
        }

        $output = new MultipleOutput([
            $output,
            new StreamOutput($logStream),
        ]);

        $logHandler = new StreamHandler($operationLogPath, Level::Debug);
        $logger->pushHandler($logHandler);

        try {
            if (static::OPERATION_TYPE === Operator::TYPE_CORE) {
                $this->acquireCoreUpdateLock();
            }

            $queuedOperationId = static::OPERATION_TYPE === null ? null : $this->prepareQueuedOperation($input);

            try {
                $exitCode = parent::run($input, $output);
            } finally {
                // 명령 검증에 실패해도 실행 전에 읽은 대기 작업만 종료한다.
                if (
                    ($exitCode ?? self::FAILURE) !== self::SUCCESS
                    && $queuedOperationId !== null
                    && $this->operationId === null
                ) {
                    $this->operator->failPending($queuedOperationId, $this->operationLogFile);
                }
            }
        } catch (Throwable $exception) {
            $output->writeln($exception->getMessage(), OutputInterface::OUTPUT_RAW);
            $exceptionCode = (int) $exception->getCode();
            $exitCode = $exceptionCode > 0 && $exceptionCode <= 255 ? $exceptionCode : self::FAILURE;
        } finally {
            if ($this->coreUpdateLock !== null) {
                fclose($this->coreUpdateLock);
                $this->coreUpdateLock = null;
            }

            if (is_resource($this->processLock)) {
                fclose($this->processLock);
                $this->processLock = null;
            }

            $logger->popHandler()->close();
            fclose($logStream);
        }

        return $exitCode;
    }

    /**
     * Start the operation
     *
     * @param string $mode operation mode
     * @param callable $callback callback
     * @param callable|null $onError callback for error
     * @return void
     * @throws Throwable
     */
    protected function start(string $mode, callable $callback, ?callable $onError = null): void
    {
        $timeLimit = $this->getTimeLimit();
        $previousTimeLimit = (int) ini_get('max_execution_time');

        if (
            $this->operator->getType() === $mode
            && $this->operator->isReady()
            && $this->operator->getId() !== null
        ) {
            $this->operator->running();
        } else {
            $this->markOperationMode($mode);
        }

        $this->operator->log($this->operationLogFile);

        if ($timeLimit > 0) {
            $this->operator->expiresAt(Carbon::now()->addSeconds($timeLimit)->toDateTimeString());
        }

        if ($this->coreUpdateLock !== null) {
            $operationId = $this->operator->getId();
            rewind($this->coreUpdateLock);

            if (
                ! ftruncate($this->coreUpdateLock, 0)
                || fwrite($this->coreUpdateLock, $operationId) !== strlen($operationId)
                || ! fflush($this->coreUpdateLock)
            ) {
                throw new RuntimeException('Cannot record the core update owner.');
            }
        }

        $this->processLock = $this->operator->startProcess();
        $this->operator->lock();
        $this->operationId = $this->operator->getId();

        try {
            set_time_limit($timeLimit);

            if ($mode !== Operator::TYPE_CORE) {
                $this->runDoctorPreflight(
                    checkDatabase: true,
                    failureMessage: 'Plugin preflight failed. Run xe:doctor --check-disk-space for details.',
                    checkPluginRepository: static::CHECK_PLUGIN_REPOSITORY,
                    checkDiskSpace: true,
                    additionalDiskPaths: [
                        base_path(),
                        base_path('plugins'),
                        storage_path('app'),
                    ],
                );
            }
            $this->clearCacheBeforeOperation();

            $this->checkTimeLimit();
            $callback($this->operator);
            $this->checkTimeLimit();
            $this->setSucceed();
        } catch (Throwable $exception) {
            $this->whileOperationIsOwned(
                fn () => $this->errorHandle($exception, $onError),
            );
        } finally {
            try {
                if (
                    $this->operator->getId() === $this->operationId
                    && $this->operator->isLocked()
                ) {
                    $this->operator->unlock();
                }
            } finally {
                set_time_limit($previousTimeLimit);
            }
        }
    }

    protected function whileOperationIsOwned(callable $action): void
    {
        $this->operator->assertOwner($this->operationId, $action);
    }

    protected function checkTimeLimit(): void
    {
        $this->operator->assertOwner($this->operationId);

        if ($this->operator->timeover()) {
            throw new RuntimeException('The operation timed out.');
        }
    }

    /**
     * Handle error for the operation.
     *
     * @param Throwable $e exception
     * @param callable|null $callback callback
     * @return void
     * @throws Throwable
     */
    protected function errorHandle(Throwable $e, ?callable $callback = null): void
    {
        $message = LogMasker::mask($e->getMessage());
        $this->operator->getOperation()->errorCode((int) $e->getCode() ?: 1);
        $this->operator->getOperation()->errorMessage(trim(explode("\n", $message, 2)[0]));
        $this->operator->lastError($message);

        if ($this->operator->timeover()) {
            $this->operator->expired();
        } else {
            // Unlock persists the failure after the state lock is released.
            $this->operator->failed();
            $this->operator->errorCode((int) $e->getCode() ?: 1);
        }

        if (is_callable($callback) === true) {
            $callback($e);
        }

        throw $e;
    }

    /**
     * Start the core operation
     *
     * @param callable $callback callback
     * @param callable|null $onError callback for error
     * @return void
     * @throws Throwable
     */
    protected function startCore(callable $callback, ?callable $onError = null): void
    {
        $this->start(Operator::TYPE_CORE, $callback, $onError);
    }

    /**
     * Start the plugin operation
     *
     * @param callable $callback callback
     * @param callable|null $onError callback for error
     * @return void
     * @throws Throwable
     */
    protected function startPlugin(callable $callback, ?callable $onError = null): void
    {
        $this->start(Operator::TYPE_PLUGIN, $callback, $onError);
    }

    /**
     * Start the private plugin operation
     *
     * @param callable $callback callback
     * @param callable|null $onError callback for error
     * @return void
     * @throws Throwable
     */
    protected function startPrivate(callable $callback, ?callable $onError = null): void
    {
        $this->start(Operator::TYPE_PRIVATE, $callback, $onError);
    }

    /**
     * Run cache clear.
     *
     * @param bool $exceptProxy except proxy when clears the cache
     * @return int
     * @throws Exception
     */
    protected function clearCache(bool $exceptProxy = false): int
    {
        $this->components->warn('Clears the cache before the operation run.');
        $cacheClearExitCode = $this->call('cache:clear', ['--except-proxy' => $exceptProxy]);
        $this->line(PHP_EOL);

        return $cacheClearExitCode;
    }

    /**
     * Get time limit.
     *
     * @return int
     * @throws BindingResolutionException
     */
    protected function getTimeLimit(): int
    {
        $seconds = config('xe.plugin.operation.time_limit');

        return $seconds === null
            ? max(0, (int) config('xe.plugin.operation.max_minutes', 0)) * 60
            : max(0, (int) $seconds);
    }

    /**
     * Set operation succeed.
     *
     * @return void
     */
    protected function setSucceed(): void
    {
        $this->writeResult(0);
    }

    protected function setFailed(Throwable|int $errorOrCode = 1): void
    {
        $code = is_int($errorOrCode) ? $errorOrCode : (int) $errorOrCode->getCode();
        $message = $errorOrCode instanceof Throwable ? $errorOrCode->getMessage() : null;
        $this->writeResult($code ?: self::FAILURE, $message);
    }

    /**
     * Write result.
     *
     * @param int $result result code
     * @return void
     */
    protected function writeResult(int $result, ?string $errorMessage = null): void
    {
        $operation = $this->operator->getOperation();

        if (! $operation instanceof Operation) {
            return;
        }

        if ($result !== 0) {
            $operation->failed();
            $operation->errorCode($result);

            if ($errorMessage !== null) {
                $operation->errorMessage(trim(explode("\n", LogMasker::mask($errorMessage), 2)[0]));
            }
        } else {
            $operation->succeed();
        }

        $this->operator->save();
    }

    private function acquireCoreUpdateLock(): void
    {
        // operations.json은 저장 시 교체되므로 별도 파일에 프로세스 수명 동안 잠금을 유지한다.
        $coreUpdateLock = fopen($this->laravel->storagePath('app/core-update.lock'), 'c+e');

        if ($coreUpdateLock === false) {
            throw new RuntimeException('Cannot open the core update lock.');
        }

        if (! flock($coreUpdateLock, LOCK_EX | LOCK_NB)) {
            fclose($coreUpdateLock);

            throw new RuntimeException('Another core update is running.');
        }

        $this->coreUpdateLock = $coreUpdateLock;
    }

    private function prepareQueuedOperation(InputInterface $input): ?string
    {
        $this->operator->load();

        $queuedOperationId = ! $this->operator->isLocked() && $this->operator->getType() === static::OPERATION_TYPE
            && $this->operator->isReady() ? $this->operator->getId() : null;

        $requestedOperationId = $input->getParameterOption('--operation-id', null, true);

        if ($requestedOperationId !== null && $requestedOperationId !== $queuedOperationId) {
            throw new RuntimeException('The queued operation was changed by another process.');
        }

        if ($this->operator->isLocked()) {
            throw new RuntimeException(
                'The operation is locked. Run xe:operation:status, then xe:operation:reset after termination is confirmed.',
            );
        }

        return $queuedOperationId;
    }

    private function resolveOperationLogPath(string $operationLogFile): string
    {
        return $this->laravel->storagePath().DIRECTORY_SEPARATOR.$operationLogFile;
    }

    private function markOperationMode(string $mode): void
    {
        $method = 'set'.ucfirst($mode).'Mode';

        $this->operator->$method();
    }

    private function clearCacheBeforeOperation(): void
    {
        $code = $this->clearCache(
            true,
        );

        if ($code !== 0) {
            throw new RuntimeException('cache clear fail.. check your system.', $code);
        }
    }

    private function generateOperationLogFile(): string
    {
        $timestamp = Carbon::now()->format('YmdHis-u');

        return 'logs/operation-'.$timestamp.'-'.bin2hex(random_bytes(8)).'.log';
    }
}
