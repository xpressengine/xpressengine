<?php

/**
 *  This file is part of the Xpressengine package.
 *
 * PHP version 7
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
namespace Xpressengine\Plugin\Composer;

use Illuminate\Support\Arr;
use JsonException;
use RuntimeException;
use UnexpectedValueException;
use Xpressengine\Plugin\PluginScanner;

/**
 * plugin composer 파일을 제어하는 클래스.
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class ComposerFileWriter
{
    /**
     * @deprecated since 3.0.1, use \Xpressengine\Foundation\Operations\Operation
     */
    const STATUS_READY = 'ready';

    const STATUS_RUNNING = 'running';

    const STATUS_SUCCESSED = 'successed';

    const STATUS_FAILED = 'failed';

    const STATUS_EXPIRED = 'expired';

    /**
     * @var string
     */
    protected $path;

    /**
     * @var array
     */
    protected $data;

    /**
     * @var array
     */
    protected $original;

    /**
     * @var PluginScanner
     */
    private $scanner;

    private bool $pendingRollback = false;

    private ?string $persisted = null;

    private ?string $originalJson = null;

    /**
     * ComposerFileWriter constructor.
     *
     * @param string $path path of plugin composer file
     * @param PluginScanner $scanner plugin scanner
     */
    public function __construct($path, PluginScanner $scanner)
    {
        $this->scanner = $scanner;
        $this->path = $path;
    }

    /**
     * @return string
     */
    public function getPath()
    {
        return $this->path;
    }

    /**
     * json 파일의 내용을 메모리에 읽어온다.
     *
     * @param bool $sync sync to original if given value is true
     * @return void
     */
    public function load($sync = false)
    {
        // 새 작업의 설정을 읽지 못하면 이전 작업의 내용으로 덮어쓰지 않는다.
        if ($sync) {
            $this->pendingRollback = false;
        }

        $data = [];
        $json = null;
        clearstatcache(true, $this->path);

        if (file_exists($this->path) || is_link($this->path)) {
            $json = is_file($this->path) ? @file_get_contents($this->path) : false;

            if ($json === false) {
                throw new RuntimeException("Cannot read {$this->path}.");
            }

            $data = $this->decodeConfiguration($json);
        }

        $this->data = $data;

        if ($sync || $this->original === null || $this->persisted !== $json) {
            $this->snapshot($json);
        }

        $this->persisted = $json;
    }

    /**
     * Sync the original data with the current.
     *
     * @return $this
     */
    public function sync()
    {
        $this->ensureLoaded();
        $this->snapshot($this->encode());

        return $this;
    }

    /**
     * Rollback the data from the original.
     *
     * @return void
     */
    public function rollback()
    {
        $this->ensureLoaded();

        if ($this->pendingRollback) {
            $this->persist($this->originalJson);
            $this->pendingRollback = false;
        }

        $this->data = $this->original;
    }

    /**
     * generate plugin composer file
     *
     * @return void
     *
     * @deprecated since 3.0.1
     */
    public function makeFile()
    {
        $this->ensureLoaded();
        $data = [];

        $data['require'] = [];

        $data['xpressengine-plugin'] = [
            'operation' => [],
        ];

        $this->data = $data;
        $this->write();
    }

    /**
     * 현재 설치된 플러그인들의 정보를 조회하여 반영한다.
     *
     * @return $this
     */
    public function reset()
    {
        $this->ensureLoaded();
        $requires = [];
        $replace = [];

        $dir = $this->scanner->getPluginDirectory();

        foreach ($this->scanner->scanDirectory() as $plugin) {
            $name = $plugin['metaData']['name'] ?? null;
            $version = $plugin['metaData']['version'] ?? null;

            if (! is_string($name) || $name === '') {
                throw new UnexpectedValueException("Invalid package name for {$plugin['id']}.");
            }

            if (is_dir($dir.'/'.$plugin['id'].'/vendor')) {
                $replace[$name] = '*';

                continue;
            }

            if (! is_string($version) || $version === '') {
                throw new UnexpectedValueException("Invalid version for {$name}.");
            }

            $requires[$name] = $version;
        }

        $this->data['require'] = $requires;
        $this->data['replace'] = $replace;
        $this->setFixMode();

        return $this;
    }

    /**
     * 현재 실행중인 작업에 대한 정보를 초기화 한다.
     *
     * @return $this
     * @deprecated since 3.0.1
     */
    public function cleanOperation()
    {
        return $this;
    }

    /**
     * setFixMode
     *
     * @return void
     */
    public function setFixMode()
    {
        $this->setUpdateMode();
    }

    /**
     * setUpdateMode
     *
     * @param array $fixedList the list of version fixed plugins
     *
     * @return void
     */
    public function setUpdateMode($fixedList = [])
    {
        $this->ensureLoaded();
        $requires = [];

        foreach ($this->data['require'] ?? [] as $package => $version) {
            $fixed = empty($fixedList) || in_array($package, $fixedList, true);
            $requires[$package] = ($fixed ? '' : '>=').str_replace('>=', '', $version);
        }

        $this->data['require'] = $requires;
    }

    /**
     * add plugin to require
     *
     * @param string $name package name of plugin
     * @param string $version version of plugin
     *
     * @return $this
     */
    public function addRequire($name, $version)
    {
        $this->ensureLoaded();
        $this->data['require'][$name] = $version;

        return $this;
    }

    /**
     * remove plugin from require
     *
     * @param string $name package name of plugin
     *
     * @return $this
     */
    public function removeRequire($name)
    {
        $this->ensureLoaded();
        unset($this->data['require'][$name]);

        return $this;
    }

    /**
     * register plugin to install list
     *
     * @param string $name package name of plugin
     * @param string $version plugin version
     * @param string $expiredTime deadline
     *
     * @return $this
     * @deprecated since 3.0.1
     */
    public function install($name, $version, $expiredTime = null)
    {
        return $this;
    }

    /**
     * register plugin to update list
     *
     * @param string $name package name of plugin
     * @param string $version plugin version
     * @param string $expiredTime deadline
     *
     * @return $this
     * @deprecated since 3.0.1
     */
    public function update($name, $version, $expiredTime = null)
    {
        return $this;
    }

    /**
     * register plugin to uninstall list
     *
     * @param string $name package name of plugin
     * @param string $expiredTime deadline (deprecated since 3.0.1)
     *
     * @return $this
     * @eprecated since 3.0.1
     */
    public function uninstall($name, $expiredTime = null)
    {
        return $this;
    }

    /**
     * save loaded data to plugin composer file
     *
     * @param bool $sync sync to original if given value is true
     * @return void
     */
    public function write($sync = false)
    {
        $this->ensureLoaded();
        $json = $this->encode();
        $this->persist($json);

        if ($sync) {
            $this->snapshot($json);
        } else {
            $this->pendingRollback = true;
        }
    }

    /**
     * retrieve data
     *
     * @param string $key data field key
     * @param mixed $default default data
     *
     * @return mixed
     */
    public function get($key, $default = null)
    {
        $this->ensureLoaded();

        // 패키지 이름의 점은 하위 키 구분자가 아니다.
        if (
            is_string($key)
            && (
                str_starts_with($key, 'require.')
                || str_starts_with($key, 'replace.')
            )
        ) {
            [$section, $name] = explode('.', $key, 2);

            return $this->data[$section][$name] ?? $default;
        }

        return Arr::get($this->data, $key, $default);
    }

    /**
     * set data
     *
     * @param string $key data field key
     * @param mixed $value data value
     *
     * @return void
     */
    public function set($key, $value)
    {
        $this->ensureLoaded();

        if (
            is_string($key)
            && (
                str_starts_with($key, 'require.')
                || str_starts_with($key, 'replace.')
            )
        ) {
            [$section, $name] = explode('.', $key, 2);
            $this->data[$section][$name] = $value;

            return;
        }

        Arr::set($this->data, $key, $value);
    }

    /**
     * get all data
     *
     * @return array
     */
    public function all()
    {
        $this->ensureLoaded();

        return $this->data;
    }

    private function ensureLoaded(): void
    {
        if ($this->data === null) {
            $this->load(true);
        }
    }

    private function snapshot(?string $json): void
    {
        $this->original = $this->data;
        $this->originalJson = $json;
        $this->pendingRollback = false;
    }

    private function encode(): string
    {
        $data = $this->data;

        foreach ([
            'require',
            'replace',
        ] as $key) {
            if (($data[$key] ?? null) === []) {
                $data[$key] = (object) [];
            }
        }

        return json_encode(
            (object) $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
    }

    private function decodeConfiguration(string $json): array
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new JsonException("Invalid Composer configuration in {$this->path}: ".$e->getMessage(), 0, $e);
        }

        if (! $this->isConfigurationMap($data)) {
            throw new UnexpectedValueException("Invalid Composer configuration in {$this->path}.");
        }

        foreach ([
            'require',
            'replace',
        ] as $key) {
            if (array_key_exists($key, $data) && ! $this->isConfigurationMap($data[$key])) {
                throw new UnexpectedValueException("Invalid {$key} in {$this->path}.");
            }
        }

        return $data;
    }

    private function isConfigurationMap(mixed $value): bool
    {
        // 연관 배열로 디코딩하면 빈 객체와 빈 배열은 모두 []가 된다.
        return is_array($value) && ($value === [] || ! array_is_list($value));
    }

    /**
     * 마지막으로 읽거나 쓴 파일과 같을 때만 저장하거나 원본을 복구한다.
     */
    private function persist(?string $json): void
    {
        clearstatcache(true, $this->path);

        if ($this->persisted === null) {
            $this->replaceFile($json);
        } else {
            $file = is_file($this->path) ? @fopen($this->path, 'r+b') : false;

            if (! $file || ! @flock($file, LOCK_EX)) {
                throw new RuntimeException("Cannot lock {$this->path}.");
            }

            try {
                clearstatcache(true, $this->path);
                $current = @stat($this->path);
                $locked = fstat($file);

                if (
                    ! $current
                    || ! $locked
                    || $current['dev'] !== $locked['dev']
                    || $current['ino'] !== $locked['ino']
                    || $locked['size'] !== strlen($this->persisted)
                    || stream_get_contents($file) !== $this->persisted
                ) {
                    throw new RuntimeException("Composer configuration changed: {$this->path}.");
                }

                if ($json !== null) {
                    $this->replaceFile($json);
                } elseif (! @unlink($this->path)) {
                    throw new RuntimeException("Cannot remove {$this->path}.");
                }
            } finally {
                fclose($file);
            }
        }

        $this->persisted = $json;
    }

    /**
     * 같은 디렉토리에 전부 쓴 뒤 교체해 쓰기 실패 시 원본을 보존한다.
     */
    private function replaceFile(string $json): void
    {
        $path = is_link($this->path) ? realpath($this->path) : $this->path;

        if (
            $path === false
            || (
                file_exists($path)
                && (
                    ! is_file($path)
                    || ! is_writable($path)
                )
            )
        ) {
            throw new RuntimeException("Cannot write {$this->path}.");
        }

        $directory = realpath(dirname($path));
        $temporary = $directory === false ? false : @tempnam($directory, '.composer-');

        if ($temporary === false) {
            throw new RuntimeException("Cannot create a temporary file for {$this->path}.");
        }

        try {
            $mode = is_file($path) ? fileperms($path) & 0777 : 0666 & ~umask();

            if (dirname($temporary) !== $directory
                || @file_put_contents($temporary, $json) !== strlen($json)
                || ! @chmod($temporary, $mode)
                || ! ($this->persisted === null ? @link($temporary, $path) : @rename($temporary, $path))) {
                throw new RuntimeException("Cannot write {$this->path}.");
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
