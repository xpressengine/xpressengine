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
     * Last JSON read from or written to disk, for detecting concurrent changes.
     *
     * @var string
     */
    private $persisted;

    /**
     * The operations
     *
     * @var array
     */
    protected $operations;

    const TYPE_CORE = 'core';
    const TYPE_PLUGIN = 'plugin';
    const TYPE_PRIVATE = 'private';

    /**
     * Operator constructor.
     *
     * @param string $path the path of data file
     */
    public function __construct($path)
    {
        $this->path = $path;

        $this->load();
    }

    /**
     * Load the raw data
     *
     * @return void
     */
    public function load()
    {
        $this->persisted = '';

        if (is_file($this->path)) {
            $file = fopen($this->path, 'rb');

            if ($file === false) {
                throw new \RuntimeException('Could not open the operation file for reading.');
            }

            try {
                $this->persisted = $this->readLocked($file, LOCK_SH);
            } finally {
                fclose($file);
            }
        }

        $data = json_decode($this->persisted, true);
        $this->data = is_array($data) ? $data : [];
        $this->operations = [];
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
        if (!flock($file, $lock)) {
            throw new \RuntimeException('Could not lock the operation file.');
        }

        $json = stream_get_contents($file);

        if ($json === false) {
            throw new \RuntimeException('Could not read the operation file.');
        }

        return $json;
    }

    /**
     * Set a operation for the core.
     *
     * @param bool $run set status to running
     * @return $this
     */
    public function setCoreMode($run = true)
    {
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
        $this->data['type'] = static::TYPE_PRIVATE;

        $operation = $this->getOperation($this->data['type']);
        $operation->flush();

        $this->defaultSetUp($operation, $run);

        return $this;
    }

    /**
     * Set default operation information.
     *
     * @param Operation $operation the operation
     * @param bool      $run       set status to running
     * @return void
     */
    protected function defaultSetUp(Operation $operation, $run = true)
    {
        $run ? $operation->running() : $operation->ready();

        $operation->log(null)->expiresAt(null)->completedAt(null);
    }

    /**
     * Lock the operation.
     *
     * @param bool $throw throw exception if given value is true
     * @return void
     * @throws \Exception
     */
    public function lock($throw = true)
    {
        if ($this->isLocked() && $throw) {
            throw new \Exception('The operation is locked. Make sure that another process is running.');
        }

        $this->data['lock'] = true;
        $this->write();
    }

    /**
     * Unlock the operation.
     *
     * @return void
     * @throws \Exception
     */
    public function unlock()
    {
        $operation = $this->getOperation();

        if ($operation && $operation->isInProgress()) {
            $operation->timeover() ? $operation->expired() : $operation->failed();
        }

        if ($operation && !$operation->getCompletedAt()) {
            $operation->completedAt(Carbon::now()->toDateTimeString());
        }

        $this->data['lock'] = false;
        $this->write();
    }

    /**
     * Determine if the operation is locked.
     *
     * @return bool
     */
    public function isLocked()
    {
        return (bool) ($this->data['lock'] ?? false);
    }

    /**
     * Write current data to the file.
     *
     * @return void
     */
    public function write()
    {
        $operation = $this->getOperation();

        if ($operation) {
            $this->data['operations'][$this->getType()] = $operation->toArray();
        }

        $json = json_encode(
            $this->data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
        $file = fopen($this->path, 'c+b');

        if ($file === false) {
            throw new \RuntimeException('Could not open the operation file for writing.');
        }

        try {
            // A command that timed out must not overwrite a newer operation.
            if ($this->readLocked($file, LOCK_EX) !== $this->persisted) {
                throw new \RuntimeException('The operation was changed by another process.');
            }

            if (!rewind($file) || fwrite($file, $json) !== strlen($json) || !ftruncate($file, strlen($json))) {
                throw new \RuntimeException('Could not write the operation file.');
            }

            $this->persisted = $json;
        } finally {
            fclose($file);
        }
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
        $type = $type ?: $this->getType();

        if (!isset($this->operations[$type])) {
            $this->operations[$type] = $this->createOperation($type);
        }

        return $this->operations[$type];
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
     * Dynamically call the current operation instance.
     *
     * @param string $name      method
     * @param array  $arguments arguments
     * @return mixed
     */
    public function __call($name, $arguments)
    {
        return $this->getOperation()?->{$name}(...$arguments);
    }
}
