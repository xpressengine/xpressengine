<?php

/**
 * Class PluginEntity
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin;

use Composer\Autoload\ClassLoader;
use Composer\ClassMapGenerator\ClassMapGenerator;
use Composer\InstalledVersions;
use Composer\Semver\Semver;
use Composer\Util\Filesystem;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Support\Str;
use Parsedown;
use Xpressengine\Plugin\Exceptions\PluginFileNotFoundException;
use Xpressengine\Plugin\PluginHandler as Plugin;

/**
 * Class PluginEntity
 *
 * @method bool checkInstalled(?string $installedVersion = null)
 * @method bool checkUpdated(?string $installedVersion = null)
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginEntity implements Arrayable, Jsonable
{
    private const string COMPOSER_REQUIRE_XPRESSENGINE_PATH = 'require.xpressengine/xpressengine';

    private const string README_FILE = 'README.md';

    private const string CHANGELOG_FILE = 'CHANGELOG.md';

    private const string COMPOSER_FILE = 'composer.json';

    private const string COMPOSER_AUTOLOAD_FILE = 'vendor/autoload.php';

    protected string $id;

    protected string $pluginFile;

    protected string $class;

    protected ?AbstractPlugin $object;

    protected string $status;

    protected ?string $installedVersion = null;

    protected array $componentInfo = [];

    protected array $metaData;

    protected mixed $remoteData = null;

    public function __construct($id, $path, $class, $metaData, $object = null)
    {
        $this->id = $id;
        $this->pluginFile = $path;
        $this->class = $class;
        $this->metaData = $metaData;
        $this->object = $object;

        $this->status = Plugin::STATUS_DEACTIVATED;
    }

    public function __call($method, $arguments)
    {
        return call_user_func_array(
            [$this->getObject(), $method],
            $arguments,
        );
    }

    public function getClass()
    {
        return $this->class;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getObject()
    {
        if ($this->object instanceof AbstractPlugin) {
            return $this->object;
        }

        $pluginFilePath = realpath($this->pluginFile);

        if (
            $pluginFilePath === false
            || ! is_file($pluginFilePath)
            || ! is_readable($pluginFilePath)
        ) {
            throw new PluginFileNotFoundException(['path' => $this->pluginFile]);
        }

        // 진입 파일이 참조하는 부모 클래스와 트레이트도 자동 로딩한다.
        $this->registerPluginAutoload();
        require_once $pluginFilePath;

        $this->object = new $this->class;

        return $this->object;
    }

    public function getPath($path = '')
    {
        $pluginObj = $this->getObject();

        return $pluginObj->path($path);
    }

    public function isActivated()
    {
        return $this->status === Plugin::STATUS_ACTIVATED;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function setStatus($status)
    {
        $this->status = $status;
    }

    public function getIcon()
    {
        $icon = $this->getMetaData(
            field: 'extra.xpressengine.icon',
        );

        if ($icon === null) {
            return null;
        }

        $path = $this->getPath($icon);

        if (realpath($path) !== false) {
            $class = $this->class;

            return $class::asset($icon);
        }

        if (realpath(base_path($icon)) !== false) {
            return asset($icon);
        }

        return null;
    }

    public function getScreenshots()
    {
        $screenshots = $this->getMetaData(
            field: 'extra.xpressengine.screenshots',
        );

        if (empty($screenshots)) {
            return [];
        }

        $resolved = [];

        foreach ($screenshots as $screenshot) {
            $path = $this->getPath($screenshot);

            if (realpath($path) !== false) {
                $class = $this->class;
                $file = $class::asset($screenshot);

                $resolved[] = $file;
            }

            if (realpath(base_path($screenshot)) !== false) {
                $resolved[] = asset($screenshot);
            }
        }

        return $resolved;
    }

    public function getInstalledVersion()
    {
        return $this->installedVersion;
    }

    public function setInstalledVersion($version)
    {
        $this->installedVersion = $version;
    }

    public function hasRemoteData()
    {
        if ($this->remoteData !== null) {
            return true;
        }

        return false;
    }

    public function setRemoteData($data)
    {
        $this->remoteData = $data;
    }

    public function needUpdateInstall()
    {
        $installedVersion = $this->getInstalledVersion();

        return ! $this->checkInstalled($installedVersion) || ! $this->checkUpdated($installedVersion);
    }

    public function hasUpdate()
    {
        if ($this->hasRemoteData()) {
            return version_compare(
                $this->getLatestVersion(),
                $this->getVersion(),
                operator: '>',
            );
        }

        return false;
    }

    public function getLatestVersion()
    {
        if ($this->hasRemoteData()) {
            return data_get($this->remoteData, 'latest_release.version');
        }

        return null;
    }

    public function getVersions()
    {
        if ($this->hasRemoteData()) {
            return data_get($this->remoteData, 'releases');
        }

        return [];
    }

    public function setMetaData(array $data)
    {
        $this->metaData = $data;
    }

    public function getMetaData($field = null)
    {
        if ($field === null) {
            return $this->metaData;
        } else {
            return array_get($this->metaData, $field);
        }
    }

    public function getTitle()
    {
        return $this->getMetaData('extra.xpressengine.title') ?? Str::title($this->getId());
    }

    public function getDescription()
    {
        return $this->getMetaData('description');
    }

    public function getSupport($field = null)
    {
        $metaData = $this->getMetaData();

        $support = array_get($metaData, 'support');

        if ($support === null) {
            if ($field === null) {
                return [];
            } else {
                return null;
            }
        }

        if ($field === null) {
            return $support;
        } else {
            return array_get($support, $field);
        }
    }

    public function getReadMe()
    {
        if ($this->hasRemoteData()) {
            return data_get($this->remoteData, 'details', '');
        }

        $file = $this->getPath(self::README_FILE);

        if (file_exists($file) === false) {
            return '';
        }

        return Parsedown::instance()
            ->setSafeMode(true)
            ->setMarkupEscaped(true)
            ->text(file_get_contents($file));
    }

    public function getChangeLog()
    {
        if ($this->hasRemoteData()) {
            $logs = '';

            foreach (data_get($this->remoteData, 'releases', []) as $release) {
                $content = data_get($release, 'parsed_changelog') ?: '-';

                $logs .= "<dt>{$release->version}</dt><dd>{$content}</dd>";
            }

            return "<dl>{$logs}</dl>";
        }

        $changelogFilePath = $this->getPath(self::CHANGELOG_FILE);

        if (! file_exists($changelogFilePath)) {
            return '';
        }

        return nl2br(file_get_contents($changelogFilePath));
    }

    public function getName()
    {
        return $this->getMetaData('name');
    }

    public function getKeywords()
    {
        return $this->getMetaData('keywords');
    }

    public function getAuthors()
    {
        $authors = $this->getMetaData('authors');

        if ($authors === null) {
            return [];
        }

        return $authors;
    }

    public function getAuthor()
    {
        $authors = $this->getAuthors();

        if (empty($authors)) {
            return null;
        }

        return array_shift($authors);
    }

    public function getVersion()
    {
        return $this->getMetaData('version');
    }

    public function getLicense()
    {
        return $this->getMetaData('license');
    }

    public function getComponentList($type = null)
    {
        $componentList = $this->getMetaData('extra.xpressengine.component');

        if ($componentList === null) {
            $componentList = [];
        }

        if ($type === null) {
            return $componentList;
        }

        $componentsFetched = [];

        array_walk(
            $componentList,
            function ($info, $key) use (&$componentsFetched, $type) {
                $componentType = $this->getComponentType($key);

                if ($componentType === $type) {
                    $componentsFetched[$key] = $info;
                }
            },
        );

        return $componentsFetched;
    }

    public function bootComponents(PluginRegister $container)
    {
        foreach ($this->getComponentList() as $id => $info) {
            /** @var class-string<ComponentInterface>|null $class */
            $class = $container->get($id);

            if ($class !== null) {
                $class::boot();
            }
        }
    }

    public static function getComponentType($id)
    {
        $componentIdSegments = explode('/', $id);

        $componentTypeIndex = count($componentIdSegments) - 2;

        return $componentIdSegments[$componentTypeIndex] ?? null;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'path' => $this->pluginFile,
            'class' => $this->class,
            'status' => $this->getStatus(),
            'metaData' => $this->metaData,
        ];
    }

    public function toJson($options = 0)
    {
        return json_encode($this->toArray(), $options);
    }

    public function hasVendor()
    {
        $vendorDir = dirname($this->pluginFile).DIRECTORY_SEPARATOR.'vendor';

        return file_exists($vendorDir) && is_dir($vendorDir);
    }

    public function getAutoloadFile()
    {
        return dirname($this->pluginFile).DIRECTORY_SEPARATOR.self::COMPOSER_AUTOLOAD_FILE;
    }

    public function hasAutoload()
    {
        return file_exists($this->getAutoloadFile());
    }

    public function isPrivate()
    {
        $pluginDir = dirname($this->pluginFile);

        return is_link($pluginDir) || app(Filesystem::class)->isJunction($pluginDir);
    }

    public function isSelfInstalled()
    {
        return $this->hasVendor() || $this->isPrivate();
    }

    public function requireCoreVersion()
    {
        return $this->getMetaData(self::COMPOSER_REQUIRE_XPRESSENGINE_PATH) ?: __XE_VERSION__;
    }

    public function isAllowVersion()
    {
        return Semver::satisfies(
            version: __XE_VERSION__,
            constraints: $this->requireCoreVersion(),
        );
    }

    protected function registerPluginAutoload()
    {
        if ($this->hasAutoload()) {
            require_once $this->getAutoloadFile();
        }

        // A vendor bootstrap can load dependencies without registering the plugin itself.
        $this->registerPluginComposerAutoload($this->pluginFile);
    }

    private function registerPluginComposerAutoload(string $pluginFilePath): void
    {
        static $registered = [];
        $directory = realpath(dirname($pluginFilePath));

        if ($directory === false || isset($registered[$directory])) {
            return;
        }

        $manifestPath = $this->resolveAutoloadPath($directory, self::COMPOSER_FILE);
        $contents = $manifestPath === null
            ? null
            : (new MetaFileReader(self::COMPOSER_FILE))->readContents($directory);
        $manifest = json_decode($contents ?? '', true);
        $manifest = is_array($manifest) ? $manifest : [];
        $autoload = array_replace(
            (array) $this->getMetaData('autoload'),
            (array) ($manifest['autoload'] ?? []),
        );
        $package = $manifest['name'] ?? $this->getName();

        if (
            (
                empty($autoload['psr-4'])
                && empty($autoload['classmap'])
                && empty($autoload['files'])
            )
            || $this->isComposerInstallPath($directory, $package)
        ) {
            return;
        }

        $loader = $this->createPluginLoader($directory, $autoload);

        if (
            $loader->getPrefixesPsr4()
            || $loader->getFallbackDirsPsr4()
            || $loader->getClassMap()
        ) {
            $loader->register(false);
        }

        $registered[$directory] = true;
        $this->registerPluginComposerFiles($autoload['files'] ?? [], $directory, $package);
    }

    private function registerPluginComposerFiles(mixed $paths, string $pluginDirectoryPath, mixed $packageName): void
    {
        $packageName = is_string($packageName) ? strtolower($packageName) : null;

        foreach ((array) $paths as $path) {
            if (! is_string($path)) {
                continue;
            }

            // Composer deduplicates by package and relative path, even across different install directories.
            $fileIdentifier = $packageName === null ? null : hash('md5', $packageName.':'.$path);

            if ($fileIdentifier !== null && ! empty($GLOBALS['__composer_autoload_files'][$fileIdentifier])) {
                continue;
            }

            $autoloadFile = $this->resolveAutoloadPath($pluginDirectoryPath, $path);

            if ($autoloadFile === null || ! is_file($autoloadFile)) {
                continue;
            }

            if ($fileIdentifier !== null) {
                $GLOBALS['__composer_autoload_files'][$fileIdentifier] = true;
            }

            require_once $autoloadFile;
        }
    }

    private function isComposerInstallPath(string $directory, $name): bool
    {
        if (
            ! is_string($name)
            || $name === ''
            || ! InstalledVersions::isInstalled($name)
        ) {
            return false;
        }

        $installed = InstalledVersions::getInstallPath($name);

        return $installed !== null && realpath($installed) === $directory;
    }

    private function createPluginLoader(string $directory, $autoload): ClassLoader
    {
        $loader = new ClassLoader;
        $this->registerPluginPsr4Autoload($loader, $autoload['psr-4'] ?? [], $directory);
        $this->registerPluginClassMapAutoload($loader, $autoload['classmap'] ?? [], $directory);

        return $loader;
    }

    private function resolveAutoloadPath(string $directory, string $path): ?string
    {
        $resolved = realpath($directory.'/'.$path);

        if (
            $resolved === false
            || (
                $resolved !== $directory
                && ! str_starts_with(
                    $resolved,
                    $directory.DIRECTORY_SEPARATOR,
                )
            )
        ) {
            return null;
        }

        return $resolved;
    }

    private function registerPluginPsr4Autoload(
        object $composerLoader,
        mixed $psr4AutoloadConfig,
        string $pluginDirectoryPath,
    ): void {
        if (! is_array($psr4AutoloadConfig)) {
            return;
        }

        foreach ($psr4AutoloadConfig as $namespace => $paths) {
            $autoloadPaths = $this->resolvePluginAutoloadPaths(
                paths: $paths,
                pluginDirectoryPath: $pluginDirectoryPath,
            );

            $autoloadPaths = array_values(array_filter($autoloadPaths, is_dir(...)));

            if (filled($autoloadPaths)) {
                $composerLoader->addPsr4($namespace, $autoloadPaths);
            }
        }
    }

    private function registerPluginClassMapAutoload(
        object $composerLoader,
        mixed $classMapAutoloadConfig,
        string $pluginDirectoryPath,
    ): void {
        $pluginAutoloadPaths = $this->resolvePluginAutoloadPaths(
            $classMapAutoloadConfig,
            $pluginDirectoryPath,
        );

        foreach ($pluginAutoloadPaths as $autoloadPath) {
            $composerLoader->addClassMap(
                ClassMapGenerator::createMap($autoloadPath),
            );
        }
    }

    private function resolvePluginAutoloadPaths(mixed $paths, string $pluginDirectoryPath): array
    {
        $autoloadPaths = [];

        foreach ((array) $paths as $path) {
            if (! is_string($path)) {
                continue;
            }

            $resolved = $this->resolveAutoloadPath($pluginDirectoryPath, $path);

            if ($resolved !== null) {
                $autoloadPaths[] = $resolved;
            }
        }

        return $autoloadPaths;
    }
}
