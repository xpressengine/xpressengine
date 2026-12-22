<?php

/**
 * ComponentMakeCommand.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Console\Commands\Plugin\Make;

use Exception;
use Generator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Fluent;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionException;
use RuntimeException;
use stdClass;
use Symfony\Component\Console\Input\InputOption;
use Throwable;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Abstract Class ComponentMakeCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
abstract class ComponentMakeCommand extends MakeCommand
{
    protected const OPERATION_TYPE = null;

    /**
     * @var stdClass|null
     */
    protected $originComposerData = null;

    /** @var string */
    private $originalManifest;

    /**
     * @var string
     */
    protected $componentType;

    /** @var string */
    protected $componentLabel;

    /**
     * Create a new component creator command instance.
     *
     * @param Filesystem $files Filesystem instance
     * @param Operator $operator Operator instance
     * @param PluginHandler $handler PluginHandler instance
     * @param PluginProvider $provider PluginProvider instance
     */
    public function __construct(
        Filesystem $files,
        Operator $operator,
        PluginHandler $handler,
        PluginProvider $provider,
    ) {
        parent::__construct($files, $operator, $handler, $provider);

        $this->addOption('title', null, InputOption::VALUE_OPTIONAL, 'The title of component');
        $this->addOption('description', null, InputOption::VALUE_OPTIONAL, 'The description of component');
    }

    /**
     * Generate the component and register its class with the owning plugin.
     */
    public function handle()
    {
        // 같은 명령 인스턴스로 여러 플러그인의 파일을 생성할 수 있다.
        $this->originComposerData = null;
        $plugin = $this->getPlugin();
        $path = $this->getPath($this->option('path'));
        $namespace = $this->getNamespace($path);
        $className = $this->getClassName();
        $this->validateIdentifier($className);
        $file = $this->getClassFile($path, $className);
        $id = $this->getComponentId();
        $title = $this->getTitleInput();
        $description = $this->getDescriptionInput();
        $attr = new Fluent(compact('plugin', 'path', 'namespace', 'className', 'file', 'id', 'title', 'description'));

        if ($this->confirmInfo($attr) === false) {
            return self::SUCCESS;
        }

        $this->copyStubDirectory($plugin->getPath($path));

        try {
            $this->makeUsable($attr);
            $this->info('Generate the '.$this->componentLabel);
            $class = $namespace.'\\'.$className;

            $info = [
                'name' => $title,
                'description' => $description,
            ];

            if ($this->registerComponent($plugin, $id, $class, $file, $info) === false) {
                throw new RuntimeException('Writing to composer.json file was failed.');
            }

            $this->refresh($plugin);
        } catch (Throwable $e) {
            $this->clean($path);

            throw $e;
        }

        $this->info(ucfirst($this->componentLabel).' is created successfully.');

        return self::SUCCESS;
    }

    abstract protected function getClassName();

    abstract protected function getComponentId();

    abstract protected function makeUsable($attr);

    /**
     * Accept a bare name, a plugin-qualified name, or an ID prefixed with the component type.
     */
    protected function getLocalId()
    {
        $id = $this->option('id') ?: strtolower($this->getComponentName());
        $prefix = $this->componentType.'/';

        if (str_starts_with($id, $prefix)) {
            $id = substr($id, strlen($prefix));
        }

        return str_contains($id, '@') ? $id : $this->getPlugin()->getId().'@'.$id;
    }

    protected function confirmInfo($attr)
    {
        $this->info(sprintf(
            "[New %s info]\n  plugin:\t %s\n  path:\t\t %s\n  class file:\t %s\n  class name:\t %s".
            "\n  id:\t\t %s\n  title:\t %s\n  description:\t %s",
            $this->componentType,
            $attr['plugin']->getId(),
            $attr['path'],
            $attr['file'],
            $attr['namespace'].'\\'.$attr['className'],
            $attr['id'],
            $attr['title'],
            $attr['description'],
        ));

        $confirm = $this->ask('Do you want to add '.$this->componentLabel.'? [yes|no]');

        return ! $confirm || $confirm === 'yes';
    }

    /**
     * GetTargetPlugin
     *
     * @return PluginEntity
     * @throws Exception
     */
    protected function getPlugin()
    {
        if (! $plugin = $this->handler->getPlugin($name = $this->getPluginName())) {
            throw new Exception("Unable to find a plugin to locate the skin file. plugin[{$name}] is not found.");
        }

        return $plugin;
    }

    /**
     * Get plugin name
     *
     * @return string
     */
    protected function getPluginName()
    {
        return $this->argument('plugin');
    }

    /**
     * Get path to be create
     *
     * @param string $path given path
     * @return string
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    protected function getPath($path = null)
    {
        if (! $path) {
            $path = $this->getDefaultPath();

            foreach ($this->autoloadDirectories() as $directory => $namespace) {
                $path = $directory.$path;

                break;
            }
        }

        $path = rtrim(str_replace('\\', '/', $path), '/');

        if (array_intersect(explode('/', $path), [
            '',
            '.',
            '..',
        ])) {
            throw new InvalidArgumentException("Invalid component path [{$path}].");
        }

        return $path;
    }

    /**
     * Get default path for component
     *
     * @return string
     */
    abstract protected function getDefaultPath();

    /**
     * Get original composer data
     *
     * @param string|null $key key for data
     * @return mixed|null
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     * @throws Exception
     */
    protected function getOriginComposerData($key = null)
    {
        if (! $this->originComposerData) {
            $this->originalManifest = $this->files->get($this->getPlugin()->getPath('composer.json'));
            $this->originComposerData = json_decode($this->originalManifest, false, 512, JSON_THROW_ON_ERROR);
        }

        return $key ? data_get($this->originComposerData, $key) : $this->originComposerData;
    }

    /**
     * Get namespace
     *
     * @param string $path given path
     * @return string
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     * @throws ReflectionException
     * @throws Exception
     */
    protected function getNamespace($path)
    {
        $namespace = null;
        $prefixLength = -1;

        foreach ($this->autoloadDirectories() as $directory => $prefix) {
            if (strlen($directory) > $prefixLength && str_starts_with($path.'/', $directory)) {
                $namespace = $prefix;
                $prefixLength = strlen($directory);
            }
        }

        if ($namespace === null) {
            $namespace = (new ReflectionClass($this->getPlugin()->getClass()))->getNamespaceName();
        } else {
            $path = substr($path, $prefixLength);
        }

        $segments = $path === '' ? [] : array_map('studly_case', explode('/', $path));

        foreach ($segments as $segment) {
            $this->validateIdentifier($segment);
        }

        return trim(rtrim($namespace, '\\').'\\'.implode('\\', $segments), '\\');
    }

    /**
     * Get class file
     *
     * @param string $path given path
     * @param string $className class name
     * @return array|string
     * @throws Exception
     */
    protected function getClassFile($path, $className)
    {
        $path = $path."/{$className}.php";

        if (file_exists($this->getPlugin()->getPath($path))) {
            throw new Exception("file[{$path}] already exists.");
        }

        return $path;
    }

    /**
     * Get title
     *
     * @return string
     */
    protected function getTitleInput()
    {
        return $this->option('title') ?? studly_case($this->getComponentName()).' '.$this->componentType;
    }

    /**
     * Get component name
     *
     * @return string
     */
    protected function getComponentName()
    {
        return $this->argument('name');
    }

    /**
     * Get component description
     *
     * @return string
     * @throws Exception
     */
    protected function getDescriptionInput()
    {
        return $this->option('description')
            ?? 'The '.$this->componentType.' supported by '.ucfirst($this->getPlugin()->getId()).' plugin.';
    }

    /**
     * Get the stub file for the generator.
     *
     * @return string
     */
    protected function getStubFile($filename)
    {
        return $this->getStubPath().'/'.$filename;
    }

    /**
     * Register component
     *
     * @param PluginEntity $plugin plugin entity
     * @param string $id component id
     * @param string $class class name
     * @param string $file class file path
     * @param array $info component information
     * @return int
     * @throws Exception
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    protected function registerComponent(
        PluginEntity $plugin,
        $id,
        $class,
        $file,
        $info = [],
    ) {
        $data = $this->getOriginComposerData();
        $component = (object) data_get($data, 'extra.xpressengine.component', []);

        if (isset($component->$id)) {
            throw new Exception(sprintf('component[%s] already exists.', $id));
        }

        $component->$id = (object) array_merge($info, ['class' => $class]);
        data_set($data, 'extra.xpressengine.component', $component);

        if (! $this->existsAutoload($class, $file)) {
            // add autoload
            $classmap = data_get($data, 'autoload.classmap', []);
            $classmap[] = $file;
            data_set($data, 'autoload.classmap', $classmap);
        }

        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        $written = $this->files->put($plugin->getPath('composer.json'), $json);

        return $written === strlen($json) ? $written : false;
    }

    /**
     * Determine if need to register autoload given class and file
     *
     * @param string $class class name
     * @param string $file class file path
     * @return bool
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    protected function existsAutoload($class, $file)
    {
        $autoload = $this->getOriginComposerData('autoload');

        foreach ($this->autoloadDirectories() as $directory => $prefix) {
            if (! str_starts_with($class, $prefix)) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($class, strlen($prefix)));

            if ($file === $directory.$relative.'.php') {
                return true;
            }
        }

        return in_array($file, (array) ($autoload->classmap ?? []));
    }

    /**
     * Refresh the given plugin
     *
     * @param PluginEntity $plugin plugin entity
     * @return int
     * @throws Exception
     */
    protected function refresh(PluginEntity $plugin)
    {
        $result = $this->composerDump($plugin->hasVendor() ? $plugin->getPath() : base_path());

        if (0 !== $result) {
            throw new Exception('Fail to run composer dump');
        }

        return $result;
    }

    /**
     * Clean
     *
     * @param string $path path in plugin
     * @return void
     * @throws Exception
     */
    protected function clean($path)
    {
        $plugin = $this->getPlugin();

        // 원래 비어 있던 디렉터리는 남겨 둔다.
        if (is_writable($plugin->getPath($path))) {
            $this->files->deleteDirectory($plugin->getPath($path), $this->preserveStubDirectory);
        }

        // unregister component from composer.json
        $composerFile = $plugin->getPath('composer.json');

        if ($this->originComposerData !== null && is_writable($composerFile)) {
            $this->files->put($composerFile, $this->originalManifest);
        }
    }

    /**
     * Composer accepts a directory or a list of directories for each PSR-4 prefix.
     */
    private function autoloadDirectories(): Generator
    {
        $autoload = $this->getOriginComposerData('autoload');

        foreach ($autoload->{'psr-4'} ?? [] as $namespace => $directories) {
            foreach ((array) $directories as $directory) {
                $directory = rtrim(str_replace('\\', '/', $directory), '/');

                if (str_starts_with($directory, './')) {
                    $directory = substr($directory, 2);
                }

                yield ($directory === '' || $directory === '.' ? '' : $directory.'/') => $namespace;
            }
        }
    }
}
