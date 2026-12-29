<?php

/**
 * Class PluginPrivateUpdateCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin;

use Composer\Util\Filesystem as ComposerFilesystem;
use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Throwable;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class PluginPrivateUpdateCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('private:update {name : The name of the plugin}')]
#[Description('Update the private plugin.')]
final class PluginPrivateUpdateCommand extends PluginOperationCommand
{
    protected const string OPERATION_TYPE = Operator::TYPE_PRIVATE;

    protected const bool CHECK_PLUGIN_REPOSITORY = true;

    public function __construct(
        Operator $operator,
        PluginHandler $pluginHandler,
        PluginProvider $pluginProvider,
        private readonly ComposerFilesystem $composerFilesystem,
        private readonly Filesystem $filesystem,
    ) {
        parent::__construct($operator, $pluginHandler, $pluginProvider);
    }

    /**
     * Execute the console command.
     *
     * @throws Throwable
     */
    public function handle(): int
    {
        $plugin = $this->resolvePrivatePlugin();
        $name = $plugin->getId();
        $path = $plugin->getPath();
        $state = new class
        {
            public bool $deactivated = false;

            public bool $unlinked = false;
        };

        $this->startPrivate(function () use ($plugin, $name, $path, $state) {
            if ($plugin->isActivated()) {
                $this->components->task('Deactivate plugin before update', fn () => $this->deactivatePlugin($name));
                $state->deactivated = true;
            }

            $this->components->task(
                'Unlink private plugin',
                function () use ($path, $state) {
                    $this->whileOperationIsOwned(fn () => $this->unlinkPrivatePlugin($path));
                    $state->unlinked = true;
                },
            );

            $this->installPrivatePluginPackage($name);
        }, function () use ($name, $path, $state) {
            if ($state->unlinked && ! is_link($path) && ! file_exists($path)) {
                $this->filesystem->link(app('path.privates').DIRECTORY_SEPARATOR.$name, $path);
            }

            if ($state->deactivated) {
                $this->activatePlugin($name);
            }
        });

        if ($state->deactivated) {
            $this->components->task('Reactivate plugin', fn () => $this->activatePlugin($name));
        }

        $this->components->info('Plugin is updated.');

        return self::SUCCESS;
    }

    private function unlinkPrivatePlugin(string $path): void
    {
        $files = $this->composerFilesystem;
        $removed = is_link($path)
            ? $files->unlink($path)
            : $files->isJunction($path) && $files->removeJunction($path);

        if (! $removed) {
            throw new RuntimeException("Unable to unlink private plugin [{$path}].");
        }
    }

    private function resolvePrivatePlugin(): PluginEntity
    {
        $pluginId = $this->resolvePrivatePluginNameInput();
        $pluginEntity = $this->pluginHandler->getPlugin($pluginId);

        if (! $pluginEntity instanceof PluginEntity) {
            throw new Exception("The plugin[{$pluginId}] is not found.");
        }

        if (! $pluginEntity->isPrivate()) {
            throw new Exception("The plugin[{$pluginId}] is not private plugin");
        }

        return $pluginEntity;
    }
}
