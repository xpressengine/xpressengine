<?php

/**
 * Trait ResolvesPluginTarget
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Make\Concerns;

use App\Console\Commands\Plugin\Make\PluginMakeContext;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Console\Input\InputArgument;
use Xpressengine\Plugin\PluginEntity;

/**
 * Trait ResolvesPluginTarget
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @method string qualifyClass(string $name)
 * @method string getNameInput()
 */
trait ResolvesPluginTarget
{
    protected PluginMakeContext $pluginMakeContext;

    protected ?PluginEntity $pluginEntity = null;

    public function __construct(Filesystem $files, PluginMakeContext $pluginMakeContext)
    {
        // Signature-only commands have no name until Laravel parses their signature.
        /** @var string|null $name */
        $name = $this->name;
        $this->initPluginTarget($pluginMakeContext);
        parent::__construct($files);

        if ($name !== null) {
            $this->setName($name);
        }
        $definition = $this->getDefinition();

        if (! $definition->hasArgument('plugin')) {
            $definition->setArguments([
                new InputArgument('plugin', InputArgument::REQUIRED, 'The name of the plugin'),
                ...$definition->getArguments(),
            ]);
        }
    }

    public function handle()
    {
        $this->preparePluginTarget();

        return parent::handle();
    }

    protected function initPluginTarget(PluginMakeContext $pluginMakeContext): void
    {
        $this->pluginMakeContext = $pluginMakeContext;
    }

    protected function getArguments(): array
    {
        return array_merge([
            ['plugin', InputArgument::REQUIRED, 'The name of the plugin'],
        ], parent::getArguments());
    }

    protected function ensurePluginResolved(): void
    {
        $this->resolvePluginEntity();
    }

    protected function resolvePluginEntity(): PluginEntity
    {
        return $this->pluginEntity ??= $this->pluginMakeContext->resolvePlugin(
            (string) $this->argument('plugin'),
        );
    }

    protected function handleTestCreation($path): bool
    {
        if (
            ! $this->option('test')
            && ! $this->option('pest')
            && ! $this->option('phpunit')
        ) {
            return false;
        }

        $class = $this->qualifyClass($this->getNameInput());
        $relativeClass = substr($class, strlen($this->rootNamespace()));

        return $this->call('plugin:make:test', [
            'plugin' => $this->resolvePluginEntity()->getId(),
            'name' => str_replace('\\', '/', $relativeClass).'Test',
            '--pest' => $this->option('pest'),
            '--phpunit' => $this->option('phpunit'),
            '--force' => $this->hasOption('force') && $this->option('force'),
        ]) === 0;
    }

    protected function rootNamespace()
    {
        return $this->pluginMakeContext->rootNamespace($this->resolvePluginEntity());
    }

    protected function getPath($name)
    {
        return $this->pluginMakeContext->classFilePath($this->resolvePluginEntity(), $name);
    }

    protected function qualifyModel(string $model)
    {
        $model = str_replace('/', '\\', ltrim($model, '\\/'));
        $root = $this->rootNamespace();

        return str_starts_with($model, $root) ? $model : $root.'Models\\'.$model;
    }

    private function preparePluginTarget(): void
    {
        // Artisan may run the same command instance against another plugin.
        $this->pluginEntity = null;
        $this->ensurePluginResolved();
    }
}
