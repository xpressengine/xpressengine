<?php

/**
 * PluginRepository.php
 *
 * PHP version 7
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Plugin;

use Exception;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use ParseError;

/**
 * Class PluginRepository
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class PluginRepository
{
    /**
     * The filesystem instance.
     *
     * @var \Illuminate\Filesystem\Filesystem
     */
    protected $files;

    /**
     * The plugin scanner instance.
     *
     * @var PluginScanner
     */
    protected $scanner;

    /**
     * The manifest path.
     *
     * @var string|null
     */
    protected $manifestPath;

    /**
     * The loaded manifest array.
     *
     * @var array
     */
    protected $manifest;

    /**
     * The class for plugin entity.
     *
     * @var string
     */
    protected $entityClass;

    /**
     * PluginRepository constructor.
     *
     * @param Filesystem $files The filesystem instance.
     * @param PluginScanner $scanner The plugin scanner instance.
     * @param string $manifestPath The manifest path.
     * @param string $entity The class for plugin entity.
     */
    public function __construct(
        Filesystem $files,
        PluginScanner $scanner,
        $manifestPath,
        $entity = PluginEntity::class,
    ) {
        $this->files = $files;
        $this->scanner = $scanner;
        $this->manifestPath = $manifestPath;
        $this->entityClass = $entity;
    }

    /**
     * Register the xpressengine plugins.
     *
     * @param bool $force re-build the manifest
     * @return array
     */
    public function load($force = false)
    {
        if ($force || $this->manifest === null) {
            $this->loadManifest($force);
        }

        return $this->manifest;
    }

    /**
     * Load the cached PHP manifest and create the plugin entities.
     *
     * @param bool $force re-build the manifest
     * @return void
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    protected function loadManifest($force)
    {
        $data = $force ? null : $this->readManifest();

        if ($data === null) {
            $this->build();
            $data = $this->files->getRequire($this->manifestPath);
        }

        $manifest = [];

        foreach ($data as $id => $item) {
            $manifest[$id] = $this->createEntity($id, $item['path'], $item['class'], $item['metaData'] ?? []);
        }

        $this->manifest = $manifest;
    }

    /**
     * Build the manifest and write it to disk.
     *
     * @return void
     */
    protected function build()
    {
        $data = $this->scanner->scanDirectory();
        $manifest = [];

        foreach ($data as $id => $info) {
            $manifest[$id] = [
                'class' => $info['class'],
                'path' => $info['path'],
                'metaData' => $info['metaData'],
            ];
        }

        $this->write($manifest);
    }

    /**
     * Write the given manifest array to disk.
     *
     * @param array $manifest manifest array
     * @return void
     * @throws Exception
     */
    protected function write($manifest)
    {
        $path = realpath($this->manifestPath) ?: $this->manifestPath;
        $directory = dirname($path);

        if (! is_writable($directory)) {
            throw new Exception("The {$directory} directory must be present and writable.");
        }

        // 다른 프로세스가 require하는 파일은 쓰기가 끝난 뒤에만 교체한다.
        $temporary = $directory.'/.plugins-'.bin2hex(random_bytes(16));
        $contents = '<?php return '.var_export($manifest, true).';';

        try {
            if ($this->files->put($temporary, $contents) !== strlen($contents)
                || ! $this->files->move($temporary, $path)) {
                throw new Exception("Cannot publish the plugin manifest at {$path}.");
            }
        } finally {
            if (is_file($temporary)) {
                $this->files->delete($temporary);
            }
        }

        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($path, true);
        }
    }

    /**
     * Create a new instance of the plugin.
     *
     * @param string $id plugin id
     * @param string $path the path of plugin.php
     * @param string $class the class name of plugin.php
     * @param array $meta the meta data for plugin
     * @return PluginEntity
     */
    protected function createEntity(
        $id,
        $path,
        $class,
        array $meta,
    ) {
        return new $this->entityClass($id, $path, $class, $meta);
    }

    private function readManifest(): ?array
    {
        try {
            $data = $this->files->getRequire($this->manifestPath);
        } catch (FileNotFoundException|ParseError) {
            return null;
        }

        // 이전 버전에서 쓰기가 중단된 빈 PHP 파일은 require 시 1을 반환한다.
        return is_array($data) ? $data : null;
    }
}
