<?php

/**
 * Class PluginMigrateMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Migrations;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Xpressengine\Plugin\PluginHandler;

/**
 * Class PluginMigrateMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:make:migration {plugin : The name of the plugin}
    {name : The name of the migration}
    {--create= : The table to be created}
    {--table= : The table to migrate}')]
#[Description('Create a plugin database migration')]
final class PluginMigrateMakeCommand extends Command
{
    public function __construct(
        private readonly PluginHandler $pluginHandler,
        private readonly Filesystem $filesystem,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $pluginId = (string) $this->argument('plugin');
        $plugin = $this->pluginHandler->getPlugin($pluginId);

        if ($plugin === null) {
            throw new RuntimeException('Plugin not found');
        }

        $path = PluginMigrationPaths::withinPlugin(
            $plugin,
            $plugin->getPath(PluginMigrationPaths::DATABASE),
        );
        PluginMigrationPaths::ensureDirectory($this->filesystem, $path);

        return $this->call('make:migration', [
            'name' => $pluginId.'_'.$this->argument('name'),
            '--path' => $path,
            '--realpath' => true,
            '--create' => $this->option('create'),
            '--table' => $this->option('table'),
        ]);
    }
}
