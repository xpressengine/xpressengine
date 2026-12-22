<?php

/**
 * MakeCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */

namespace App\Console\Commands\Plugin\Make;

use App\Console\Commands\Plugin\PluginCommand;
use Exception;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Abstract Class MakeCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
abstract class MakeCommand extends PluginCommand
{
    /**
     * The filesystem instance.
     *
     * @var \Illuminate\Filesystem\Filesystem
     */
    protected $files;

    protected bool $preserveStubDirectory = false;

    /**
     * Create a new component creator command instance.
     *
     * @param Filesystem $files Filesystem instance
     * @param Operator $operator Operator instance
     * @param PluginHandler $handler PluginHandler
     * @param PluginProvider $provider PluginProvider
     */
    public function __construct(
        Filesystem $files,
        Operator $operator,
        PluginHandler $handler,
        PluginProvider $provider,
    ) {
        parent::__construct($operator, $handler, $provider);

        $this->files = $files;
    }

    /**
     * Copy stub directory to given path
     *
     * @param string $path given path
     * @return void
     * @throws Exception
     */
    protected function copyStubDirectory($path)
    {
        $this->preserveStubDirectory = $this->files->isDirectory($path);

        if ($this->preserveStubDirectory && ! $this->files->isEmptyDirectory($path)) {
            throw new Exception("Destination path [{$path}] already exists and is not an empty directory.");
        }

        try {
            if (! $this->files->copyDirectory($this->getStubPath(), $path)) {
                throw new RuntimeException("Unable to create directory[{$path}]. please check permission.");
            }
        } catch (Throwable $e) {
            $this->files->deleteDirectory($path, $this->preserveStubDirectory);

            throw $e;
        }
    }

    /**
     * get stub path
     *
     * @return string
     */
    abstract protected function getStubPath();

    /**
     * Only PHP identifiers may be inserted into generated namespaces and class declarations.
     */
    protected function validateIdentifier(string $name)
    {
        if (! preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/D', $name)) {
            throw new InvalidArgumentException("Invalid PHP identifier [{$name}].");
        }
    }

    /**
     * Build the file with given parameters.
     *
     * @param string $file file for build
     * @param array $search searches
     * @param array $replace replaces
     * @param null $to location to move
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    protected function buildFile(
        $file,
        array $search,
        array $replace,
        $to = null,
    ) {
        $code = strtr($this->files->get($file), array_combine($search, $replace));

        if ($this->files->put($file, $code) !== strlen($code)) {
            throw new RuntimeException("Unable to write [{$file}].");
        }

        if ($to) {
            $this->moveStub($file, $to);
        }
    }

    protected function moveStub($file, $to)
    {
        if (! $this->files->move($file, $to)) {
            throw new RuntimeException("Unable to move [{$file}] to [{$to}].");
        }
    }

    /**
     * Run composer dump command.
     *
     * @param string $path working directory
     * @return int
     * @throws Exception
     *
     * @deprecated since 3.0.1
     */
    protected function runComposerDump($path)
    {
        return $this->composerDump($path);
    }
}
