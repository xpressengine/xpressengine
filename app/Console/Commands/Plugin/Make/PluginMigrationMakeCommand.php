<?php

/**
 * Class PluginMigrationMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Make;

use App\Console\Commands\Plugin\Migrations\PluginMigrationPaths;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Xpressengine\Plugin\PluginEntity;

/**
 * Class PluginMigrationMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:make:migration {plugin : The name of the plugin}
    {name : The name of the migration}
    {--create= : The table to be created}
    {--table= : The table to migrate}
    {--path= : The location where the migration file should be created}
    {--realpath : Indicate any provided migration file paths are pre-resolved absolute paths}
    {--fullpath : Output the full path of the migration (Deprecated)}')]
#[Description('Create plugin\'s new migration file')]
final class PluginMigrationMakeCommand extends Command
{
    public function __construct(
        private readonly PluginMakeContext $pluginMakeContext,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $plugin = $this->pluginMakeContext->resolvePlugin((string) $this->argument('plugin'));
        $migrationPath = $this->resolveMigrationPath($plugin);
        PluginMigrationPaths::ensureDirectory($this->laravel->make('files'), $migrationPath);

        $arguments = [
            'name' => (string) $this->argument('name'),
            '--path' => $migrationPath,
            '--realpath' => true,
            '--create' => $this->option('create'),
            '--table' => $this->option('table'),
        ];

        // Laravel 13 already prints the path and no longer defines --fullpath.
        $makeMigration = $this->getApplication()->find('make:migration');

        if ($makeMigration->getDefinition()->hasOption('fullpath')) {
            $arguments['--fullpath'] = (bool) $this->option('fullpath');
        }

        return $this->call('make:migration', $arguments);
    }

    private function resolveMigrationPath(PluginEntity $plugin): string
    {
        $path = $this->option('path');

        if ($path === null) {
            return $this->pluginMakeContext->migrationPath($plugin);
        }

        return PluginMigrationPaths::withinPlugin(
            $plugin,
            $this->option('realpath') ? $path : base_path($path),
        );
    }
}
