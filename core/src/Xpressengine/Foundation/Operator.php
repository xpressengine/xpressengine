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

        $operation->log(null)->expiresAt(null)->completedAt(null);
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
