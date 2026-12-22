<?php

/**
 * Application.php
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

use ErrorException;
use Illuminate\Foundation\Application as BaseApplication;

/**
 * Class Application
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class Application extends BaseApplication
{
    /**
     * The installed version of XE.
     *
     * @var string|null
     */
    protected $installedVersion = null;

    /**
     * Get the path to the public / web directory.
     *
     * @return string
     */
    public function publicPath($path = '')
    {
        return $this->joinPaths($this->publicPath ?? $this->basePath, $path);
    }

    /**
     * Get the path to the plugins directory.
     *
     * @return string
     */
    public function pluginsPath(string $path = ''): string
    {
        return $this->joinPaths($this->basePath('plugins'), $path);
    }

    /**
     * Get the path to the private plugins directory.
     *
     * @return string
     */
    public function privatesPath(string $path = ''): string
    {
        return $this->joinPaths($this->basePath('privates'), $path);
    }

    /**
     * Get the path to the proxies directory.
     *
     * @return string
     */
    public function proxiesPath(string $path = ''): string
    {
        return $this->joinPaths($this->storagePath('app'.DIRECTORY_SEPARATOR.'interception'), $path);
    }

    /**
     * Keep storage-dependent XE paths in sync with Laravel's configuration bootstrap.
     */
    public function useStoragePath($path)
    {
        parent::useStoragePath($path);

        $this->instance('path.proxies', $this->proxiesPath());
        $this->installedVersion = null;

        return $this;
    }

    /**
     * Get the path to the cached plugins.php file.
     *
     * @return string
     */
    public function getCachedPluginsPath()
    {
        return $this->bootstrapPath().'/cache/plugins.php';
    }

    /**
     * Register the core class aliases in the container.
     *
     * @return void
     */
    public function registerCoreContainerAliases()
    {
        parent::registerCoreContainerAliases();

        $this->alias('app', static::class);
        $this->alias('request', \Xpressengine\Http\Request::class);
    }

    /**
     * Returns the installed version of XE.
     *
     * @return null|string
     */
    public function getInstalledVersion()
    {
        if ($this->installedVersion !== null) {
            return $this->installedVersion;
        }

        $path = $this->getInstalledPath();

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        // 확인 직후 파일이 교체되거나 사라지면 다음 조회에서 다시 읽는다.
        try {
            $version = file_get_contents($path);
        } catch (ErrorException) {
            return null;
        }

        if ($version === false) {
            return null;
        }

        return $this->installedVersion = trim($version);
    }

    /**
     * Returns the file path for determine if installed.
     *
     * @return string
     */
    public function getInstalledPath()
    {
        return $this->storagePath('app'.DIRECTORY_SEPARATOR.'installed');
    }

    /**
     * Bind all of the application paths in the container.
     *
     * @return void
     */
    protected function bindPathsInContainer()
    {
        parent::bindPathsInContainer();

        $this->instance('path.plugins', $this->pluginsPath());
        $this->instance('path.privates', $this->privatesPath());
        $this->instance('path.proxies', $this->proxiesPath());
    }
}
