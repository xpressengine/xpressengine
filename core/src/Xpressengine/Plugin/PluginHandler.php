<?php

/**
 * Class PluginHandler
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin;

use Composer\Json\JsonFile;
use Composer\Package\Loader\ValidatingArrayLoader;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use Xpressengine\Plugin\Constants\PluginFiles;
use Xpressengine\Plugin\Exceptions\CannotDeleteActivatedPluginException;
use Xpressengine\Plugin\Exceptions\PluginActivationFailedException;
use Xpressengine\Plugin\Exceptions\PluginAlreadyActivatedException;
use Xpressengine\Plugin\Exceptions\PluginAlreadyDeactivatedException;
use Xpressengine\Plugin\Exceptions\PluginDeactivationFailedException;
use Xpressengine\Plugin\Exceptions\PluginDependencyException;
use Xpressengine\Plugin\Exceptions\PluginNotFoundException;
use Xpressengine\Support\Archive\ZipArchiveExtractor;
use Xpressengine\Support\Archive\ZipExtractionPolicy;

/**
 * Class PluginHandler
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginHandler
{
    public const string STATUS_ACTIVATED = 'activated';

    public const string STATUS_DEACTIVATED = 'deactivated';

    private const string CONFIG_KEY = 'plugin.list';

    private const string PLUGIN_VENDOR_NAME = 'xpressengine-plugin';

    protected $plugins;

    protected $pluginRepository;

    protected $pluginProvider;

    protected $bootingPlugin;

    protected $config;

    protected $viewFactory;

    protected $pluginRegister;

    private $application;

    protected $registered = [];

    protected $booted = [];

    protected $errors = [];

    public function __construct(
        PluginRepository $pluginRepository,
        PluginProvider $pluginProvider,
        ViewFactory $viewFactory,
        PluginRegister $pluginRegister,
        Application $application,
    ) {
        $this->pluginRepository = $pluginRepository;
        $this->pluginProvider = $pluginProvider;
        $this->viewFactory = $viewFactory;
        $this->pluginRegister = $pluginRegister;
        $this->application = $application;
    }

    public function setConfig($config)
    {
        $this->config = $config;
    }

    public function getPluginsDir()
    {
        return $this->application->make('path.plugins');
    }

    public function getPrivatesDir()
    {
        return $this->application->make('path.privates');
    }

    public function getUnresolvedComponents($plugin = null)
    {
        $unresolved = $this->pluginRegister->getUnresolvedComponents();

        if ($plugin) {
            return array_get($unresolved, $plugin, []);
        }

        return $unresolved;
    }

    public function activatePlugin($pluginId)
    {
        $entity = $this->getPlugin($pluginId);

        if ($entity === null) {
            throw new PluginNotFoundException([
                'plugin' => $pluginId,
            ]);
        }

        if ($entity->getStatus() === static::STATUS_ACTIVATED) {
            throw new PluginAlreadyActivatedException();
        }

        $installedVersion = $entity->getInstalledVersion();

        $entity->getObject();

        $this->updatePlugin($pluginId, false);

        try {
            $entity->activate($installedVersion);
        } catch (Exception $e) {
            throw new PluginActivationFailedException([], 0, $e);
        }

        $entity->setStatus(static::STATUS_ACTIVATED);
        $entity->setInstalledVersion($entity->getVersion());

        $this->setPluginStatus($pluginId, [
            'status' => static::STATUS_ACTIVATED,
            'version' => $entity->getVersion(),
        ]);
    }

    public function deactivatePlugin($pluginId)
    {
        $pluginEntity = $this->getPlugin($pluginId);

        if ($pluginEntity->getStatus() !== static::STATUS_ACTIVATED) {
            throw new PluginAlreadyDeactivatedException();
        }

        $activatedPlugins = $this->getActivatedPlugins();

        foreach ($activatedPlugins as $activatedPlugin) {
            $dependencies = $this->getDependencies($activatedPlugin);

            if (in_array($pluginId, $dependencies)) {
                throw new PluginDependencyException();
            }
        }

        $installedVersion = $pluginEntity->getInstalledVersion();

        $pluginObject = $pluginEntity->getObject();

        try {
            $pluginObject->deactivate($installedVersion);
        } catch (Exception) {
            throw new PluginDeactivationFailedException();
        }

        $pluginEntity->setStatus(static::STATUS_DEACTIVATED);

        $this->setPluginStatus($pluginId, [
            'status' => static::STATUS_DEACTIVATED,
            'version' => $pluginEntity->getInstalledVersion(),
        ]);
    }

    public function getDependencies(PluginEntity $entity)
    {
        $dependencies = $entity->getMetaData('require');

        if ($dependencies === null) {
            $dependencies = [];
        }

        $collection = $this->getPlugins();
        $dependencyPlugins = [];

        foreach ($dependencies as $dependency => $version) {
            if ($this->isPlatformDependency($dependency)) {
                continue;
            }

            [, $id] = explode('/', $dependency, 2);

            $entity = $collection->get($id);

            if ($entity !== null && $entity->getName() === $dependency) {
                $dependencyPlugins[$id] = $entity;
            }
        }

        return $dependencyPlugins;
    }

    public function updatePlugin(string $pluginId, bool $updateStatus = true)
    {
        $entity = $this->getPlugin($pluginId);

        if ($entity === null) {
            throw new PluginNotFoundException([
                'pluginName' => $pluginId,
            ]);
        }

        $this->registerPlugin($entity);

        $installedVersion = $entity->getInstalledVersion();

        if ($entity->checkInstalled() === false || $installedVersion === null) {
            $entity->install();
        }

        if ($entity->checkUpdated($installedVersion) === false) {
            $entity->update($installedVersion);
        }

        if ($updateStatus) {
            $this->setPluginStatus($pluginId, [
                'status' => $entity->getStatus(),
                'version' => $entity->getVersion(),
            ]);
        }
    }

    public function uninstallPlugin($pluginId)
    {
        $entity = $this->getPlugin($pluginId);

        if ($entity->getStatus() === static::STATUS_ACTIVATED) {
            throw new CannotDeleteActivatedPluginException();
        }

        $this->registerPlugin($entity);

        $entity->getObject()->uninstall();

        $configs = $this->getPluginsStatus();
        array_forget($configs, $pluginId);

        $this->setPluginsStatus($configs);
    }

    public function bootPlugins()
    {
        foreach ($this->getActivatedPlugins() as $entity) {
            $this->registerPlugin($entity);
        }

        foreach ($this->getActivatedPlugins() as $entity) {
            $this->bootingPlugin = $entity->getId();

            $this->bootPlugin($entity);
        }
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getAllPlugins($refresh = false)
    {
        if ($refresh === true) {
            $this->plugins = $this->refreshPlugins();

            foreach ($this->plugins as $plugin) {
                /** @var PluginEntity $plugin */
                $installedVersion = $plugin->getInstalledVersion();
                $sourceVersion = $plugin->getVersion();

                if ($plugin->isActivated() && $sourceVersion !== $installedVersion) {
                    if ($plugin->checkInstalled() && $plugin->checkUpdated()) {
                        $this->setPluginStatus($plugin->getId(), [
                            'version' => $sourceVersion,
                            'status' => $plugin->getStatus(),
                        ]);

                        $plugin->setInstalledVersion($sourceVersion);
                    }
                }

                $this->registerPlugin($plugin);
            }
        }

        return $this->getPlugins();
    }

    public function getAllThemes($refresh = false)
    {
        $themes = [];
        $allPlugins = $this->getAllPlugins($refresh);

        /** @var PluginEntity $plugin */
        foreach ($allPlugins as $plugin) {
            if (blank($plugin->getComponentList('theme'))) {
                continue;
            }

            $themes[] = $plugin;
        }

        return new PluginCollection($themes);
    }

    public function getAllExtensions($refresh = false)
    {
        $extensions = [];
        $allPlugins = $this->getAllPlugins($refresh);

        /** @var PluginEntity $plugin */
        foreach ($allPlugins as $plugin) {
            $componentList = $plugin->getComponentList();
            $themeComponentList = $plugin->getComponentList('theme');

            if (filled($themeComponentList) && count($componentList) === count($themeComponentList)) {
                continue;
            }

            $extensions[] = $plugin;
        }

        return new PluginCollection($extensions);
    }

    public function getPlugins()
    {
        if (! $this->plugins) {
            $this->plugins = $this->createCollection(
                $this->pluginRepository->load(),
            );
        }

        return $this->plugins;
    }

    public function refreshPlugins()
    {
        $this->plugins = $this->createCollection($this->pluginRepository->load(true));

        return $this->plugins;
    }

    public function registerAutoload(PluginEntity $entity)
    {
        if ($entity->hasAutoload()) {
            require_once $entity->getAutoloadFile();
        }
    }

    public function getActivatedPlugins()
    {
        return $this->getPlugins()->fetchByStatus(static::STATUS_ACTIVATED);
    }

    public function getPlugin($pluginId)
    {
        return $this->getPlugins()->get($pluginId);
    }

    public function isActivated($pluginId)
    {
        $plugin = $this->getPlugin($pluginId);

        if ($plugin === null) {
            return false;
        }

        return $plugin->isActivated();
    }

    public function addComponent($component)
    {
        $this->pluginRegister->add($component);
    }

    public function uploadPlugin(UploadedFile $uploadFile)
    {
        $workspace = sys_get_temp_dir().'/xe-plugin-'.bin2hex(random_bytes(16));

        if (! mkdir($workspace, 0700)) {
            throw new RuntimeException('Failed to create plugin extraction directory.');
        }

        try {
            ZipArchiveExtractor::extract(
                $uploadFile->getPathname(),
                $workspace,
                ZipExtractionPolicy::Plugin,
            );
            $pluginRoot = $this->findPluginRoot($workspace);
            $pluginName = $this->resolvePluginName($pluginRoot);

            if ($this->pluginDirectoryExists($pluginName)) {
                throw new InvalidArgumentException('Plugin already exists');
            }

            $this->removeBundledDependencies($pluginRoot);
            $this->ensurePrivateDirectoryExists();
            $this->publishPlugin($pluginRoot, $pluginName);

            return $pluginName;
        } finally {
            $this->cleanupPluginWorkspace($workspace);
        }
    }

    protected function registerPlugin(PluginEntity $entity)
    {
        try {
            $pluginId = $entity->getId();

            if (isset($this->registered[$pluginId]) || isset($this->errors[$pluginId])) {
                return;
            }

            $pluginObj = $entity->getObject();

            // register plugin's components
            $this->pluginRegister->addByEntity($entity);

            // bind plugin to application
            $this->application->instance(get_class($pluginObj), $pluginObj);

            // boot plugin
            $pluginObj->register();

            $this->registerViewNamespace($entity);

            $this->registered[$pluginId] = true;
        } catch (Throwable $e) {
            $this->handleError($entity, $e);
        }
    }

    protected function bootPlugin(PluginEntity $entity)
    {
        try {
            $pluginId = $entity->getId();

            if (isset($this->booted[$pluginId]) || isset($this->errors[$pluginId])) {
                return;
            }

            // boot plugin
            $entity->getObject()->boot();

            // boot plugin's components
            $entity->bootComponents($this->pluginRegister);

            $this->booted[$pluginId] = true;
        } catch (Throwable $e) {
            $this->handleError($entity, $e);
        }
    }

    protected function handleError(PluginEntity $entity, Throwable $e)
    {
        $isDebugMode = $this->application->make('config')['app.debug'];

        $isSensitivePlugin = $this->application->make('config')['xe.plugin.sensitive'];

        if ($isDebugMode === true) {
            throw $e;
        }

        $this->errors[$entity->getId()] = [
            'entity' => $entity,
            'exception' => $e,
        ];

        if ($entity->isActivated() && $isSensitivePlugin) {
            $this->deactivatePlugin($entity->getId());
        }
    }

    protected function createCollection($items)
    {
        return new PluginCollection($items);
    }

    protected function getPluginsStatus()
    {
        return $this->config->getVal(self::CONFIG_KEY, []);
    }

    protected function setPluginsStatus(array $configs)
    {
        $this->config->setVal(self::CONFIG_KEY, $configs);
    }

    protected function setPluginStatus($pluginId, array $statusData)
    {
        $configs = $this->getPluginsStatus();
        array_set($configs, $pluginId, $statusData);

        $this->setPluginsStatus($configs);
    }

    protected function filesystem()
    {
        return $this->application->make('files');
    }

    private function isPlatformDependency(string $dependency): bool
    {
        return in_array($dependency, ['php', 'php-64bit', 'hhvm'], true)
            || 0 === stripos($dependency, 'ext-')
            || 0 === stripos($dependency, 'lib-');
    }

    private function registerViewNamespace(PluginEntity $entity)
    {
        $this->viewFactory->addNamespace(
            $entity->getId(),
            $this->getPluginsDir().'/'.$entity->getId(),
        );
    }

    private function resolvePluginName(string $targetDir): string
    {
        $composerJsonContents = $this->filesystem()->get(
            $targetDir.'/'.PluginFiles::COMPOSER_FILE,
        );

        $pluginInformation = JsonFile::parseJson(
            $composerJsonContents,
        );

        $name = $pluginInformation['name'] ?? null;
        $prefix = self::PLUGIN_VENDOR_NAME.'/';

        if (($pluginInformation['type'] ?? null) !== self::PLUGIN_VENDOR_NAME
            || ! is_string($name)
            || ! str_starts_with($name, $prefix)
            || ValidatingArrayLoader::hasPackageNamingError($name) !== null) {
            throw new InvalidArgumentException('Invalid plugin package metadata.');
        }

        return substr($name, strlen($prefix));
    }

    private function pluginDirectoryExists(string $pluginName): bool
    {
        foreach ([$this->getPrivatesDir(), $this->getPluginsDir()] as $directory) {
            if (is_link(rtrim($directory, '/\\'))) {
                throw new RuntimeException('Invalid plugin installation directory.');
            }

            $pluginPath = $directory.DIRECTORY_SEPARATOR.$pluginName;

            if (is_link($pluginPath) || $this->filesystem()->exists($pluginPath)) {
                return true;
            }
        }

        return false;
    }

    private function ensurePrivateDirectoryExists(): void
    {
        $privateDir = $this->getPrivatesDir();

        if (is_dir($privateDir)) {
            return;
        }

        if (mkdir($privateDir, 0755, true) || is_dir($privateDir)) {
            return;
        }

        throw new RuntimeException(
            sprintf('Directory "%s" was not created', $privateDir),
        );
    }

    private function cleanupPluginWorkspace(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        try {
            if (! $this->filesystem()->deleteDirectory($directory) || is_dir($directory)) {
                throw new RuntimeException('Failed to remove plugin workspace.');
            }
        } catch (Throwable $error) {
            // 정리 실패로 원래 설치 오류를 덮거나 설치가 끝난 플러그인을 다시 설치하지 않는다.
            report($error);
        }
    }

    private function findPluginRoot(string $directory): string
    {
        while (! is_file($directory.'/'.PluginFiles::COMPOSER_FILE)
            && ! is_file($directory.'/'.PluginFiles::ENTRY_FILE)) {
            $entries = array_diff(scandir($directory), ['.', '..']);

            if (count($entries) !== 1) {
                throw new RuntimeException('Ambiguous plugin archive layout.');
            }

            $directory .= '/'.reset($entries);

            if (is_link($directory) || ! is_dir($directory)) {
                throw new RuntimeException('Invalid plugin archive layout.');
            }
        }

        $this->ensureRequiredFilesExist($directory);

        return $directory;
    }

    private function removeBundledDependencies(string $pluginRoot): void
    {
        $vendorDirectory = $pluginRoot.'/vendor';

        if (
            is_dir($vendorDirectory)
            && (! $this->filesystem()->deleteDirectory($vendorDirectory) || is_dir($vendorDirectory))
        ) {
            throw new RuntimeException('Failed to remove bundled plugin dependencies.');
        }
    }

    private function ensureRequiredFilesExist(string $targetDir): void
    {
        foreach (PluginFiles::REQUIRED_FILES as $requireFile) {
            $requireFilePath = $targetDir.DIRECTORY_SEPARATOR.$requireFile;

            if (is_link($requireFilePath) || ! is_file($requireFilePath) || filesize($requireFilePath) === 0) {
                throw new RuntimeException(
                    sprintf(
                        'Required file "%s" not found in "%s"',
                        $requireFile,
                        $targetDir,
                    ),
                );
            }
        }
    }

    private function publishPlugin(string $pluginRoot, string $pluginName): void
    {
        $installPath = $this->getPrivatesDir().DIRECTORY_SEPARATOR.$pluginName;

        // 같은 파일시스템에서 복사를 마친 뒤 디렉터리 이름을 바꿔 설치를 완료한다.
        $staging = $this->getPrivatesDir().'/.xe-plugin-'.bin2hex(random_bytes(16));

        if (! mkdir($staging, 0700)) {
            throw new RuntimeException('Failed to stage plugin.');
        }

        try {
            if (
                ! $this->filesystem()->copyDirectory($pluginRoot, $staging)
                || $this->pluginDirectoryExists($pluginName)
                || ! rename($staging, $installPath)
            ) {
                throw new RuntimeException('Failed to install plugin.');
            }
        } finally {
            $this->cleanupPluginWorkspace($staging);
        }
    }
}
