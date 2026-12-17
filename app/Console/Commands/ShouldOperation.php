<?php

/**
 * ShouldOperation.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Console\Commands;

use App\Console\MultipleOutput;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\StreamHandler;
use RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;
use Throwable;
use Xpressengine\Foundation\Operations\Operation;
use Xpressengine\Foundation\Operator;

/**
 * Class ShouldOperation
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
abstract class ShouldOperation extends Command
{
    use ComposerRunTrait;

    protected const OPERATION_TYPE = null;

    /** @var string */
    private $logFile;

    private ?string $operationId = null;

    /** @var resource|null */
    private $processLease;

    /** @var resource|null */
    private $coreLock;

    /**
     * Operator instance
     *
     * @var Operator
     */
    protected $operator;

    /**
     * ShouldOperation constructor.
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
        $this->logFile = 'logs/operation-'.Carbon::now()->format('YmdHis-u').'-'.bin2hex(random_bytes(8)).'.log';
        $path = $this->laravel->storagePath($this->logFile);
        $stream = fopen($path, 'ab');

        $output = new MultipleOutput([
            $output,
            new StreamOutput($stream),
        ]);

        $logger = Log::getLogger();
        $logger->pushHandler(new StreamHandler($path, 'debug'));

        try {
            if (static::OPERATION_TYPE === Operator::TYPE_CORE) {
                $this->acquireCoreLock();
            }

            $queued = static::OPERATION_TYPE === null ? null : $this->prepareOperation($input);

            try {
                $result = parent::run($input, $output);
            } finally {
                // 명령 검증에 실패해도 실행 전에 읽은 대기 작업만 종료한다.
                if (
                    ($result ?? self::FAILURE) !== self::SUCCESS
                    && $queued !== null
                    && $this->operationId === null
                ) {
                    $this->operator->failPending($queued, $this->logFile);
                }
            }
        } catch (Throwable $e) {
            $output->writeln($e->getMessage(), OutputInterface::OUTPUT_RAW);
            $code = (int) $e->getCode();
            $result = $code > 0 && $code <= 255 ? $code : self::FAILURE;
        } finally {
            if ($this->coreLock !== null) {
                fclose($this->coreLock);
                $this->coreLock = null;
            }

            if (is_resource($this->processLease)) {
                fclose($this->processLease);
                $this->processLease = null;
            }

            $logger->popHandler()->close();
            fclose($stream);
        }

        return $result;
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
    protected function start(string $mode, callable $callback, ?callable $onError = null)
    {
        $limit = $this->getTimeLimit();
        $previousLimit = (int) ini_get('max_execution_time');

        if (
            $this->operator->getType() === $mode
            && $this->operator->isReady()
            && $this->operator->getId() !== null
        ) {
            $this->operator->running();
        } else {
            $method = 'set'.ucfirst($mode).'Mode';
            $this->operator->$method();
        }

        $this->operator->log($this->logFile);

        if ($limit > 0) {
            $this->operator->expiresAt(Carbon::now()->addSeconds($limit)->toDateTimeString());
        }

        if ($this->coreLock !== null) {
            $id = $this->operator->getId();
            rewind($this->coreLock);

            if (! ftruncate($this->coreLock, 0) || fwrite($this->coreLock, $id) !== strlen($id) || ! fflush($this->coreLock)) {
                throw new RuntimeException('Cannot record the core update owner.');
            }
        }

        $this->processLease = $this->operator->startProcess();
        $this->operator->lock();
        $this->operationId = $this->operator->getId();

        try {
            set_time_limit($limit);
            $code = $this->clearCache(true);

            if ($code !== self::SUCCESS) {
                throw new RuntimeException('Failed to clear the cache.', $code);
            }

            $this->checkTimeLimit();
            $callback($this->operator);
            $this->checkTimeLimit();
            $this->setSucceed();
        } catch (Throwable $e) {
            $this->whileOwned(fn () => $this->errorHandle($e, $onError));
        } finally {
            try {
                if (
                    $this->operator->getId() === $this->operationId
                    && $this->operator->isLocked()
                ) {
                    $this->operator->unlock();
                }
            } finally {
                set_time_limit($previousLimit);
            }
        }
    }

    protected function whileOwned(callable $action): void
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
    protected function errorHandle(Throwable $e, ?callable $callback = null)
    {
        $this->operator->lastError(Operator::maskLog($e->getMessage()));

        if ($this->operator->timeover()) {
            $this->operator->expired();
        } else {
            $this->setFailed((int) $e->getCode());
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
    protected function startCore(callable $callback, ?callable $onError = null)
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
    protected function startPlugin(callable $callback, ?callable $onError = null)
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
    protected function startPrivate(callable $callback, ?callable $onError = null)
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
    protected function clearCache(bool $exceptProxy = false)
    {
        $this->warn('Clears the cache before the operation run.');
        $result = $this->call('cache:clear', ['--except-proxy' => $exceptProxy]);
        $this->line(PHP_EOL);

        return $result;
    }

    /**
     * Get time limit.
     *
     * @return int
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    protected function getTimeLimit()
    {
        return max(0, (int) config('xe.plugin.operation.time_limit'));
    }

    /**
     * Set operation succeed.
     *
     * @return void
     */
    protected function setSucceed()
    {
        $this->writeResult(0);
    }

    /**
     * Set operation failed.
     *
     * @param int $code result code
     * @return void
     */
    protected function setFailed(int $code = 1)
    {
        $this->writeResult($code === 0 ? 1 : $code);
    }

    /**
     * Write result.
     *
     * @param int $result result code
     * @return void
     */
    protected function writeResult(int $result)
    {
        $operation = $this->operator->getOperation();

        if ($operation instanceof Operation) {
            $result !== 0 ? $operation->failed() : $operation->succeed();
        }
    }

    private function acquireCoreLock(): void
    {
        // operations.json은 저장 시 교체되므로 별도 파일에 프로세스 수명 동안 잠금을 유지한다.
        $lock = fopen($this->laravel->storagePath('app/core-update.lock'), 'c+e');

        if ($lock === false) {
            throw new RuntimeException('Cannot open the core update lock.');
        }

        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);

            throw new RuntimeException('Another core update is running.');
        }

        $this->coreLock = $lock;
    }

    private function prepareOperation(InputInterface $input): ?string
    {
        $this->operator->load();

        $queued = ! $this->operator->isLocked() && $this->operator->getType() === static::OPERATION_TYPE
            && $this->operator->isReady() ? $this->operator->getId() : null;

        $requested = $input->getParameterOption('--operation-id', null, true);

        if ($requested !== null && $requested !== $queued) {
            throw new RuntimeException('The queued operation was changed by another process.');
        }

        if ($this->operator->isLocked()) {
            throw new RuntimeException(
                'The operation is locked. Run xe:operation:status, then xe:operation:reset after termination is confirmed.',
            );
        }

        return $queued;
    }
}
