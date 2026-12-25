<?php

/**
 * Class PluginMigrationTableCommand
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

use App\Console\Commands\Plugin\Make\Concerns\ResolvesPluginTarget;
use Illuminate\Console\MigrationGeneratorCommand;
use Illuminate\Container\Attributes\Give;
use Illuminate\Database\Migrations\MigrationCreator;
use Illuminate\Filesystem\Filesystem;

/**
 * Class PluginMigrationTableCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class PluginMigrationTableCommand extends MigrationGeneratorCommand
{
    use ResolvesPluginTarget {
        __construct as private initializePluginTarget;
    }

    public function __construct(
        Filesystem $files,
        PluginMakeContext $pluginMakeContext,
        #[Give('migration.creator')]
        private readonly MigrationCreator $migrationCreator,
    ) {
        $this->initializePluginTarget($files, $pluginMakeContext);
    }

    protected function createBaseMigration($table)
    {
        $migrationDirectory = $this->pluginMakeContext->migrationPath(
            $this->resolvePluginEntity(),
        );

        return $this->migrationCreator->create(
            'create_'.$table.'_table',
            $migrationDirectory,
        );
    }

    protected function migrationExists($table)
    {
        $migrationDirectory = $this->pluginMakeContext->migrationPath(
            $this->resolvePluginEntity(),
        );

        $migrationPattern = sprintf(
            '%s/*_*_*_*_create_%s_table.php',
            $migrationDirectory,
            $table,
        );

        $matchedMigrations = $this->files->glob(
            $migrationPattern,
        );

        return filled($matchedMigrations);
    }
}
