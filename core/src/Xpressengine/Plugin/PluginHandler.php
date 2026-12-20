<?php

/**
 * Class PluginHandler
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin;

use Composer\Json\JsonFile;
use Exception;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use RuntimeException;
use Seld\JsonLint\ParsingException;
use Throwable;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\Constants\PluginFiles;
use Xpressengine\Plugin\Exceptions\CannotDeleteActivatedPluginException;
use Xpressengine\Plugin\Exceptions\PluginActivationFailedException;
use Xpressengine\Plugin\Exceptions\PluginAlreadyActivatedException;
use Xpressengine\Plugin\Exceptions\PluginAlreadyDeactivatedException;
use Xpressengine\Plugin\Exceptions\PluginDeactivationFailedException;
use Xpressengine\Plugin\Exceptions\PluginDependencyException;
use Xpressengine\Plugin\Exceptions\PluginNotFoundException;
use ZipArchive;

class PluginHandler
{
    const string STATUS_ACTIVATED = 'activated';

    const string STATUS_DEACTIVATED = 'deactivated';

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
            throw new PluginAlreadyActivatedException;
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
            throw new PluginAlreadyDeactivatedException;
        }

        $activatedPlugins = $this->getActivatedPlugins();

        foreach ($activatedPlugins as $activatedPlugin) {
            $dependencies = $this->getDependencies($activatedPlugin);

            if (in_array($pluginId, $dependencies)) {
                throw new PluginDependencyException;
            }
        }

        $installedVersion = $pluginEntity->getInstalledVersion();

        $pluginObject = $pluginEntity->getObject();

        try {
            $pluginObject->deactivate($installedVersion);
        } catch (Exception) {
            throw new PluginDeactivationFailedException;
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

    private function isPlatformDependency(string $dependency): bool
    {
        return in_array($dependency, ['php', 'php-64bit', 'hhvm'], true)
            || 0 === stripos($dependency, 'ext-')
            || 0 === stripos($dependency, 'lib-');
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
            throw new CannotDeleteActivatedPluginException;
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
            'exception' => $e
        ];

        if ($entity->isActivated() && $isSensitivePlugin) {
            $this->deactivatePlugin($entity->getId());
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

    protected function createCollection($items)
    {
        return new PluginCollection($items);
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

    protected function getPluginsStatus()
    {
        return $this->config->getVal(self::CONFIG_KEY, []);
    }

    protected function getPluginStatus($pluginId, $field = null)
    {
        if ($field === null) {
            $configKey = $pluginId;
        } else {
            $configKey = $pluginId.'.'.$field;
        }

        $configs = $this->getPluginsStatus();

        return array_get($configs, $configKey);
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

    private function registerViewNamespace(PluginEntity $entity)
    {
        $this->viewFactory->addNamespace(
            $entity->getId(),
            $this->getPluginsDir().'/'.$entity->getId()
        );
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
        $originalDirectoryName = str_replace(
            '.'.$uploadFile->getClientOriginalExtension(),
            '',
            $uploadFile->getClientOriginalName(),
        );

        $extractPath = app_storage_path('plugin/'.$originalDirectoryName);

        try {
            $this->ensurePrivateDirectoryExists();

            $this->removeGarageDirectory($extractPath);

            $this->extractZip($uploadFile, $extractPath);
            $this->fixExtracted($extractPath);
            $this->removeVendorDir($extractPath);

            $pluginName = $this->resolvePluginName($extractPath);

            if (! $this->checkExistAlreadyPlugin($pluginName)) {
                throw new InvalidArgumentException(
                    'Plugin already exists',
                );
            }

            $this->movePlugin($extractPath, $pluginName);
        } catch (Exception $e) {
            $this->removeGarageDirectory($extractPath);

            throw $e;
        }

        return $pluginName;
    }

    private function resolvePluginName(string $targetDir): string
    {
        $composerJsonContents = $this->filesystem()->get(
            $targetDir.'/'.PluginFiles::COMPOSER_FILE,
        );

        $pluginInformation = JsonFile::parseJson(
            $composerJsonContents,
        );

        if (isset($pluginInformation['name']) === false) {
            throw new InvalidArgumentException(
                message: 'Plugin name not exists',
            );
        }

        $pluginNamePrefix = self::PLUGIN_VENDOR_NAME.'/';

        if (! is_string($pluginInformation['name'])
            || ! str_starts_with($pluginInformation['name'], $pluginNamePrefix)
            || ! preg_match('/\A[a-z0-9][a-z0-9._-]*\z/i', substr($pluginInformation['name'], strlen($pluginNamePrefix)))) {
            throw new InvalidArgumentException(
                message: 'Plugin name is invalid',
            );
        }

        return str_replace($pluginNamePrefix, '', $pluginInformation['name']);
    }

    private function checkExistAlreadyPlugin($name)
    {
        foreach ([$this->getPrivatesDir(), $this->getPluginsDir()] as $path) {
            if ($this->filesystem()->exists($path.DIRECTORY_SEPARATOR.$name) === true) {
                return false;
            }
        }

        return true;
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

    private function fixExtracted($targetDir)
    {
        $filesystem = $this->filesystem();

        $tempDir = $targetDir.'_temp';

        $filesystem->move($targetDir, $tempDir);

        $directory = $this->searchPluginRootDirectory($tempDir);

        $filesystem->move($directory, $targetDir.'/');

        $filesystem->deleteDirectory($tempDir);
    }

    private function removeGarageDirectory($dir)
    {
        $this->filesystem()->deleteDirectory($dir);
        $this->filesystem()->deleteDirectory($dir.'_temp');
    }

    private function extractZip(UploadedFile $uploadFile, $path)
    {
        $zip = new ZipArchive;

        if (true !== $code = $zip->open($uploadFile)) {
            throw new RuntimeException(
                "Zip archive error [code: {$code}]",
            );
        }

        try {
            $this->assertSafeArchiveEntries($zip);

            if (! $zip->extractTo($path)) {
                throw new RuntimeException('Failed to extract plugin ZIP archive');
            }
        } finally {
            $zip->close();
        }
    }

    private function assertSafeArchiveEntries(ZipArchive $zip): void
    {
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entryName = $zip->getNameIndex($index);

            if ($entryName === false || $this->hasUnsafeArchiveEntry($entryName)) {
                throw new RuntimeException('Unsafe path in plugin ZIP archive');
            }
        }
    }

    private function hasUnsafeArchiveEntry(string $entryName): bool
    {
        $normalizedEntryName = str_replace('\\', '/', $entryName);

        return $normalizedEntryName === ''
            || strpos($normalizedEntryName, '/') === 0
            || preg_match('/^[A-Za-z]:\//', $normalizedEntryName) === 1
            || preg_match('#(^|/)\.\.?(/|$)#', $normalizedEntryName) === 1;
    }

    private function searchPluginRootDirectory($targetDir): string
    {
        try {
            $this->ensureRequiredFilesExist($targetDir);

            return $targetDir;
        } catch (RuntimeException) {
            // 현재 경로가 루트가 아니면 하위 디렉토리로 계속 내려간다.
        }

        $list = $this->filesystem()->directories($targetDir);

        if (count($list) === 1) {
            return $this->searchPluginRootDirectory($list[0]);
        }

        throw new RuntimeException(
            'Unknown the plugin root',
        );
    }

    private function removeVendorDir($path)
    {
        $this->filesystem()->deleteDirectory(
            $path.'/vendor',
        );
    }

    private function ensureRequiredFilesExist(string $targetDir): void
    {
        foreach (PluginFiles::REQUIRED_FILES as $requireFile) {
            $requireFilePath = $targetDir.DIRECTORY_SEPARATOR.$requireFile;

            if ($this->filesystem()->exists($requireFilePath) === false) {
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

    private function movePlugin(string $targetDir, string $pluginName)
    {
        $privateTargetDir = $this->getPrivatesDir().DIRECTORY_SEPARATOR.$pluginName;

        $this->filesystem()->copyDirectory(
            $targetDir,
            $privateTargetDir,
        );

        $this->filesystem()->deleteDirectory($targetDir);
    }

    protected function filesystem()
    {
        return $this->application->make('files');
    }
}
