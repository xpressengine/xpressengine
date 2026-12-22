<?php

/**
 * AbstractPlugin class. This file is part of the Xpressengine package.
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

use ArgumentCountError;
use Composer\Json\JsonFile;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory as ViewFactory;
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

/**
 * XE에 등록된 플러그인의 전체적인 관리를 담당한다.
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class PluginHandler
{
    /**
     * 활성화 된 상태
     */
    const STATUS_ACTIVATED = 'activated';

    /**
     * 비활성화 된 상태
     */
    const STATUS_DEACTIVATED = 'deactivated';

    /**
     * 플러그인이 package name에 지정해야 하는 vendor
     */
    public const PLUGIN_VENDOR_NAME = 'xpressengine-plugin';

    /**
     * 플러그인 상태를 저장하는 config key다.
     */
    protected $configKey = 'plugin.list';

    /**
     * 등록된 플러그인을 목록
     *
     * @var PluginCollection
     */
    protected $plugins;

    /**
     * @var PluginRepository
     */
    protected $pluginRepository;

    /**
     * @var PluginProvider
     */
    protected $pluginProvider;

    /**
     * 현재 부팅중인 플러그인의 id
     *
     * @var string
     */
    protected $bootingPlugin;

    /**
     * 플러그인 관련 설정 정보를 저장함.
     *
     * @var ConfigManager
     */
    protected $config;

    /**
     * view factory
     *
     * @var ViewFactory
     */
    protected $viewFactory;

    /**
     * register
     *
     * @var PluginRegister
     */
    protected $pluginRegister;

    /** @var PluginRepository */
    protected $repo;

    /** @var PluginProvider */
    protected $provider;

    /** @var PluginRegister */
    protected $register;

    /**
     * laravel application
     *
     * @var Application
     */
    private $application;

    /**
     * Registered plugins
     *
     * @var array
     */
    protected $registered = [];

    /**
     * Booted plugins
     *
     * @var array
     */
    protected $booted = [];

    /**
     * An error occurred plugins
     *
     * @var array
     */
    protected $errors = [];

    /**
     * 생성자. 플러그인 관리에 필요한 요소들을 주입받는다.
     *
     * 3.1.3과 이후 버전의 이름 붙은 인수를 모두 받는다.
     */
    public function __construct(
        ?PluginRepository $repo = null,
        ?PluginProvider $provider = null,
        ?ViewFactory $viewFactory = null,
        ?PluginRegister $register = null,
        ?Application $app = null,
        ?PluginRepository $pluginRepository = null,
        ?PluginProvider $pluginProvider = null,
        ?PluginRegister $pluginRegister = null,
        ?Application $application = null,
    ) {
        $this->pluginRepository = $repo ?? $pluginRepository ?? throw new ArgumentCountError(
            'Missing plugin repository',
        );

        $this->pluginProvider = $provider ?? $pluginProvider ?? throw new ArgumentCountError(
            'Missing plugin provider',
        );

        $this->viewFactory = $viewFactory ?? throw new ArgumentCountError('Missing view factory');

        $this->pluginRegister = $register ?? $pluginRegister ?? throw new ArgumentCountError(
            'Missing plugin register',
        );

        $this->application = $app ?? $application ?? throw new ArgumentCountError('Missing application');

        // 하위 클래스가 의존성을 교체해도 같은 객체를 사용한다.
        $this->repo = &$this->pluginRepository;
        $this->provider = &$this->pluginProvider;
        $this->register = &$this->pluginRegister;
    }

    /**
     * config manager를 설정한다.
     *
     * @param ConfigManager $config config manager
     *
     * @return void
     */
    public function setConfig($config)
    {
        $this->config = $config;
    }

    /**
     * plugin directory 경로를 반환한다.
     *
     * @return string
     */
    public function getPluginsDir()
    {
        return $this->application['path.plugins'];
    }

    /**
     * @deprecated since 3.0.1 경로는 애플리케이션의 path.plugins에서만 읽는다.
     */
    public function setPluginsDir($path)
    {
        // 3.1.3에서도 이 호출은 경로를 바꾸지 않았다.
    }

    /**
     * private plugin directory 경로를 반환한다.
     *
     * @return string
     */
    public function getPrivatesDir()
    {
        return $this->application['path.privates'];
    }

    /**
     * get Unresolved Components
     *
     * @param string|null $plugin target plugin
     *
     * @return array
     */
    public function getUnresolvedComponents($plugin = null)
    {
        $unresolved = $this->pluginRegister->getUnresolvedComponents();

        if ($plugin) {
            return array_get($unresolved, $plugin, []);
        }

        return $unresolved;
    }

    /**
     * 주어진 플러그인을 활성화한다. 활성화된 플러그인 목록은 XE에 저장된다.
     *
     * @param string $pluginId 활성화 할 플러그인의 id
     *
     * @return void
     * @throws PluginNotFoundException 플러그인을 찾지 못한 경우
     * @throws PluginAlreadyActivatedException 이미 활성화된 경우
     * @throws PluginActivationFailedException activate() 호출이 실패한 경우
     * @throws Throwable
     */
    public function activatePlugin($pluginId)
    {
        $entity = $this->getPlugin($pluginId);

        // 플러그인이 존재하는지 검사한다.
        if ($entity === null) {
            throw new PluginNotFoundException([
                'plugin' => $pluginId,
            ]);
        }

        // 플러그인이 이미 활성화되어있는 상태인지 체크한다.
        if ($entity->getStatus() === static::STATUS_ACTIVATED) {
            throw new PluginAlreadyActivatedException;
        }

        // 기존에 설치(활성화)된 적이 있는지 검사한다. 기존에 활성화된 적이 있다면 설치된 버전을 조회한다.
        $installedVersion = $entity->getInstalledVersion();

        // 플러그인의 컴포넌트 정보를 셋팅한다
        $entity->getObject();

        $this->updatePlugin($pluginId, false);

        // 플러그인 활성화. 플러그인을 활성화할 때마다 각 플러그인의 activate() 메소드를 호출해준다.
        try {
            $entity->activate($installedVersion);
        } catch (Exception $e) {
            throw new PluginActivationFailedException([], null, $e);
        }

        $entity->setStatus(static::STATUS_ACTIVATED);
        $entity->setInstalledVersion($entity->getVersion());

        // 활성화 된 플러그인의 정보를 config에 기록한다.
        $this->setPluginStatus($pluginId, [
            'status' => static::STATUS_ACTIVATED,
            'version' => $entity->getVersion(),
        ]);
    }

    /**
     * 주어진 플러그인을 비활성화한다.
     *
     * @param string $pluginId 비활성화 할 플러그인의 id
     *
     * @return void
     * @throws PluginAlreadyDeactivatedException 이미 비활성화된 경우
     * @throws PluginDependencyException 비활성화 대상에 의존하는 활성 플러그인이 있는 경우
     * @throws PluginDeactivationFailedException deactivate() 호출이 실패한 경우
     */
    public function deactivatePlugin($pluginId)
    {
        $pluginEntity = $this->getPlugin($pluginId);

        // 비활성화하려는 플러그인이 활성화되어있는 상태인지 체크한다.
        if ($pluginEntity->getStatus() !== static::STATUS_ACTIVATED) {
            throw new PluginAlreadyDeactivatedException;
        }

        // 비활성화하려는 플러그인에 의존하는 활성화 상태인 플러그인이 있는지 검사한다.
        // 만약 의존하는 플러그인이 있다면, 비활성화시키지 않고 예외 처리한다.
        $activatedPlugins = $this->getActivatedPlugins();

        foreach ($activatedPlugins as $activatedPlugin) {
            $dependencies = $this->getDependencies($activatedPlugin);

            if (in_array($pluginId, $dependencies)) {
                throw new PluginDependencyException;
            }
        }

        // 기존에 설치(활성화)된 적이 있는지 검사한다. 기존에 활성화된 적이 있다면 설치된 버전을 조회한다.
        $installedVersion = $pluginEntity->getInstalledVersion();

        // 플러그인 비활성화. 플러그인을 비활성화할 때마다 각 플러그인의 deactivate() 메소드를 호출해준다.
        // 각 플러그인은 deactivate() 메소드에서 자신이 XE에 설치된 상황을 파악한 후, 비활성화에 필요한 준비를 한다.
        $pluginObject = $pluginEntity->getObject();

        try {
            $pluginObject->deactivate($installedVersion);
        } catch (Exception $e) {
            throw new PluginDeactivationFailedException;
        }

        $pluginEntity->setStatus(static::STATUS_DEACTIVATED);

        // 비활성화된 플러그인 정보를 config에 기록한다.
        $this->setPluginStatus($pluginId, [
            'status' => static::STATUS_DEACTIVATED,
            'version' => $pluginEntity->getInstalledVersion(),
        ]);
    }

    /**
     * 의존성 자료 정보를 반환함.
     *
     * @param PluginEntity $entity plugin entity
     * @return array
     */
    public function getDependencies(PluginEntity $entity)
    {
        // 이미 dependency 자료는 모두 composer를 통해 설치돼 있다고 가정한다.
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

    /**
     * 플러그인을 업데이트한다.
     *
     * @param string $pluginId 업데이트할 플러그인의 아이디
     * @param bool $updateStatus true일 경우, 업데이트한 플러그인의 상태를 status에 업데이트한다.
     *
     * @return void
     *
     * @throws PluginNotFoundException 플러그인을 찾지 못한 경우
     * @throws Throwable
     */
    public function updatePlugin(string $pluginId, bool $updateStatus = true)
    {
        $entity = $this->getPlugin($pluginId);

        // 플러그인이 존재하는지 검사한다.
        if ($entity === null) {
            throw new PluginNotFoundException([
                'pluginName' => $pluginId,
            ]);
        }

        $this->registerPlugin($entity);

        // 기존에 설치(활성화)된 적이 있다면 설치된 버전을 조사한다.
        $installedVersion = $entity->getInstalledVersion();

        // 플러그인이 설치되어 있는지 검사한다.
        if ($entity->checkInstalled() === false || $installedVersion === null) {
            $entity->install();
        }

        // 플러그인이 최신업데이트 상태인지 검사하고, 업데이트가 필요하면 업데이트 한다.
        if ($entity->checkUpdated($installedVersion) === false) {
            $entity->update($installedVersion);
        }

        if ($updateStatus) {
            // 플러그인의 정보를 config에 기록한다.
            $this->setPluginStatus($pluginId, [
                'status' => $entity->getStatus(),
                'version' => $entity->getVersion(),
            ]);
        }
    }

    /**
     * 주어진 플러그인을 uninstall 한다.
     *
     * @param string $pluginId 삭제할 플러그인의 id
     *
     * @return void
     * @throws CannotDeleteActivatedPluginException 활성화된 플러그인인 경우
     * @throws Throwable
     */
    public function uninstallPlugin($pluginId)
    {
        $entity = $this->getPlugin($pluginId);

        // 우선 활성화 상태인 플러그인인지 체크한다. 활성화 상태라면 삭제하지 않고 예외 처리한다.
        if ($entity->getStatus() === static::STATUS_ACTIVATED) {
            throw new CannotDeleteActivatedPluginException;
        }

        $this->registerPlugin($entity);

        $entity->getObject()->uninstall();

        // status list에서 해당 플러그인 정보를 삭제한다.
        $configs = $this->getPluginsStatus();
        array_forget($configs, $pluginId);

        $this->setPluginsStatus($configs);
    }

    /**
     * 활성화 된 플러그인을 부팅한다. 이 메소드는 모든 요청에서 항상 호출되며, 활성화 된 모든 플러그인의 boot()메소드를 호출한다.
     * 각 플러그인은 모든 요청에서 항상 작동되어야 할 작업을 boot() 메소드로 작성해 놓아야 한다.
     *
     * @return void
     *
     * @throws Throwable
     */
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

    /**
     * Returns errors for boot plugins.
     *
     * @return array
     */
    public function getErrors()
    {
        return $this->errors;
    }

    /**
     * 등록된 플러그인의 목록을 반환한다.
     *
     * @param bool $refresh true일 경우, cache를 사용하지 않고 다시 목록을 생성하여 반환한다.
     *
     * @return PluginCollection
     * @throws Throwable
     */
    public function getAllPlugins($refresh = false)
    {
        if ($refresh === true) {
            $this->refreshPlugins();

            // 각 플러그인의 설치된 버전과 실제버전이 다르고, 별도의 install이나 update가 필요없을 경우, 설치된 버전정보를 갱신한다.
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

                // plugin 관리 기능을 위해 register 를 수행
                $this->registerPlugin($plugin);
            }
        }

        return $this->getPlugins();
    }

    /**
     * 등록된 테마 목록을 반환
     *
     * @param bool $refresh true일 경우, cache를 사용하지 않고 다시 목록을 생성하여 반환한다.
     *
     * @return PluginCollection
     *
     * @throws Throwable
     */
    public function getAllThemes($refresh = false)
    {
        $themes = [];
        $allPlugins = $this->getAllPlugins($refresh);

        /** @var PluginEntity $plugin */
        foreach ($allPlugins as $plugin) {
            if (empty($plugin->getComponentList('theme'))) {
                continue;
            }

            $themes[] = $plugin;
        }

        return new PluginCollection($themes);
    }

    /**
     * 등록된 익스텐션 목록을 반환
     *
     * @param bool $refresh true일 경우, cache를 사용하지 않고 다시 목록을 생성하여 반환한다.
     *
     * @return PluginCollection
     *
     * @throws Throwable
     */
    public function getAllExtensions($refresh = false)
    {
        $extensions = [];
        $allPlugins = $this->getAllPlugins($refresh);

        /** @var PluginEntity $plugin */
        foreach ($allPlugins as $plugin) {
            $componentList = $plugin->getComponentList();
            $themeComponentList = $plugin->getComponentList('theme');

            // 전체 컴포넌트가 테마 컴포넌트만으로 구성된 경우 테마로 분류한다.
            if (
                ! empty($themeComponentList)
                && count($componentList) === count($themeComponentList)
            ) {
                continue;
            }

            $extensions[] = $plugin;
        }

        return new PluginCollection($extensions);
    }

    /**
     * 등록된 플러그인의 목록을 반환한다.
     *
     * @return PluginCollection
     */
    public function getPlugins()
    {
        if (! $this->plugins) {
            $this->plugins = $this->createCollection(
                $this->pluginRepository->load(),
            );
        }

        return $this->plugins;
    }

    /**
     * 설치된 플러그인 목록 캐시를 갱신한다.
     *
     * @return PluginCollection
     */
    public function refreshPlugins()
    {
        $this->plugins = $this->createCollection($this->pluginRepository->load(true));

        return $this->plugins;
    }

    /**
     * 플러그인이 composer autoload 파일을 가지고 있을 경우 autoload를 등록한다.
     *
     * @param PluginEntity $entity plugin
     * @return void
     */
    public function registerAutoload(PluginEntity $entity)
    {
        if ($entity->hasAutoload()) {
            require_once $entity->getAutoloadFile();
        }
    }

    /**
     * 활성화 된 플러그인의 목록을 반환한다.
     *
     * @return PluginEntity[]
     */
    public function getActivatedPlugins()
    {
        return $this->getPlugins()->fetchByStatus(static::STATUS_ACTIVATED);
    }

    /**
     * 주어진 pluginId에 해당하는 플러그인을 조회하여 반환한다. PluginEntity 형태로 반환한다.
     *
     * @param string $pluginId 조회할 plugin의 id
     *
     * @return PluginEntity
     */
    public function getPlugin($pluginId)
    {
        return $this->getPlugins()->get($pluginId);
    }

    /**
     * 플러그인이 활성화되었는지 조사한다.
     *
     * @param string $pluginId 조사할 플러그인 아이디
     *
     * @return bool 활성화된 플러그인일 경우 true 반환
     */
    public function isActivated($pluginId)
    {
        $plugin = $this->getPlugin($pluginId);

        if ($plugin === null) {
            return false;
        }

        return $plugin->isActivated();
    }

    /**
     * 컴포넌트를 Register에 추가한다.
     *
     * @param string $component component class name
     *
     * @return void
     */
    public function addComponent($component)
    {
        $this->pluginRegister->add($component);
    }

    /**
     * Upload the plugin zip file
     *
     * @param UploadedFile $uploadFile upload plugin file
     *
     * @return string
     *
     * @throws Exception
     */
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
                throw new InvalidArgumentException('Plugin already exists');
            }

            $this->movePlugin($extractPath, $pluginName);
        } catch (Exception $e) {
            $this->removeGarageDirectory($extractPath);

            throw $e;
        }

        return $pluginName;
    }

    /**
     * 플러그인에서 제공하는 요소들을 바인딩한다.
     *
     * @param PluginEntity $entity 플러그인
     *
     * @return void
     * @throws Throwable
     */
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
        } catch (Exception $e) {
            $this->handleError($entity, $e);
        } catch (Throwable $e) {
            $this->recordPluginError($entity, $e);
        }
    }

    /**
     * 플러그인을 부트한다.
     *
     * @param PluginEntity $entity 부트시킬 플러그인
     *
     * @return void
     *
     * @throws Throwable
     */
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
        } catch (Exception $e) {
            $this->handleError($entity, $e);
        } catch (Throwable $e) {
            $this->recordPluginError($entity, $e);
        }
    }

    /**
     * Handle errors for boot plugins.
     *
     * @param PluginEntity $entity plugin
     * @param Exception $e exception
     * @return void
     * @throws Exception debug 모드에서는 예외를 다시 던진다.
     */
    protected function handleError(PluginEntity $entity, Exception $e)
    {
        $this->recordPluginError($entity, $e);
    }

    /**
     * Create a new instance of the plugin collection.
     *
     * @param array $items plugins
     * @return PluginCollection
     */
    protected function createCollection($items)
    {
        return new PluginCollection($items);
    }

    /**
     * 플러그인들의 상태정보를 조회한다.
     *
     * @return mixed
     */
    protected function getPluginsStatus()
    {
        return $this->config->getVal($this->configKey, []);
    }

    /**
     * 주어진 플러그인의 상태정보를 조회한다.
     *
     * @param string $pluginId plugin id
     * @param null $field 'version' or 'status'
     *
     * @return mixed
     */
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

    /**
     * 플러그인 상태정보를 갱신한다.
     *
     * @param array $configs status list
     *
     * @return void
     */
    protected function setPluginsStatus(array $configs)
    {
        $this->config->setVal($this->configKey, $configs);
    }

    /**
     * 지정한 플러그인의 상태 정보를 통째로 갱신한다.
     *
     * @param string $pluginId plugin id
     * @param array<string, mixed> $statusData status/version 정보를 담은 배열
     *
     * @return void
     */
    protected function setPluginStatus($pluginId, array $statusData)
    {
        $configs = $this->getPluginsStatus();
        array_set($configs, $pluginId, $statusData);

        $this->setPluginsStatus($configs);
    }

    /**
     * Return the filesystem instance
     *
     * @return Filesystem
     */
    protected function filesystem()
    {
        return $this->getFilesystem();
    }

    protected function getFilesystem()
    {
        return $this->application['files'];
    }

    /**
     * composer 플랫폼 의존성은 플러그인 관계 검사에서 제외한다.
     */
    private function isPlatformDependency(string $dependency): bool
    {
        return in_array($dependency, [
            'php',
            'php-64bit',
            'hhvm',
        ], true)
            || 0 === stripos($dependency, 'ext-')
            || 0 === stripos($dependency, 'lib-');
    }

    // 기존 예외 처리 훅의 시그니처를 유지하고 PHP 오류는 원본 그대로 기록한다.
    private function recordPluginError(PluginEntity $entity, Throwable $e): void
    {
        // 개발 중에는 플러그인 자동 비활성화보다 즉시 예외 전파가 우선이다.
        $isDebugMode = $this->application['config']['app.debug'];

        // 부팅 실패한 활성 플러그인을 자동 비활성화할지 결정하는 운영 안전장치다.
        $isSensitivePlugin = $this->application['config']['xe.plugin.sensitive'];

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

    /**
     * 플러그인의 view namespace를 지정한다.
     *
     * @param PluginEntity $entity 플러그인
     *
     * @return void
     */
    private function registerViewNamespace(PluginEntity $entity)
    {
        $this->viewFactory->addNamespace(
            $entity->getId(),
            $this->getPluginsDir().'/'.$entity->getId(),
        );
    }

    /**
     * composer.json에서 플러그인 패키지 이름을 해석한다.
     *
     * @param string $targetDir 압축 해제된 플러그인 루트 디렉토리
     *
     * @return string
     *
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     * @throws ParsingException
     */
    private function resolvePluginName(string $targetDir): string
    {
        $composerJsonContents = $this->filesystem()->get(
            $targetDir.'/'.PluginFiles::COMPOSER_FILE,
        );

        $pluginInformation = JsonFile::parseJson($composerJsonContents);

        if (isset($pluginInformation['name']) === false) {
            throw new InvalidArgumentException('Plugin name not exists');
        }

        $pluginNamePrefix = self::PLUGIN_VENDOR_NAME.'/';

        if (strpos($pluginInformation['name'], $pluginNamePrefix) === false) {
            throw new InvalidArgumentException('Plugin name is invalid');
        }

        return str_replace($pluginNamePrefix, '', $pluginInformation['name']);
    }

    /**
     * Determine if the given plugin name already exists
     *
     * @param string $name target directory name
     *
     * @return bool
     */
    private function checkExistAlreadyPlugin($name)
    {
        foreach ([
            $this->getPrivatesDir(),
            $this->getPluginsDir(),
        ] as $path) {
            if ($this->filesystem()->exists($path.DIRECTORY_SEPARATOR.$name) === true) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks if a private directory exists and creates it if it does not exist.
     *
     * @return void
     * @throws RuntimeException
     */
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

    /**
     * Fix the root path for the extracted plugin
     *
     * @param string $targetDir target directory name
     *
     * @return void
     * @throws Exception
     */
    private function fixExtracted($targetDir)
    {
        $filesystem = $this->filesystem();

        $tempDir = $targetDir.'_temp';

        $filesystem->move($targetDir, $tempDir);

        $directory = $this->searchPluginRootDirectory($tempDir);

        $filesystem->move($directory, $targetDir.'/');

        $filesystem->deleteDirectory($tempDir);
    }

    /**
     * Remove the temporary directory for the uploaded plugin
     *
     * @param string $dir target directory name
     *
     * @return void
     */
    private function removeGarageDirectory($dir)
    {
        $this->filesystem()->deleteDirectory($dir);
        $this->filesystem()->deleteDirectory($dir.'_temp');
    }

    /**
     * Extract given uploaded zip file
     *
     * @param UploadedFile $uploadFile uploaded a file
     * @param string $path path
     * @return void
     * @throws Exception
     */
    private function extractZip(UploadedFile $uploadFile, $path)
    {
        $zip = new ZipArchive;

        if (true !== $code = $zip->open($uploadFile)) {
            throw new RuntimeException(
                "Zip archive error [code: {$code}]",
            );
        }

        try {
            $this->assertSafeArchiveEntries($zip, $uploadFile->getClientOriginalName());
            if (! $zip->extractTo($path)) {
                throw new RuntimeException('Failed to extract plugin ZIP archive.');
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * Assert archive entries stay inside the extraction directory.
     *
     * @param ZipArchive $zipArchive zip archive
     * @param string $archiveName archive name
     *
     * @return void
     */
    private function assertSafeArchiveEntries(ZipArchive $zipArchive, $archiveName)
    {
        for ($index = 0; $index < $zipArchive->numFiles; $index++) {
            $entryName = $zipArchive->getNameIndex($index);

            if ($entryName === false || $this->hasUnsafeArchiveEntry($entryName)) {
                throw new RuntimeException(sprintf('Unsafe zip entry detected in archive [%s]', $archiveName));
            }
        }
    }

    /**
     * Determine if the archive entry can escape the extraction directory.
     *
     * @param string $entryName archive entry name
     *
     * @return bool
     */
    private function hasUnsafeArchiveEntry($entryName)
    {
        $normalizedEntryName = str_replace('\\', '/', $entryName);

        return $normalizedEntryName === ''
            || strpos($normalizedEntryName, '/') === 0
            || preg_match('/^[A-Za-z]:\//', $normalizedEntryName) === 1
            || preg_match('#(^|/)\.\.?(/|$)#', $normalizedEntryName) === 1;
    }

    /**
     * Find the root directory for the plugin
     *
     * @param string $targetDir target directory name
     *
     * @return string
     *
     * @throws Exception
     */
    private function searchPluginRootDirectory($targetDir): string
    {
        try {
            $this->ensureRequiredFilesExist($targetDir);

            return $targetDir;
        } catch (RuntimeException $e) {
            // 현재 경로가 루트가 아니면 하위 디렉토리로 계속 내려간다.
        }

        $list = $this->filesystem()->directories($targetDir);

        if (count($list) === 1) {
            return $this->searchPluginRootDirectory($list[0]);
        }

        throw new RuntimeException('Unknown the plugin root');
    }

    /**
     * Remove vendor directory
     *
     * @param string $path target directory name
     *
     * @return void
     */
    private function removeVendorDir($path)
    {
        $this->filesystem()->deleteDirectory(
            $path.'/vendor',
        );
    }

    /**
     * 플러그인 루트에 필요한 파일이 모두 존재하는지 보장한다.
     *
     * @param string $targetDir 확인할 디렉토리
     *
     * @throws RuntimeException 필요한 파일이 하나라도 없을 때
     */
    private function ensureRequiredFilesExist(string $targetDir): void
    {
        foreach (PluginFiles::REQUIRED_FILES as $requireFile) {
            $requireFilePath = $targetDir.DIRECTORY_SEPARATOR.$requireFile;

            if ($this->filesystem()->exists($requireFilePath) === false) {
                throw new RuntimeException(sprintf(
                    'Required file "%s" not found in "%s"',
                    $requireFile,
                    $targetDir,
                ));
            }
        }
    }

    /**
     * Move the plugin to a private plugin directory
     *
     * @param string $targetDir target directory name
     * @param string $pluginName plugin name
     *
     * @return void
     */
    private function movePlugin(string $targetDir, string $pluginName)
    {
        $privateTargetDir = $this->getPrivatesDir().DIRECTORY_SEPARATOR.$pluginName;

        $this->filesystem()->copyDirectory(
            $targetDir,
            $privateTargetDir,
        );

        $this->filesystem()->deleteDirectory($targetDir);
    }
}
