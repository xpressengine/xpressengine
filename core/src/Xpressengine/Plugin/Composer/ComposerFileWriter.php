<?php

/**
 * Class ComposerFileWriter
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin\Composer
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin\Composer;

use JsonException;
use RuntimeException;
use UnexpectedValueException;
use Xpressengine\Plugin\PluginScanner;

/**
 * Class ComposerFileWriter
 *
 * plugin composer 파일을 제어하는 클래스.
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ComposerFileWriter
{
    private const string REQUIRE_SECTION = 'require';

    private const string REPLACE_SECTION = 'replace';

    private const string UPDATE_VERSION_OPERATOR = '>=';

    /**
     * @deprecated since 3.0.1, use \Xpressengine\Foundation\Operations\Operation
     */
    public const string STATUS_READY = 'ready';

    public const string STATUS_RUNNING = 'running';

    public const string STATUS_SUCCESSED = 'successed';

    public const string STATUS_FAILED = 'failed';

    public const string STATUS_EXPIRED = 'expired';

    /**
     * @var array
     */
    private ?array $composerData = null;

    /**
     * @var array
     */
    private ?array $originalComposerData = null;

    private bool $pendingRollback = false;

    private ?string $persisted = null;

    private ?string $originalJson = null;

    /**
     * ComposerFileWriter constructor.
     *
     * @param string $composerFilePath path of plugin composer file
     * @param PluginScanner $pluginScanner plugin scanner
     */
    public function __construct(
        private readonly string $composerFilePath,
        private readonly PluginScanner $pluginScanner,
    ) {
    }

    public function getPath(): string
    {
        return $this->composerFilePath;
    }

    /**
     * json 파일의 내용을 메모리에 읽어온다.
     *
     * @param bool $sync sync to original if given value is true
     */
    public function load(bool $sync = false): void
    {
        // 새 작업의 설정을 읽지 못하면 이전 작업의 내용으로 덮어쓰지 않는다.
        if ($sync) {
            $this->pendingRollback = false;
        }

        $json = null;
        $composerMetadata = $this->readComposerData($json);
        $this->composerData = $composerMetadata;

        if (
            $sync
            || $this->originalComposerData === null
            || $this->persisted !== $json
        ) {
            $this->snapshot($json);
        }

        $this->persisted = $json;
    }

    /**
     * Sync the original data with the current.
     */
    public function sync(): self
    {
        $this->ensureLoaded();
        $this->snapshot($this->encode());

        return $this;
    }

    /**
     * Rollback the data from the original.
     */
    public function rollback(): void
    {
        $this->ensureLoaded();

        if ($this->pendingRollback) {
            $this->persist($this->originalJson);
            $this->pendingRollback = false;
        }

        $this->composerData = $this->originalComposerData;
    }

    /**
     * 현재 설치된 플러그인들의 정보를 조회하여 반영한다.
     */
    public function reset(): self
    {
        $this->ensureLoaded();
        $requiredPackages = [];
        $replacedPackages = [];

        $pluginDirectoryPath = $this->pluginScanner->getPluginDirectory();

        foreach ($this->pluginScanner->scanDirectory() as $pluginMetadata) {
            $packageName = $pluginMetadata['metaData']['name'] ?? null;
            $packageVersion = $pluginMetadata['metaData']['version'] ?? null;

            if (! is_string($packageName) || $packageName === '') {
                throw new UnexpectedValueException("Invalid package name for {$pluginMetadata['id']}.");
            }

            $pluginVendorPath = $pluginDirectoryPath.DIRECTORY_SEPARATOR.$pluginMetadata['id'].DIRECTORY_SEPARATOR.'vendor';

            if (is_dir($pluginVendorPath)) {
                $replacedPackages[$packageName] = '*';

                continue;
            }

            if (! is_string($packageVersion) || $packageVersion === '') {
                throw new UnexpectedValueException("Invalid version for {$packageName}.");
            }

            $requiredPackages[$packageName] = $packageVersion;
        }

        $this->setRequiredPackages($requiredPackages);
        $this->setReplacedPackages($replacedPackages);
        $this->setFixMode();

        return $this;
    }

    /**
     * setFixMode
     */
    public function setFixMode(): void
    {
        $normalizedRequirements = array_map(
            $this->removeUpdateVersionOperator(...),
            $this->getRequiredPackages(),
        );

        $this->setRequiredPackages(
            $normalizedRequirements,
        );
    }

    /**
     * setUpdateMode
     *
     * @param array $fixedPackageNames the list of version fixed plugins
     */
    public function setUpdateMode(array $fixedPackageNames = []): void
    {
        $normalizedRequirements = [];

        // 고정 대상은 정확한 버전으로 유지하고, 나머지는 업데이트 허용 연산자를 붙인다.
        foreach ($this->getRequiredPackages() as $packageName => $packageVersion) {
            $fixedPackageVersion = $this->removeUpdateVersionOperator($packageVersion);

            if ($this->shouldKeepFixedVersion($packageName, $fixedPackageNames)) {
                $normalizedRequirements[$packageName] = $fixedPackageVersion;

                continue;
            }

            $normalizedRequirements[$packageName] = $this->allowPackageVersionUpdate(
                fixedPackageVersion: $fixedPackageVersion,
            );
        }

        $this->setRequiredPackages($normalizedRequirements);
    }

    /**
     * add plugin to require
     *
     * @param string $packageName package name of plugin
     * @param string $packageVersion version of plugin
     */
    public function addRequire(string $packageName, string $packageVersion): self
    {
        $requiredPackages = $this->getRequiredPackages();
        $requiredPackages[$packageName] = $packageVersion;

        $this->setRequiredPackages($requiredPackages);

        return $this;
    }

    /**
     * remove plugin from require
     *
     * @param string $packageName package name of plugin
     */
    public function removeRequire(string $packageName): self
    {
        $requiredPackages = $this->getRequiredPackages();
        unset($requiredPackages[$packageName]);

        $this->setRequiredPackages($requiredPackages);

        return $this;
    }

    /**
     * save loaded data to plugin composer file
     *
     * @param bool $sync sync to original if given value is true
     */
    public function write(bool $sync = false): void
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
     * @param string $dataKey data field key
     * @param mixed $default default data
     */
    public function get(string $dataKey, mixed $default = null): mixed
    {
        $this->ensureLoaded();

        // 패키지 이름의 점은 하위 키 구분자가 아니다.
        if (str_starts_with($dataKey, 'require.') || str_starts_with($dataKey, 'replace.')) {
            [$section, $name] = explode('.', $dataKey, 2);

            return $this->composerData[$section][$name] ?? $default;
        }

        return $this->arrayGet($this->composerData, $dataKey, $default);
    }

    /**
     * set data
     *
     * @param string $dataKey data field key
     * @param mixed $value data value
     */
    public function set(string $dataKey, mixed $value): void
    {
        $this->ensureLoaded();

        if (str_starts_with($dataKey, 'require.') || str_starts_with($dataKey, 'replace.')) {
            [$section, $name] = explode('.', $dataKey, 2);
            $this->composerData[$section][$name] = $value;

            return;
        }

        $this->arraySet($this->composerData, $dataKey, $value);
    }

    /**
     * get all data
     */
    public function all(): array
    {
        $this->ensureLoaded();

        return $this->composerData;
    }

    private function snapshot(?string $json): void
    {
        $this->originalComposerData = $this->composerData;
        $this->originalJson = $json;
        $this->pendingRollback = false;
    }

    private function encode(): string
    {
        $composerMetadata = $this->composerData;

        foreach ([
            'require',
            'replace',
        ] as $key) {
            if (($composerMetadata[$key] ?? null) === []) {
                $composerMetadata[$key] = (object) [];
            }
        }

        return json_encode(
            (object) $composerMetadata,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
    }

    private function decodeComposerData(string $json): array
    {
        try {
            $composerMetadata = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new JsonException(
                "Invalid Composer configuration in {$this->composerFilePath}: ".$e->getMessage(),
                0,
                $e,
            );
        }

        if (! $this->isConfigurationMap($composerMetadata)) {
            throw new UnexpectedValueException("Invalid Composer configuration in {$this->composerFilePath}.");
        }

        foreach ([
            'require',
            'replace',
        ] as $key) {
            if (array_key_exists(
                $key,
                $composerMetadata,
            ) && ! $this->isConfigurationMap($composerMetadata[$key])) {
                throw new UnexpectedValueException("Invalid {$key} in {$this->composerFilePath}.");
            }
        }

        return $composerMetadata;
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
        clearstatcache(true, $this->composerFilePath);

        if ($this->persisted === null) {
            $this->replaceFile($json);
        } else {
            $file = is_file($this->composerFilePath) ? @fopen(
                $this->composerFilePath,
                'r+b',
            ) : false;

            if (! $file || ! @flock($file, LOCK_EX)) {
                throw new RuntimeException("Cannot lock {$this->composerFilePath}.");
            }

            try {
                clearstatcache(true, $this->composerFilePath);
                $current = @stat($this->composerFilePath);
                $locked = fstat($file);

                if (
                    ! $current
                    || ! $locked
                    || $current['dev'] !== $locked['dev']
                    || $current['ino'] !== $locked['ino']
                    || $locked['size'] !== strlen($this->persisted)
                    || stream_get_contents($file) !== $this->persisted
                ) {
                    throw new RuntimeException("Composer configuration changed: {$this->composerFilePath}.");
                }

                // The writer path is application-configured; the locked inode and content were checked above.
                if ($json !== null) {
                    $this->replaceFile($json);
                } elseif (! @unlink($this->composerFilePath)) { // nosemgrep: php.lang.security.unlink-use.unlink-use
                    throw new RuntimeException("Cannot remove {$this->composerFilePath}.");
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
        $path = is_link($this->composerFilePath) ? realpath($this->composerFilePath) : $this->composerFilePath;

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
            throw new RuntimeException("Cannot write {$this->composerFilePath}.");
        }

        $directory = realpath(dirname($path));
        $temporary = $directory === false ? false : @tempnam($directory, '.composer-');

        if ($temporary === false) {
            throw new RuntimeException("Cannot create a temporary file for {$this->composerFilePath}.");
        }

        try {
            $mode = is_file($path) ? fileperms($path) & 0777 : 0666 & ~umask();

            if (
                dirname($temporary) !== $directory
                || @file_put_contents($temporary, $json) !== strlen($json)
                || ! @chmod($temporary, $mode)
                || ! ($this->persisted === null ? @link(
                    $temporary,
                    $path,
                ) : @rename(
                    $temporary,
                    $path,
                ))
            ) {
                throw new RuntimeException("Cannot write {$this->composerFilePath}.");
            }
        } finally {
            if (is_file($temporary)) {
                // Only remove the temporary file created by tempnam() in this invocation.
                @unlink($temporary); // nosemgrep: php.lang.security.unlink-use.unlink-use
            }
        }
    }

    private function getRequiredPackages(): array
    {
        $this->ensureLoaded();
        $requiredPackages = $this->arrayGet($this->composerData, self::REQUIRE_SECTION, []);

        return is_array($requiredPackages) ? $requiredPackages : [];
    }

    private function setRequiredPackages(array $requiredPackages): void
    {
        $this->arraySet($this->composerData, self::REQUIRE_SECTION, $requiredPackages);
    }

    private function setReplacedPackages(array $replacedPackages): void
    {
        $this->arraySet($this->composerData, self::REPLACE_SECTION, $replacedPackages);
    }

    private function removeUpdateVersionOperator(string $packageVersion): string
    {
        return str_replace(self::UPDATE_VERSION_OPERATOR, '', $packageVersion);
    }

    private function shouldKeepFixedVersion(string $packageName, array $fixedPackageNames): bool
    {
        return $fixedPackageNames === [] || in_array(
            $packageName,
            $fixedPackageNames,
            strict: true,
        );
    }

    private function allowPackageVersionUpdate(string $fixedPackageVersion): string
    {
        return self::UPDATE_VERSION_OPERATOR.$fixedPackageVersion;
    }

    private function arrayGet(array $data, string $key, mixed $default = null): mixed
    {
        if ($key === '') {
            return $data;
        }

        $segments = explode('.', $key);
        $current = $data;

        foreach ($segments as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return $default;
            }

            $current = $current[$segment];
        }

        return $current;
    }

    private function arraySet(array &$data, string $key, mixed $value): void
    {
        if ($key === '') {
            return;
        }

        $segments = explode('.', $key);
        $lastSegment = array_pop($segments);

        $current = &$data;

        foreach ($segments as $segment) {
            if (! isset($current[$segment]) || ! is_array($current[$segment])) {
                $current[$segment] = [];
            }

            $current = &$current[$segment];
        }

        $current[$lastSegment] = $value;
    }

    private function ensureLoaded(): void
    {
        if ($this->composerData === null) {
            $this->load(true);
        }
    }

    private function readComposerData(?string &$json = null): array
    {
        clearstatcache(true, $this->composerFilePath);

        if (! file_exists($this->composerFilePath) && ! is_link($this->composerFilePath)) {
            return [];
        }

        $contents = is_file($this->composerFilePath) ? @file_get_contents($this->composerFilePath) : false;

        if ($contents === false) {
            throw new RuntimeException("Cannot read {$this->composerFilePath}.");
        }

        $json = $contents;

        return $this->decodeComposerData($contents);
    }
}
